ALTER TABLE utilisateur ADD COLUMN email_verified_at TEXT;
ALTER TABLE utilisateur ADD COLUMN pending_email TEXT;

UPDATE utilisateur
SET email_verified_at = CURRENT_TIMESTAMP
WHERE email_verified_at IS NULL;

CREATE TABLE email_verification_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER REFERENCES utilisateur(id),
    email_hash TEXT NOT NULL,
    token_hash TEXT UNIQUE,
    requested_at TEXT NOT NULL,
    expires_at TEXT,
    used_at TEXT
);

CREATE INDEX idx_email_verification_email_request
    ON email_verification_tokens(email_hash, requested_at);

CREATE TABLE audit_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    action TEXT NOT NULL,
    actor_user_id INTEGER REFERENCES utilisateur(id) ON DELETE SET NULL,
    target_user_id INTEGER REFERENCES utilisateur(id) ON DELETE SET NULL,
    target_type TEXT,
    target_id INTEGER,
    old_role TEXT,
    new_role TEXT,
    occurred_at TEXT NOT NULL
);

CREATE INDEX idx_audit_log_time ON audit_log(occurred_at DESC);
CREATE INDEX idx_audit_log_actor ON audit_log(actor_user_id);
CREATE INDEX idx_audit_log_target ON audit_log(target_user_id);
