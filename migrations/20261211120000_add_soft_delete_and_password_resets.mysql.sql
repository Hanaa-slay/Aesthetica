ALTER TABLE produit ADD COLUMN deleted_at DATETIME NULL;

CREATE TABLE password_reset_tokens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    email_hash CHAR(64) NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    token_hash CHAR(64) NULL,
    requested_at DATETIME NOT NULL,
    expires_at DATETIME NULL,
    used_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_password_reset_token_hash (token_hash),
    KEY idx_password_reset_email_request (email_hash, requested_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
