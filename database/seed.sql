-- Données de démonstration pour database/schema.sql (SQLite).
-- Les comptes ci-dessous utilisent tous le mot de passe de démonstration : password
-- (hachage bcrypt). Ne pas réutiliser ces identifiants dans un environnement réel.
PRAGMA foreign_keys = ON;
BEGIN TRANSACTION;

INSERT OR IGNORE INTO users (id, full_name, email, password_hash, role) VALUES
    (1, 'Aina Rakoto', 'aina.utilisateur@bibliotheque.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'utilisateur'),
    (2, 'Miora Andry', 'miora.gestionnaire@bibliotheque.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'gestionnaire'),
    (3, 'Tovo Rabe', 'tovo.admin@bibliotheque.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'administrateur');

INSERT OR IGNORE INTO members (id, first_name, last_name, email, phone, address, registered_on) VALUES
    (1, 'Lala', 'Rasoanaivo', 'lala.rasoanaivo@example.test', '+261 34 00 000 01', 'Antananarivo', '2026-09-12'),
    (2, 'Hery', 'Rakotoarisoa', 'hery.rakotoarisoa@example.test', '+261 34 00 000 02', 'Ambohimangakely', '2026-10-03'),
    (3, 'Soa', 'Andriamihaja', 'soa.andriamihaja@example.test', '+261 34 00 000 03', 'Ankadifotsy', '2026-11-18'),
    (4, 'Fara', 'Ravelomanana', 'fara.ravelomanana@example.test', '+261 34 00 000 04', 'Ivandry', '2026-12-01');

INSERT OR IGNORE INTO categories (id, name, description) VALUES
    (1, 'Roman', 'Romans et littérature générale'),
    (2, 'Informatique', 'Programmation et culture numérique'),
    (3, 'Histoire', 'Histoire de Madagascar et du monde'),
    (4, 'Jeunesse', 'Albums et romans jeunesse');

INSERT OR IGNORE INTO books (id, category_id, title, author, isbn, publisher, published_year, description) VALUES
    (1, 1, 'L''Enfant noir', 'Camara Laye', '9782070360024', 'Pocket', 1953, 'Roman autobiographique.'),
    (2, 2, 'Apprendre PHP et SQLite', 'Nadia Ravel', '9782212678901', 'Éditions Démo', 2024, 'Introduction au développement web.'),
    (3, 3, 'Madagascar : histoire et société', 'Hanta Rakoto', '9789999900018', 'Éditions de l''Océan Indien', 2022, 'Repères historiques et culturels.'),
    (4, 4, 'Le Petit Prince', 'Antoine de Saint-Exupéry', '9782070612758', 'Gallimard', 1943, 'Conte pour petits et grands.');

INSERT OR IGNORE INTO copies (id, book_id, inventory_code, status) VALUES
    (1, 1, 'ROM-0001', 'emprunte'),
    (2, 1, 'ROM-0002', 'disponible'),
    (3, 2, 'INF-0001', 'disponible'),
    (4, 2, 'INF-0002', 'maintenance'),
    (5, 3, 'HIS-0001', 'emprunte'),
    (6, 4, 'JEU-0001', 'disponible');

INSERT OR IGNORE INTO loans (id, member_id, handled_by_user_id, borrowed_at, due_at, status, notes) VALUES
    (1, 1, 2, '2026-12-02', '2026-12-16', 'ouvert', 'Emprunt en cours.'),
    (2, 2, 2, '2026-11-20', '2026-12-04', 'termine', 'Retour complet.'),
    (3, 3, 1, '2026-12-05', '2026-12-19', 'ouvert', 'Emprunt en cours.');

INSERT OR IGNORE INTO loan_lines (id, loan_id, copy_id, returned_at, return_condition) VALUES
    (1, 1, 1, NULL, NULL),
    (2, 2, 3, '2026-12-03', 'bon'),
    (3, 3, 5, NULL, NULL);

COMMIT;
