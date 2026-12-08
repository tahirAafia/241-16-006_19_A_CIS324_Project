<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

class Auth {
    public static function start(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function attempt(string $email, string $password): array {
        self::start();
        $email = filter_var(trim($email), FILTER_SANITIZE_EMAIL);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'msg' => 'Invalid email.'];
        }
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || $user['status'] !== 'active') {
            return ['ok' => false, 'msg' => 'Invalid credentials or inactive account.'];
        }
        if (!password_verify($password, $user['password_hash'])) {
            return ['ok' => false, 'msg' => 'Invalid credentials.'];
        }
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        $_SESSION['last_activity'] = time();
        return ['ok' => true, 'role' => $user['role']];
    }

    public static function register(string $name, string $email, string $password, string $confirm): array {
        $name = trim(htmlspecialchars($name, ENT_QUOTES, 'UTF-8'));
        $email = filter_var(trim($email), FILTER_SANITIZE_EMAIL);
        if (strlen($name) < 2) return ['ok' => false, 'msg' => 'Name too short.'];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return ['ok' => false, 'msg' => 'Invalid email.'];
        if (strlen($password) < 8) return ['ok' => false, 'msg' => 'Password must be at least 8 characters.'];
        if ($password !== $confirm) return ['ok' => false, 'msg' => 'Passwords do not match.'];

        $pdo = Database::pdo();
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) return ['ok' => false, 'msg' => 'Email already registered.'];

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (?,?,?,?)')
            ->execute([$name, $email, $hash, 'member']);
        $uid = (int)$pdo->lastInsertId();

        // Assign Basic plan
        $plan = $pdo->query("SELECT id FROM plans WHERE name='Basic' LIMIT 1")->fetch();
        if ($plan) {
            $pdo->prepare('INSERT INTO subscriptions (user_id, plan_id, start_date, end_date) VALUES (?,?,CURDATE(),DATE_ADD(CURDATE(),INTERVAL 1 YEAR))')
                ->execute([$uid, $plan['id']]);
        }
        return ['ok' => true, 'msg' => 'Account created. Please sign in.'];
    }

    public static function user(): ?array {
        self::start();
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool {
        self::start();
        if (empty($_SESSION['user'])) return false;
        if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 1800) {
            self::logout();
            return false;
        }
        $_SESSION['last_activity'] = time();
        return true;
    }

    public static function requireLogin(): void {
        if (!self::check()) redirect('login.php');
    }

    public static function requireRole(array $roles): void {
        self::requireLogin();
        if (!in_array(self::user()['role'], $roles, true)) {
            redirect('dashboard.php?error=unauthorized');
        }
    }

    public static function logout(): void {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function isStaff(): bool {
        $u = self::user();
        return $u && in_array($u['role'], ['admin', 'librarian'], true);
    }
}
