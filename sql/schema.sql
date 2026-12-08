-- Library Management System (PHP + MySQL)
-- Modern LMS inspired by production library systems

CREATE DATABASE IF NOT EXISTS library_ms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE library_ms;

-- Users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(120) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','librarian','member') DEFAULT 'member',
    status ENUM('active','inactive','suspended') DEFAULT 'active',
    phone VARCHAR(20) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Genres (supports parent for hierarchy)
CREATE TABLE genres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    parent_id INT NULL,
    description TEXT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES genres(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Books
CREATE TABLE books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    isbn VARCHAR(20) UNIQUE,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(150) NOT NULL,
    genre_id INT NULL,
    description TEXT NULL,
    cover_url VARCHAR(500) NULL,
    total_copies INT NOT NULL DEFAULT 1,
    available_copies INT NOT NULL DEFAULT 1,
    status ENUM('available','unavailable') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Borrowings / Loans
CREATE TABLE loans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    loan_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE NULL,
    status ENUM('active','returned','overdue','lost','damaged') DEFAULT 'active',
    renewed_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Reservations / Holds
CREATE TABLE reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    reserved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('waiting','ready','cancelled','fulfilled') DEFAULT 'waiting',
    notified_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Fines
CREATE TABLE fines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    loan_id INT NOT NULL,
    user_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    reason ENUM('overdue','damage','lost') DEFAULT 'overdue',
    paid_amount DECIMAL(10,2) DEFAULT 0,
    status ENUM('unpaid','partial','paid') DEFAULT 'unpaid',
    paid_at DATE NULL,
    payment_method VARCHAR(30) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Wishlist
CREATE TABLE wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_wish (user_id, book_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Subscription plans
CREATE TABLE plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    max_loans INT DEFAULT 3,
    loan_days INT DEFAULT 14,
    price DECIMAL(10,2) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- User subscriptions
CREATE TABLE subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    plan_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status ENUM('active','expired','cancelled') DEFAULT 'active',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Seed admin (password: password)
INSERT INTO users (full_name, email, password_hash, role) VALUES
('System Admin', 'admin@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Jane Librarian', 'librarian@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'librarian'),
('John Member', 'member@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'member'),
('Sarah Student', 'sarah@library.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'member');

INSERT INTO genres (name, slug, parent_id) VALUES
('Fiction', 'fiction', NULL),
('Non-Fiction', 'non-fiction', NULL),
('Science', 'science', NULL),
('Technology', 'technology', NULL),
('Mystery', 'mystery', 1),
('Fantasy', 'fantasy', 1),
('Programming', 'programming', 4),
('Business', 'business', 2);

INSERT INTO plans (name, max_loans, loan_days, price) VALUES
('Basic', 3, 14, 0),
('Silver', 5, 21, 299.00),
('Gold', 10, 30, 599.00);

INSERT INTO books (isbn, title, author, genre_id, description, total_copies, available_copies) VALUES
('978-0132350884', 'Clean Code', 'Robert C. Martin', 7, 'A handbook of agile software craftsmanship.', 5, 5),
('978-0201633610', 'Design Patterns', 'Erich Gamma', 7, 'Elements of reusable object-oriented software.', 3, 3),
('978-0134685991', 'Effective Java', 'Joshua Bloch', 7, 'Best practices for the Java platform.', 4, 4),
('978-0596007126', 'Head First Design Patterns', 'Eric Freeman', 7, 'A brain-friendly guide to design patterns.', 2, 2),
('978-0321125217', 'Domain-Driven Design', 'Eric Evans', 7, 'Tackling complexity in the heart of software.', 3, 3),
('978-0134494166', 'Clean Architecture', 'Robert C. Martin', 7, 'A craftsman guide to software structure.', 4, 4),
('978-1491950357', 'Building Microservices', 'Sam Newman', 4, 'Designing fine-grained systems.', 3, 3),
('978-0201616224', 'The Pragmatic Programmer', 'Andrew Hunt', 7, 'Your journey to mastery.', 5, 5),
('978-0553381696', 'A Game of Thrones', 'George R.R. Martin', 6, 'Epic fantasy series opener.', 4, 4),
('978-0307474278', 'The Girl with the Dragon Tattoo', 'Stieg Larsson', 5, 'International bestselling thriller.', 3, 3),
('978-0062316097', 'Sapiens', 'Yuval Noah Harari', 2, 'A brief history of humankind.', 5, 5),
('978-0553380163', 'A Brief History of Time', 'Stephen Hawking', 3, 'From the Big Bang to black holes.', 3, 3);

-- Give members a basic plan
INSERT INTO subscriptions (user_id, plan_id, start_date, end_date, status)
SELECT id, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'active'
FROM users WHERE role = 'member';

-- Sample loans (some overdue) for realistic demo
INSERT INTO loans (user_id, book_id, loan_date, due_date, return_date, status, renewed_count) VALUES
(3, 1, DATE_SUB(CURDATE(), INTERVAL 25 DAY), DATE_SUB(CURDATE(), INTERVAL 11 DAY), NULL, 'overdue', 0),
(3, 2, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 4 DAY), NULL, 'active', 0),
(4, 3, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 16 DAY), NULL, 'overdue', 1),
(3, 9, DATE_SUB(CURDATE(), INTERVAL 40 DAY), DATE_SUB(CURDATE(), INTERVAL 26 DAY), DATE_SUB(CURDATE(), INTERVAL 20 DAY), 'returned', 0);

-- Reduce available copies for borrowed books
UPDATE books SET available_copies = available_copies - 1 WHERE id IN (1, 2, 3);

-- Sample fines (overdue)
INSERT INTO fines (loan_id, user_id, amount, reason, paid_amount, status, paid_at, payment_method) VALUES
(1, 3, 220.00, 'overdue', 0, 'unpaid', NULL, NULL),
(3, 4, 320.00, 'overdue', 100.00, 'partial', NULL, 'bkash'),
(4, 3, 120.00, 'overdue', 120.00, 'paid', DATE_SUB(CURDATE(), INTERVAL 18 DAY), 'cash');
