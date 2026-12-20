-- Forge 0.5.0 security hardening. Apply after 001 and 002.
CREATE TABLE IF NOT EXISTS password_resets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id VARCHAR(100) NOT NULL,
 token_hash CHAR(64) NOT NULL UNIQUE,
 expires_at DATETIME NOT NULL,
 used_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_password_reset_user(user_id), INDEX idx_password_reset_expiry(expires_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS user_mfa (
 user_id VARCHAR(100) PRIMARY KEY,
 secret_encrypted TEXT NOT NULL,
 enabled_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS auth_sessions (
 id CHAR(32) PRIMARY KEY,
 user_id VARCHAR(100) NOT NULL,
 refresh_family_id CHAR(32) NOT NULL,
 ip_hash CHAR(64) NULL,
 user_agent_hash CHAR(64) NULL,
 last_seen_at DATETIME NOT NULL,
 expires_at DATETIME NOT NULL,
 revoked_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_auth_sessions_user(user_id), INDEX idx_auth_sessions_expiry(expires_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS revoked_jwts (
 jti VARCHAR(128) PRIMARY KEY,
 expires_at DATETIME NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_revoked_jwts_expiry(expires_at)
) ENGINE=InnoDB;
