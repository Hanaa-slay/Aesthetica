ALTER TABLE utilisateur
    ADD COLUMN email_verified_at DATETIME NULL,
    ADD COLUMN pending_email VARCHAR(255) NULL;

UPDATE utilisateur
SET email_verified_at = CURRENT_TIMESTAMP
WHERE email_verified_at IS NULL;

CREATE TABLE email_verification_tokens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NULL,
    email_hash CHAR(64) NOT NULL,
    token_hash CHAR(64) NULL,
    requested_at DATETIME NOT NULL,
    expires_at DATETIME NULL,
    used_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_email_verification_token_hash (token_hash),
    KEY idx_email_verification_email_request (email_hash, requested_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE audit_log (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    action VARCHAR(64) NOT NULL,
    actor_user_id BIGINT UNSIGNED NULL,
    target_user_id BIGINT UNSIGNED NULL,
    target_type VARCHAR(32) NULL,
    target_id BIGINT UNSIGNED NULL,
    old_role VARCHAR(32) NULL,
    new_role VARCHAR(32) NULL,
    occurred_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_audit_log_time (occurred_at),
    KEY idx_audit_log_actor (actor_user_id),
    KEY idx_audit_log_target (target_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
