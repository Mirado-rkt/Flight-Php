-- Données de démonstration pour database/schema.sql (SQLite).
-- Tous les comptes de démonstration utilisent le mot de passe : password.
-- Ce hachage bcrypt et ces comptes sont réservés au développement.
PRAGMA foreign_keys = ON;
BEGIN TRANSACTION;

INSERT OR IGNORE INTO users (id, full_name, email, password_hash, role, email_verified_at) VALUES
    (1, 'Aina Rakoto', 'aina.utilisateur@bibliotheque.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'utilisateur', CURRENT_TIMESTAMP),
    (2, 'Miora Andry', 'miora.gestionnaire@bibliotheque.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'gestionnaire', CURRENT_TIMESTAMP),
    (3, 'Tovo Rabe', 'tovo.admin@bibliotheque.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'administrateur', CURRENT_TIMESTAMP),
    (4, 'Koto Jean', 'koto.utilisateur@bibliotheque.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'utilisateur', CURRENT_TIMESTAMP);

INSERT OR IGNORE INTO members (id, user_id, first_name, last_name, email, phone, address, registered_on) VALUES
    (1, 1, 'Aina', 'Rakoto', 'aina.utilisateur@bibliotheque.test', '+261 34 00 000 01', 'Antananarivo', '2026-09-12'),
    (2, 4, 'Koto', 'Jean', 'koto.utilisateur@bibliotheque.test', '+261 34 00 000 02', 'Ambohimangakely', '2026-10-03'),
    (3, NULL, 'Soa', 'Andriamihaja', 'soa.andriamihaja@example.test', '+261 34 00 000 03', 'Ankadifotsy', '2026-11-18'),
    (4, NULL, 'Fara', 'Ravelomanana', 'fara.ravelomanana@example.test', '+261 34 00 000 04', 'Ivandry', '2026-12-01');

INSERT OR IGNORE INTO categories (id, name, description) VALUES
    (1, 'Roman', 'Romans et littérature générale'),
    (2, 'Informatique', 'Programmation et culture numérique'),
    (3, 'Histoire', 'Histoire de Madagascar et du monde'),
    (4, 'Jeunesse', 'Albums et romans jeunesse');

INSERT OR IGNORE INTO books (id, category_id, title, author, isbn, publisher, published_year, price, stock, description) VALUES
    (1, 1, 'L''Enfant noir', 'Camara Laye', '9782070360024', 'Pocket', 1953, 25000, 12, 'Roman autobiographique.'),
    (2, 2, 'Apprendre PHP et SQLite', 'Nadia Ravel', '9782212678901', 'Éditions Démo', 2024, 45000, 8, 'Introduction au développement web.'),
    (3, 3, 'Madagascar : histoire et société', 'Hanta Rakoto', '9789999900018', 'Éditions de l''Océan Indien', 2022, 38000, 5, 'Repères historiques et culturels.'),
    (4, 4, 'Le Petit Prince', 'Antoine de Saint-Exupéry', '9782070612758', 'Gallimard', 1943, 22000, 15, 'Conte pour petits et grands.');

INSERT OR IGNORE INTO orders (id, user_id, member_id, status, total_amount, notes, ordered_at) VALUES
    (1, 1, 1, 'traitee', 70000, 'Commande de Aina traitée.', '2026-12-02'),
    (2, 4, 2, 'traitee', 45000, 'Commande de Koto traitée.', '2026-12-04'),
    (3, 1, 1, 'envoyee', 22000, 'Commande envoyée en attente de validation.', '2026-12-08');

INSERT OR IGNORE INTO order_lines (id, order_id, book_id, quantity, unit_price, line_total) VALUES
    (1, 1, 1, 1, 25000, 25000),
    (2, 1, 2, 1, 45000, 45000),
    (3, 2, 2, 1, 45000, 45000),
    (4, 3, 4, 1, 22000, 22000);

COMMIT;
