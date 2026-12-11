DROP TABLE IF EXISTS order_status_history;
DROP TABLE IF EXISTS password_reset_requests;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS order_lines;
DROP TABLE IF EXISTS consultations;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS animal_owners;
DROP TABLE IF EXISTS animals;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS email_verifications;
DROP TABLE IF EXISTS users;

DROP TABLE IF EXISTS audit_log;

CREATE TABLE users (
    id            INTEGER PRIMARY KEY,
    name          TEXT    NOT NULL,
    email         TEXT    NOT NULL UNIQUE,
    password_hash TEXT    NOT NULL,
    role          TEXT    NULL CHECK (role IN ('user', 'manager', 'admin')),
    is_active     INTEGER NOT NULL DEFAULT 0 CHECK (is_active IN (0, 1)),
    email_verified_at     TEXT NULL,
    created_at    TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at    TEXT    NOT NULL DEFAULT (datetime('now')),

    CHECK (is_active = 0 OR role IS NOT NULL)
);


CREATE TABLE customers (
    id         INTEGER PRIMARY KEY,
    last_name  TEXT NOT NULL,
    first_name TEXT NULL,
    phone      TEXT NOT NULL,
    email      TEXT NULL,
    address    TEXT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT NULL
);


CREATE TABLE animals (
    id         INTEGER PRIMARY KEY,
    name       TEXT NOT NULL,
    species    TEXT NOT NULL,
    breed      TEXT NULL,
    sex        TEXT NOT NULL DEFAULT '?' CHECK (sex IN ('M', 'F', '?')),
    birth_date TEXT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT NULL
);


CREATE TABLE animal_owners (
    animal_id   INTEGER NOT NULL REFERENCES animals (id),
    customer_id INTEGER NOT NULL REFERENCES customers (id),
    is_primary  INTEGER NOT NULL DEFAULT 0 CHECK (is_primary IN (0, 1)),
    since       TEXT    NULL,
    until       TEXT    NULL,
    PRIMARY KEY (animal_id, customer_id)
);


CREATE UNIQUE INDEX ux_animal_primary_owner
    ON animal_owners (animal_id)
    WHERE is_primary = 1 AND until IS NULL;

CREATE INDEX ix_animal_owners_customer ON animal_owners (customer_id);


CREATE TABLE categories (
    id   INTEGER PRIMARY KEY,
    name TEXT NOT NULL UNIQUE
);

CREATE TABLE products (
    id          INTEGER PRIMARY KEY,
    category_id INTEGER NOT NULL REFERENCES categories (id),
    name        TEXT    NOT NULL,
    unit_price  INTEGER NOT NULL CHECK (unit_price >= 0),
    is_active   INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    deleted_at  TEXT    NULL
);

CREATE INDEX ix_products_category ON products (category_id);


CREATE TABLE orders (
    id          INTEGER PRIMARY KEY,
    customer_id INTEGER NOT NULL REFERENCES customers (id),
    created_by  INTEGER NOT NULL REFERENCES users (id),
    visit_date  TEXT    NOT NULL,
    status      TEXT    NOT NULL DEFAULT 'open'
                CHECK (status IN ('open', 'done', 'paid', 'cancelled')),
    created_at  TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at  TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX ix_orders_customer   ON orders (customer_id);
CREATE INDEX ix_orders_visit_date ON orders (visit_date);


CREATE TABLE consultations (
    id           INTEGER PRIMARY KEY,
    order_id     INTEGER NOT NULL REFERENCES orders (id),
    animal_id    INTEGER NOT NULL REFERENCES animals (id),
    reason       TEXT    NOT NULL,
    weight_kg    REAL    NULL CHECK (weight_kg IS NULL OR weight_kg > 0),
    diagnosis    TEXT    NULL,
    treatment    TEXT    NULL,
    diagnosed_by INTEGER NULL REFERENCES users (id),
    created_at   TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at   TEXT    NOT NULL DEFAULT (datetime('now')),
    UNIQUE (order_id, animal_id),
    UNIQUE (id, order_id)
);

CREATE INDEX ix_consultations_animal ON consultations (animal_id);


CREATE TABLE order_lines (
    id              INTEGER PRIMARY KEY,
    order_id        INTEGER NOT NULL REFERENCES orders (id),
    consultation_id INTEGER NULL,
    product_id      INTEGER NOT NULL REFERENCES products (id),
    quantity        INTEGER NOT NULL CHECK (quantity > 0),
    unit_price      INTEGER NOT NULL CHECK (unit_price >= 0),

    FOREIGN KEY (consultation_id, order_id) REFERENCES consultations (id, order_id)
);

CREATE INDEX ix_order_lines_order        ON order_lines (order_id);
CREATE INDEX ix_order_lines_consultation ON order_lines (consultation_id);


-- Jetons de réinitialisation : seul le hachage est stocké
CREATE TABLE password_resets (
    id          INTEGER PRIMARY KEY,
    user_id     INTEGER NOT NULL REFERENCES users (id),
    token_hash  TEXT    NOT NULL UNIQUE,
    expires_at  TEXT    NOT NULL,
    used_at     TEXT    NULL,
    created_at  TEXT    NOT NULL DEFAULT (datetime('now'))
);

-- Toutes les demandes, même pour une adresse inconnue (pour la limite)
CREATE TABLE password_reset_requests (
    id          INTEGER PRIMARY KEY,
    email       TEXT    NOT NULL,
    ip          TEXT    NOT NULL,
    created_at  TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX ix_reset_requests_email ON password_reset_requests (email, created_at);


-- Historique des changements de statut d'un passage (qui, quand, de quoi vers quoi)
CREATE TABLE order_status_history (
    id          INTEGER PRIMARY KEY,
    order_id    INTEGER NOT NULL REFERENCES orders (id),
    from_status TEXT    NULL,                 -- NULL : création du passage
    to_status   TEXT    NOT NULL,
    user_id     INTEGER NOT NULL REFERENCES users (id),
    created_at  TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX ix_status_history_order ON order_status_history (order_id, created_at);

CREATE TABLE audit_log (
    id          INTEGER PRIMARY KEY,
    user_id     INTEGER NULL REFERENCES users(id),
    action      TEXT    NOT NULL,
    target_type TEXT    NULL,
    target_id   INTEGER NULL,
    details     TEXT    NULL,
    ip          TEXT    NULL,
    created_at  TEXT    NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX ix_audit_log_created ON audit_log(created_at);
CREATE INDEX ix_audit_log_action ON audit_log(action, created_at);
CREATE INDEX ix_audit_log_user ON audit_log(user_id, created_at);

CREATE TABLE email_verifications (
    id          INTEGER PRIMARY KEY,
    user_id     INTEGER NOT NULL REFERENCES users(id),
    new_email   TEXT    NOT NULL,
    token_hash  TEXT    NOT NULL UNIQUE,
    expires_at  TEXT    NOT NULL,
    used_at     TEXT    NULL,
    created_at  TEXT    NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX ix_email_verifications_user ON email_verifications (user_id, created_at);
