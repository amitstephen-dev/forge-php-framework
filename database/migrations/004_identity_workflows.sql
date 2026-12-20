ALTER TABLE users ADD COLUMN email_verified_at DATETIME NULL;
-- Forge 0.6.0 identity workflows. Apply after migrations 001-003.
CREATE TABLE IF NOT EXISTS mfa_recovery_codes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id VARCHAR(100) NOT NULL,
 code_hash VARCHAR(255) NOT NULL,
 used_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_recovery_user(user_id), INDEX idx_recovery_unused(user_id,used_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS email_verifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id VARCHAR(100) NOT NULL,
 token_hash CHAR(64) NOT NULL UNIQUE,
 expires_at DATETIME NOT NULL,
 used_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_email_verify_user(user_id), INDEX idx_email_verify_expiry(expires_at)
) ENGINE=InnoDB;
