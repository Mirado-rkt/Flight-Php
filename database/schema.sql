-- Schéma SQLite pour l'application de gestion de bibliothèque.
-- Activer les clés étrangères sur chaque connexion SQLite.
PRAGMA foreign_keys = ON;

-- Entités, attributs, types, clés et contraintes
-- User(id INTEGER PK, full_name TEXT NOT NULL, email TEXT NOT NULL UNIQUE,
--      password_hash TEXT NOT NULL, role TEXT NOT NULL CHECK, is_active INTEGER CHECK,
--      created_at TEXT NOT NULL, updated_at TEXT NOT NULL)
-- Member(id INTEGER PK, user_id INTEGER FK UNIQUE NULL, first_name TEXT NOT NULL,
--        last_name TEXT NOT NULL, email TEXT UNIQUE NULL, phone TEXT NULL,
--        address TEXT NULL, registered_on TEXT NOT NULL, is_active INTEGER CHECK,
--        created_at TEXT NOT NULL, deleted_at TEXT NULL)
-- Category(id INTEGER PK, name TEXT NOT NULL UNIQUE, description TEXT NULL,
--          created_at TEXT NOT NULL, deleted_at TEXT NULL)
-- Book(id INTEGER PK, category_id INTEGER FK, title TEXT NOT NULL, author TEXT NOT NULL,
--      isbn TEXT UNIQUE NULL, publisher TEXT NULL, published_year INTEGER CHECK NULL,
--      description TEXT NULL, created_at TEXT NOT NULL, deleted_at TEXT NULL)
-- Copy(id INTEGER PK, book_id INTEGER FK, inventory_code TEXT NOT NULL UNIQUE,
--      status TEXT NOT NULL CHECK, created_at TEXT NOT NULL)
-- Loan(id INTEGER PK, member_id INTEGER FK, handled_by_user_id INTEGER FK,
--      borrowed_at TEXT NOT NULL, due_at TEXT NOT NULL, status TEXT NOT NULL CHECK,
--      notes TEXT NULL, created_at TEXT NOT NULL, CHECK(due_at >= borrowed_at))
-- LoanLine(id INTEGER PK, loan_id INTEGER FK, copy_id INTEGER FK,
--          returned_at TEXT NULL, return_condition TEXT NULL,
--          UNIQUE(loan_id, copy_id))

CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name     TEXT NOT NULL CHECK (length(trim(full_name)) > 0),
    email         TEXT NOT NULL COLLATE NOCASE UNIQUE
                  CHECK (length(trim(email)) BETWEEN 5 AND 254),
    password_hash TEXT NOT NULL CHECK (length(password_hash) >= 20),
    role          TEXT NOT NULL CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur')),
    is_active     INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS members (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id       INTEGER UNIQUE,
    first_name    TEXT NOT NULL CHECK (length(trim(first_name)) > 0),
    last_name     TEXT NOT NULL CHECK (length(trim(last_name)) > 0),
    email         TEXT COLLATE NOCASE UNIQUE,
    phone         TEXT,
    address       TEXT,
    registered_on TEXT NOT NULL DEFAULT (date('now')) CHECK (date(registered_on) IS NOT NULL),
    is_active     INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at    TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS categories (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT NOT NULL COLLATE NOCASE UNIQUE CHECK (length(trim(name)) > 0),
    description TEXT,
    created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at  TEXT
);

CREATE TABLE IF NOT EXISTS books (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id    INTEGER NOT NULL,
    title          TEXT NOT NULL CHECK (length(trim(title)) > 0),
    author         TEXT NOT NULL CHECK (length(trim(author)) > 0),
    isbn           TEXT COLLATE NOCASE UNIQUE
                   CHECK (isbn IS NULL OR length(replace(replace(replace(isbn, '-', ''), ' ', ''), 'X', '0')) IN (10, 13)),
    publisher      TEXT,
    published_year INTEGER CHECK (published_year IS NULL OR published_year BETWEEN 1000 AND 2100),
    description    TEXT,
    created_at     TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at     TEXT,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS copies (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    book_id        INTEGER NOT NULL,
    inventory_code TEXT NOT NULL COLLATE NOCASE UNIQUE CHECK (length(trim(inventory_code)) > 0),
    status         TEXT NOT NULL DEFAULT 'disponible'
                   CHECK (status IN ('disponible', 'emprunte', 'maintenance', 'perdu')),
    created_at     TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS loans (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    member_id         INTEGER NOT NULL,
    handled_by_user_id INTEGER NOT NULL,
    borrowed_at       TEXT NOT NULL DEFAULT (date('now')) CHECK (date(borrowed_at) IS NOT NULL),
    due_at            TEXT NOT NULL CHECK (date(due_at) IS NOT NULL AND due_at >= borrowed_at),
    status            TEXT NOT NULL DEFAULT 'ouvert'
                      CHECK (status IN ('ouvert', 'termine', 'annule')),
    notes             TEXT,
    created_at        TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (handled_by_user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS loan_lines (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    loan_id          INTEGER NOT NULL,
    copy_id          INTEGER NOT NULL,
    returned_at      TEXT CHECK (returned_at IS NULL OR date(returned_at) IS NOT NULL),
    return_condition TEXT CHECK (return_condition IS NULL OR return_condition IN ('bon', 'abime', 'perdu')),
    UNIQUE (loan_id, copy_id),
    FOREIGN KEY (loan_id) REFERENCES loans(id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (copy_id) REFERENCES copies(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CHECK (returned_at IS NOT NULL OR return_condition IS NULL)
);

CREATE INDEX IF NOT EXISTS idx_members_name ON members(last_name, first_name);
CREATE INDEX IF NOT EXISTS idx_books_title ON books(title);
CREATE INDEX IF NOT EXISTS idx_books_category ON books(category_id);
CREATE INDEX IF NOT EXISTS idx_copies_book_status ON copies(book_id, status);
CREATE INDEX IF NOT EXISTS idx_loans_member_date ON loans(member_id, borrowed_at DESC);
CREATE INDEX IF NOT EXISTS idx_loans_due_status ON loans(status, due_at);
CREATE INDEX IF NOT EXISTS idx_loan_lines_loan ON loan_lines(loan_id);
-- Un exemplaire ne peut figurer que dans un emprunt non rendu à la fois.
CREATE UNIQUE INDEX IF NOT EXISTS idx_loan_lines_copy_active
    ON loan_lines(copy_id) WHERE returned_at IS NULL;
