
USE expensetracker;

SET NAMES utf8mb4;

-- =========================================
-- 1. CURRENCIES TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS currencies (
    code CHAR(3) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    symbol VARCHAR(10) NOT NULL,
    decimal_places TINYINT UNSIGNED NOT NULL DEFAULT 2,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Initial supported currencies

INSERT IGNORE INTO currencies (code, name, symbol, decimal_places) VALUES
('ETB', 'Ethiopian Birr', 'Br', 2),
('USD', 'US Dollar', '$', 2),
('EUR', 'Euro', '€', 2),
('GBP', 'British Pound', '£', 2),
('KES', 'Kenyan Shilling', 'KSh', 2),
('AED', 'UAE Dirham', 'د.إ', 2),
('SAR', 'Saudi Riyal', '﷼', 2),
('INR', 'Indian Rupee', '₹', 2),
('CNY', 'Chinese Yuan', '¥', 2),
('CAD', 'Canadian Dollar', 'C$', 2),
('AUD', 'Australian Dollar', 'A$', 2),
('JPY', 'Japanese Yen', '¥', 0);

-- =========================================
-- 2. USERS TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    preferred_currency CHAR(3) NOT NULL DEFAULT 'ETB',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_users_currency
        FOREIGN KEY (preferred_currency)
        REFERENCES currencies(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================
-- 3. CATEGORIES TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
recurring_transaction_id BIGINT UNSIGNED NULL,
    name VARCHAR(100) NOT NULL,
    category_type ENUM('income', 'expense') NOT NULL,
    color VARCHAR(7) DEFAULT '#64748b',
    icon VARCHAR(50) DEFAULT 'circle',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY unique_category (user_id, name, category_type),
    UNIQUE KEY unique_category_owner (id, user_id),

    CONSTRAINT fk_categories_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================
-- 4. TRANSACTIONS TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS transactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NULL,
    transaction_type ENUM('income', 'expense') NOT NULL,
    amount DECIMAL(19,4) NOT NULL,
    currency_code CHAR(3) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    transaction_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

INDEX idx_transaction_user_date (user_id, transaction_date),
INDEX idx_transaction_category (category_id),
INDEX idx_transaction_type (user_id, transaction_type),
INDEX idx_recurring_transaction_id (recurring_transaction_id),
    CONSTRAINT fk_transactions_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_transactions_category
        FOREIGN KEY (category_id, user_id)
        REFERENCES categories(id, user_id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_transactions_currency
        FOREIGN KEY (currency_code)
        REFERENCES currencies(code),
    CONSTRAINT chk_transaction_amount
        CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================
-- 5. BUDGETS TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS budgets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NULL,
    amount DECIMAL(19,4) NOT NULL,
    currency_code CHAR(3) NOT NULL,
    period_type ENUM('weekly', 'monthly', 'yearly') NOT NULL DEFAULT 'monthly',
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_budget_user_period (user_id, start_date, end_date),

    CONSTRAINT fk_budgets_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_budgets_category
        FOREIGN KEY (category_id, user_id)
        REFERENCES categories(id, user_id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_budgets_currency
        FOREIGN KEY (currency_code)
        REFERENCES currencies(code),

    CONSTRAINT chk_budget_amount
        CHECK (amount > 0),

    CONSTRAINT chk_budget_dates
        CHECK (end_date >= start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================
-- 6. EXCHANGE RATES TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS exchange_rates (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    from_currency CHAR(3) NOT NULL,
    to_currency CHAR(3) NOT NULL,
    exchange_rate DECIMAL(20,10) NOT NULL,
    rate_date DATE NOT NULL,
    source VARCHAR(100) DEFAULT 'manual',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY unique_exchange_rate (
        from_currency,
        to_currency,
        rate_date
    ),

    CONSTRAINT fk_exchange_from
        FOREIGN KEY (from_currency)
        REFERENCES currencies(code),

    CONSTRAINT fk_exchange_to
        FOREIGN KEY (to_currency)
        REFERENCES currencies(code),

    CONSTRAINT chk_exchange_rate
        CHECK (exchange_rate > 0),

    CONSTRAINT chk_exchange_currencies
        CHECK (from_currency <> to_currency)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
USE expensetracker;

CREATE TABLE IF NOT EXISTS recurring_transactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NULL,
    transaction_type ENUM('income', 'expense') NOT NULL,
    amount DECIMAL(19,4) NOT NULL,
    currency_code CHAR(3) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    frequency ENUM('daily', 'weekly', 'monthly', 'yearly') NOT NULL,
    start_date DATE NOT NULL,
    next_due_date DATE NOT NULL,
    end_date DATE DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_generated_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_recurring_due (is_active, next_due_date),
    INDEX idx_recurring_user (user_id),

    CONSTRAINT fk_recurring_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_recurring_category
        FOREIGN KEY (category_id, user_id)
        REFERENCES categories(id, user_id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_recurring_currency
        FOREIGN KEY (currency_code)
        REFERENCES currencies(code),

    CONSTRAINT chk_recurring_amount
        CHECK (amount > 0),

    CONSTRAINT chk_recurring_end_date
        CHECK (end_date IS NULL OR end_date >= start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add recurring transaction relationship after both tables exist.
ALTER TABLE transactions
    ADD CONSTRAINT fk_transaction_recurring
    FOREIGN KEY (recurring_transaction_id)
    REFERENCES recurring_transactions(id)
    ON DELETE SET NULL;
