-- Prompnotary Database Schema

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    api_token VARCHAR(64) UNIQUE,
    api_token_created_at TIMESTAMP NULL,
    full_name VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    status ENUM('active', 'suspended', 'deleted') DEFAULT 'active',
    INDEX idx_email (email),
    INDEX idx_api_token (api_token),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notarizations table
CREATE TABLE IF NOT EXISTS notarizations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(36) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    document_hash VARCHAR(64) NOT NULL,
    document_name VARCHAR(255),
    document_size INT,
    document_type VARCHAR(100),
    description TEXT,
    blockchain_network VARCHAR(50) NOT NULL,
    blockchain_tx VARCHAR(255) NOT NULL,
    blockchain_address VARCHAR(255),
    notarized_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    metadata JSON,
    status ENUM('pending', 'confirmed', 'failed') DEFAULT 'pending',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_document_hash (document_hash),
    INDEX idx_user_id (user_id),
    INDEX idx_blockchain_tx (blockchain_tx),
    INDEX idx_uuid (uuid),
    INDEX idx_notarized_at (notarized_at),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- API logs table (for monitoring and rate limiting)
CREATE TABLE IF NOT EXISTS api_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    endpoint VARCHAR(255) NOT NULL,
    method VARCHAR(10) NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    request_data JSON,
    response_code INT,
    response_time INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_endpoint (endpoint),
    INDEX idx_created_at (created_at),
    INDEX idx_ip_address (ip_address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Certificates table (for tracking generated certificates)
CREATE TABLE IF NOT EXISTS certificates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    notarization_id INT NOT NULL,
    certificate_hash VARCHAR(64) NOT NULL,
    format VARCHAR(20) DEFAULT 'pdf',
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    downloaded_count INT DEFAULT 0,
    last_downloaded_at TIMESTAMP NULL,
    FOREIGN KEY (notarization_id) REFERENCES notarizations(id) ON DELETE CASCADE,
    INDEX idx_notarization_id (notarization_id),
    INDEX idx_certificate_hash (certificate_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sessions table (for web app session management)
CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id INT NOT NULL,
    data TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verification attempts table (for analytics)
CREATE TABLE IF NOT EXISTS verification_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_hash VARCHAR(64) NOT NULL,
    notarization_id INT,
    found BOOLEAN DEFAULT FALSE,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (notarization_id) REFERENCES notarizations(id) ON DELETE SET NULL,
    INDEX idx_document_hash (document_hash),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
