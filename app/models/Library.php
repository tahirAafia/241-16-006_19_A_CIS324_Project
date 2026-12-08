<?php
require_once __DIR__ . '/../config/database.php';

class Library {
    private PDO $db;

    public function __construct() {
        $this->db = Database::pdo();
    }

    // ---------- Stats ----------
    public function stats(): array {
        return [
            'books' => (int)$this->db->query('SELECT COUNT(*) FROM books')->fetchColumn(),
            'available' => (int)$this->db->query("SELECT COUNT(*) FROM books WHERE available_copies > 0")->fetchColumn(),
            'active_loans' => (int)$this->db->query("SELECT COUNT(*) FROM loans WHERE status IN ('active','overdue')")->fetchColumn(),
            'overdue' => (int)$this->db->query("SELECT COUNT(*) FROM loans WHERE status='overdue' OR (status='active' AND due_date < CURDATE())")->fetchColumn(),
            'users' => (int)$this->db->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'pending_reservations' => (int)$this->db->query("SELECT COUNT(*) FROM reservations WHERE status='waiting'")->fetchColumn(),
            'unpaid_fines' => (float)$this->db->query("SELECT COALESCE(SUM(amount - paid_amount),0) FROM fines WHERE status != 'paid'")->fetchColumn(),
        ];
    }

    // ---------- Genres ----------
    public function genres(): array {
        return $this->db->query('SELECT * FROM genres WHERE is_active=1 ORDER BY name')->fetchAll();
    }

    public function genreTree(): array {
        $all = $this->genres();
        $byParent = [];
        foreach ($all as $g) {
            $pid = $g['parent_id'] ?? 0;
            $byParent[$pid][] = $g;
        }
        $build = function ($parentId) use (&$build, $byParent) {
            $nodes = $byParent[$parentId] ?? $byParent[0] ?? [];
            if ($parentId !== 0 && $parentId !== null) {
                $nodes = $byParent[$parentId] ?? [];
            }
            $out = [];
            foreach ($nodes as $n) {
                $n['children'] = $build($n['id']);
                $out[] = $n;
            }
            return $out;
        };
        // top-level: parent_id IS NULL
        $tops = array_filter($all, fn($g) => empty($g['parent_id']));
        $tree = [];
        foreach ($tops as $t) {
            $t['children'] = $build($t['id']);
            $tree[] = $t;
        }
        return $tree;
    }

