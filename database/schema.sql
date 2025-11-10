CREATE DATABASE IF NOT EXISTS library_management;
USE library_management;

CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    isbn VARCHAR(13) UNIQUE NOT NULL,
    publisher VARCHAR(255),
    publication_year INT,
    category VARCHAR(100),
    total_copies INT DEFAULT 1,
    available_copies INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    membership_date DATE DEFAULT CURRENT_DATE,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    member_id INT NOT NULL,
    borrow_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE,
    status ENUM('borrowed', 'returned', 'overdue') DEFAULT 'borrowed',
    fine_amount DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Inserting sample data
INSERT INTO books (title, author, isbn, publisher, publication_year, category, total_copies, available_copies) VALUES
('The Great Gatsby', 'F. Scott Fitzgerald', '9780743273565', 'Scribner', 1925, 'Fiction', 3, 3),
('To Kill a Mockingbird', 'Harper Lee', '9780061120084', 'J.B. Lippincott', 1960, 'Fiction', 2, 2),
('1984', 'George Orwell', '9780451524935', 'Secker & Warburg', 1949, 'Science Fiction', 4, 4),
('Pride and Prejudice', 'Jane Austen', '9780141439518', 'T. Egerton', 1813, 'Romance', 2, 2),
('The Catcher in the Rye', 'J.D. Salinger', '9780316769174', 'Little, Brown', 1951, 'Fiction', 3, 3);

INSERT INTO members (name, email, phone, address) VALUES
('John Doe', 'john.doe@email.com', '555-0101', '123 Main St, City'),
('Jane Smith', 'jane.smith@email.com', '555-0102', '456 Oak Ave, Town'),
('Bob Johnson', 'bob.johnson@email.com', '555-0103', '789 Pine Rd, Village');


-- adding fine_per_day column and fine_paid status
ALTER TABLE transactions 
ADD COLUMN fine_per_day DECIMAL(10,2) DEFAULT 10.00 AFTER fine_amount,
ADD COLUMN fine_paid ENUM('yes', 'no', 'na') DEFAULT 'na' AFTER fine_per_day;

-- updating existing records
UPDATE transactions SET fine_paid = 'na' WHERE status = 'borrowed';
UPDATE transactions SET fine_paid = 'na' WHERE status = 'returned' AND fine_amount = 0;
UPDATE transactions SET fine_paid = 'no' WHERE status = 'returned' AND fine_amount > 0;