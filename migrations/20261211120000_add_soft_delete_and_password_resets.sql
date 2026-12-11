ALTER TABLE produit ADD COLUMN deleted_at TEXT;

CREATE TABLE password_reset_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email_hash TEXT NOT NULL,
    user_id INTEGER REFERENCES utilisateur(id),
    token_hash TEXT UNIQUE,
    requested_at TEXT NOT NULL,
    expires_at TEXT,
    used_at TEXT
);

CREATE INDEX idx_password_reset_email_request
    ON password_reset_tokens(email_hash, requested_at);