    // ---------- Books ----------
    public function searchBooks(string $q = '', $genreId = null, bool $availableOnly = false, int $limit = 50): array {
        $sql = 'SELECT b.*, g.name AS genre_name FROM books b LEFT JOIN genres g ON g.id = b.genre_id WHERE 1=1';
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)';
            $like = '%' . $q . '%';
            $params = [$like, $like, $like];
        }
        if ($genreId) {
            $sql .= ' AND b.genre_id = ?';
            $params[] = (int)$genreId;
        }
        if ($availableOnly) {
            $sql .= ' AND b.available_copies > 0 AND b.status = \'available\'';
        }
        $sql .= ' ORDER BY b.title LIMIT ' . (int)$limit;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function book(int $id): ?array {
        $stmt = $this->db->prepare('SELECT b.*, g.name AS genre_name FROM books b LEFT JOIN genres g ON g.id=b.genre_id WHERE b.id=?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function saveBook(array $data, ?int $id = null): bool {
        if ($id) {
            $stmt = $this->db->prepare('UPDATE books SET isbn=?, title=?, author=?, genre_id=?, description=?, total_copies=?, status=? WHERE id=?');
            return $stmt->execute([
                $data['isbn'] ?: null, $data['title'], $data['author'], $data['genre_id'] ?: null,
                $data['description'] ?? null, (int)$data['total_copies'], $data['status'] ?? 'available', $id
            ]);
        }
        $copies = max(1, (int)$data['total_copies']);
        $stmt = $this->db->prepare('INSERT INTO books (isbn,title,author,genre_id,description,total_copies,available_copies) VALUES (?,?,?,?,?,?,?)');
        return $stmt->execute([
            $data['isbn'] ?: null, $data['title'], $data['author'], $data['genre_id'] ?: null,
            $data['description'] ?? null, $copies, $copies
        ]);
    }

    public function deleteBook(int $id): bool {
        return $this->db->prepare('DELETE FROM books WHERE id=?')->execute([$id]);
    }

    // ---------- Loans ----------
    public function borrow(int $userId, int $bookId, int $days = 14): array {
        $book = $this->book($bookId);
        if (!$book || $book['available_copies'] < 1) {
            return ['ok' => false, 'msg' => 'Book is not available.'];
        }
        // Check active unpaid fines block (optional soft block)
        $fine = $this->db->prepare("SELECT COUNT(*) FROM fines WHERE user_id=? AND status!='paid'");
        $fine->execute([$userId]);
        // allow borrow even with fines for demo; uncomment to block:
        // if ($fine->fetchColumn() > 0) return ['ok'=>false,'msg'=>'Please clear outstanding fines first.'];

        $this->db->beginTransaction();
        try {
            $this->db->prepare('INSERT INTO loans (user_id, book_id, loan_date, due_date, status) VALUES (?,?,CURDATE(),DATE_ADD(CURDATE(),INTERVAL ? DAY),\'active\')')
                ->execute([$userId, $bookId, $days]);
            $this->db->prepare('UPDATE books SET available_copies = available_copies - 1 WHERE id=? AND available_copies > 0')
                ->execute([$bookId]);
            // fulfill oldest reservation if any
            $this->db->prepare("UPDATE reservations SET status='fulfilled' WHERE book_id=? AND user_id=? AND status='waiting' LIMIT 1")
                ->execute([$bookId, $userId]);
            $this->db->commit();
            return ['ok' => true, 'msg' => 'Book borrowed successfully.'];
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['ok' => false, 'msg' => 'Could not complete borrow.'];
        }
    }

    public function returnLoan(int $loanId): array {
        $stmt = $this->db->prepare('SELECT * FROM loans WHERE id=?');
        $stmt->execute([$loanId]);
        $loan = $stmt->fetch();
        if (!$loan || $loan['status'] === 'returned') {
            return ['ok' => false, 'msg' => 'Invalid loan.'];
        }
        $this->db->beginTransaction();
        try {
            $this->db->prepare("UPDATE loans SET return_date=CURDATE(), status='returned' WHERE id=?")->execute([$loanId]);
            $this->db->prepare('UPDATE books SET available_copies = LEAST(total_copies, available_copies + 1) WHERE id=?')->execute([$loan['book_id']]);

            // Overdue fine: ৳20 per day
            $due = new DateTime($loan['due_date']);
            $now = new DateTime();
            if ($now > $due) {
                $days = (int)$due->diff($now)->days;
                $amount = round($days * 20.00, 2);
                if ($amount > 0) {
                    $this->db->prepare("INSERT INTO fines (loan_id, user_id, amount, reason, status) VALUES (?,?,?,'overdue','unpaid')")
                        ->execute([$loanId, $loan['user_id'], $amount]);
                }
            }
            // Notify next reservation
            $this->db->prepare("UPDATE reservations SET status='ready', notified_at=NOW() WHERE book_id=? AND status='waiting' ORDER BY reserved_at ASC LIMIT 1")
                ->execute([$loan['book_id']]);

            $this->db->commit();
            return ['ok' => true, 'msg' => 'Book returned.'];
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['ok' => false, 'msg' => 'Return failed.'];
        }
    }

    /**
     * Renew an active loan (extend due date by $days). Max 2 renewals.
     */
    public function renewLoan(int $loanId, int $userId, int $days = 14): array {
        $stmt = $this->db->prepare('SELECT * FROM loans WHERE id=? AND user_id=?');
        $stmt->execute([$loanId, $userId]);
        $loan = $stmt->fetch();

        if (!$loan) {
            return ['ok' => false, 'msg' => 'Loan not found.'];
        }
        if (!in_array($loan['status'], ['active', 'overdue'], true)) {
            return ['ok' => false, 'msg' => 'Only active loans can be renewed.'];
        }
        if ((int)$loan['renewed_count'] >= 2) {
            return ['ok' => false, 'msg' => 'Maximum renewals (2) already used.'];
        }

        // Extend from current due date (or today if already overdue)
        $base = max($loan['due_date'], date('Y-m-d'));
        $newDue = date('Y-m-d', strtotime($base . " +{$days} days"));

        $this->db->prepare("UPDATE loans SET due_date=?, status='active', renewed_count=renewed_count+1 WHERE id=?")
            ->execute([$newDue, $loanId]);

        return ['ok' => true, 'msg' => 'Loan renewed. New due date: ' . $newDue];
    }

    public function markOverdue(): void {
        $this->db->exec("UPDATE loans SET status='overdue' WHERE status='active' AND due_date < CURDATE()");
    }

    public function userLoans(int $userId, ?string $status = null): array {
        $sql = 'SELECT l.*, b.title, b.author, b.isbn FROM loans l JOIN books b ON b.id=l.book_id WHERE l.user_id=?';
        $params = [$userId];
        if ($status) {
            $sql .= ' AND l.status=?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY l.loan_date DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function allLoans(?string $status = null): array {
        $this->markOverdue();
        $sql = 'SELECT l.*, u.full_name, u.email, b.title FROM loans l JOIN users u ON u.id=l.user_id JOIN books b ON b.id=l.book_id WHERE 1=1';
        $params = [];
        if ($status) {
            $sql .= ' AND l.status=?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY l.loan_date DESC LIMIT 100';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ---------- Reservations ----------
    public function reserve(int $userId, int $bookId): array {
        $book = $this->book($bookId);
        if (!$book) return ['ok' => false, 'msg' => 'Book not found.'];
        if ($book['available_copies'] > 0) {
            return ['ok' => false, 'msg' => 'Book is available — borrow it instead of reserving.'];
        }
        $exists = $this->db->prepare("SELECT id FROM reservations WHERE user_id=? AND book_id=? AND status IN ('waiting','ready')");
        $exists->execute([$userId, $bookId]);
        if ($exists->fetch()) return ['ok' => false, 'msg' => 'You already have a reservation for this book.'];

        $this->db->prepare("INSERT INTO reservations (user_id, book_id, status) VALUES (?,?, 'waiting')")
            ->execute([$userId, $bookId]);
        return ['ok' => true, 'msg' => 'Reservation placed. You will be notified when a copy is available.'];
    }

    public function userReservations(int $userId): array {
        $stmt = $this->db->prepare("SELECT r.*, b.title, b.author FROM reservations r JOIN books b ON b.id=r.book_id WHERE r.user_id=? ORDER BY r.reserved_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function cancelReservation(int $id, int $userId): bool {
        return $this->db->prepare("UPDATE reservations SET status='cancelled' WHERE id=? AND user_id=?")->execute([$id, $userId]);
    }

    // ---------- Fines ----------
    public function userFines(int $userId): array {
        $stmt = $this->db->prepare('SELECT f.*, b.title FROM fines f JOIN loans l ON l.id=f.loan_id JOIN books b ON b.id=l.book_id WHERE f.user_id=? ORDER BY f.created_at DESC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Paid / partially paid fines only – for Payment History section */
    public function userPaymentHistory(int $userId): array {
        $stmt = $this->db->prepare(
            "SELECT f.*, b.title 
             FROM fines f 
             JOIN loans l ON l.id = f.loan_id 
             JOIN books b ON b.id = l.book_id 
             WHERE f.user_id = ? AND f.status IN ('paid','partial') AND f.paid_amount > 0
             ORDER BY f.paid_at DESC, f.created_at DESC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function allFines(?string $status = null): array {
        $sql = 'SELECT f.*, u.full_name, b.title FROM fines f JOIN users u ON u.id=f.user_id JOIN loans l ON l.id=f.loan_id JOIN books b ON b.id=l.book_id WHERE 1=1';
        $params = [];
        if ($status) {
            $sql .= ' AND f.status=?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY f.created_at DESC LIMIT 100';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Record a fine payment.
     * @param int         $fineId
     * @param float|null  $amount   null = pay remaining balance
     * @param string|null $method   cash | bkash | nagad | card | bank
     * @param int|null    $userId   if provided, ensure the fine belongs to this user
     */
    public function payFine(int $fineId, ?float $amount = null, ?string $method = null, ?int $userId = null): array {
        $stmt = $this->db->prepare('SELECT * FROM fines WHERE id=?');
        $stmt->execute([$fineId]);
        $f = $stmt->fetch();
        if (!$f || $f['status'] === 'paid') {
            return ['ok' => false, 'msg' => 'Invalid or already paid fine.'];
        }

        // Members can only pay their own fines
        if ($userId !== null && (int)$f['user_id'] !== $userId) {
            return ['ok' => false, 'msg' => 'You can only pay your own fines.'];
        }

        $allowedMethods = ['cash', 'bkash', 'nagad', 'card', 'bank'];
        if ($method !== null && !in_array(strtolower($method), $allowedMethods, true)) {
            return ['ok' => false, 'msg' => 'Invalid payment method.'];
        }

        $remaining = (float)$f['amount'] - (float)$f['paid_amount'];
        $pay = $amount === null ? $remaining : min($remaining, max(0, $amount));
        $newPaid = (float)$f['paid_amount'] + $pay;
        $status = $newPaid >= (float)$f['amount'] - 0.001 ? 'paid' : 'partial';
        $paidAt = $status === 'paid' ? date('Y-m-d') : null;
        $method = $method ? strtolower($method) : ($f['payment_method'] ?? 'cash');

        $this->db->prepare('UPDATE fines SET paid_amount=?, status=?, paid_at=COALESCE(?, paid_at), payment_method=? WHERE id=?')
            ->execute([$newPaid, $status, $paidAt, $method, $fineId]);

        return [
            'ok'  => true,
            'msg' => $status === 'paid'
                ? 'Fine fully paid via ' . ucfirst($method) . '.'
                : 'Partial payment of ৳' . number_format($pay, 2) . ' recorded via ' . ucfirst($method) . '.'
        ];
    }

    // ---------- Wishlist ----------
    public function toggleWishlist(int $userId, int $bookId): array {
        $stmt = $this->db->prepare('SELECT id FROM wishlist WHERE user_id=? AND book_id=?');
        $stmt->execute([$userId, $bookId]);
        if ($row = $stmt->fetch()) {
            $this->db->prepare('DELETE FROM wishlist WHERE id=?')->execute([$row['id']]);
            return ['ok' => true, 'msg' => 'Removed from wishlist.', 'added' => false];
        }
        $this->db->prepare('INSERT INTO wishlist (user_id, book_id) VALUES (?,?)')->execute([$userId, $bookId]);
        return ['ok' => true, 'msg' => 'Added to wishlist.', 'added' => true];
    }

    public function userWishlist(int $userId): array {
        $stmt = $this->db->prepare('SELECT w.*, b.title, b.author, b.available_copies, b.status FROM wishlist w JOIN books b ON b.id=w.book_id WHERE w.user_id=? ORDER BY w.added_at DESC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    // ---------- Users (admin) ----------
    public function users(): array {
        return $this->db->query('SELECT id, full_name, email, role, status, created_at FROM users ORDER BY created_at DESC')->fetchAll();
    }

    public function updateUser(int $id, array $data): bool {
        return $this->db->prepare('UPDATE users SET full_name=?, email=?, role=?, status=? WHERE id=?')
            ->execute([$data['full_name'], $data['email'], $data['role'], $data['status'], $id]);
    }
}
