CREATE DATABASE IF NOT EXISTS php_course
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE php_course;

CREATE TABLE IF NOT EXISTS books (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    isbn       VARCHAR(13)  NOT NULL UNIQUE,
    title      VARCHAR(180) NOT NULL,
    author     VARCHAR(120) NOT NULL,
    copies     SMALLINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_books_copies CHECK (copies BETWEEN 0 AND 1000)
) ENGINE=InnoDB;

-- Журнал выдач (вторая таблица для транзакции)
CREATE TABLE IF NOT EXISTS loan_log (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    book_id    BIGINT UNSIGNED NOT NULL,
    reader     VARCHAR(100) NOT NULL,
    action     VARCHAR(40)  NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_loan_log_book (book_id)
) ENGINE=InnoDB;

-- Пользователь с минимальными правами (выполняет администратор, пароль замените)
-- CREATE USER 'php_app'@'localhost' IDENTIFIED BY 'strong-password';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON php_course.* TO 'php_app'@'localhost';
-- FLUSH PRIVILEGES;
