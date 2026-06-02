-- ============================================================
-- BASE DE DONNÉES : budget_collaboratif
-- Script complet avec schéma + données de test
-- ============================================================

CREATE DATABASE IF NOT EXISTS budget_collaboratif
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE budget_collaboratif;

-- ============================================================
-- TABLE : users
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nom           VARCHAR(100)  NOT NULL,
    email         VARCHAR(150)  NOT NULL UNIQUE,
    password_hash VARCHAR(255)  NOT NULL,
    role          ENUM('user','admin') DEFAULT 'user',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active     TINYINT(1)    DEFAULT 0,
    avatar        VARCHAR(255)  DEFAULT NULL,
    INDEX idx_email (email)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE : categories
-- ============================================================
CREATE TABLE IF NOT EXISTS categories (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nom        VARCHAR(100) NOT NULL,
    type       ENUM('revenu','depense','both') DEFAULT 'both',
    icone      VARCHAR(50)  DEFAULT '💰',
    couleur    VARCHAR(7)   DEFAULT '#2563EB',
    user_id    INT          NULL,
    is_default TINYINT(1)  DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE : budgets
-- ============================================================
CREATE TABLE IF NOT EXISTS budgets (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    nom            VARCHAR(150)  NOT NULL,
    periode        ENUM('mensuel','hebdo','custom') DEFAULT 'mensuel',
    plafond_global DECIMAL(10,2) NOT NULL,
    date_debut     DATE          NOT NULL,
    date_fin       DATE          NOT NULL,
    is_shared      TINYINT(1)   DEFAULT 0,
    created_by     INT           NOT NULL,
    created_at     TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    description    TEXT          NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_created_by (created_by),
    INDEX idx_periode (date_debut, date_fin)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE : budget_membres
-- ============================================================
CREATE TABLE IF NOT EXISTS budget_membres (
    budget_id INT NOT NULL,
    user_id   INT NOT NULL,
    role      ENUM('owner','member','viewer') DEFAULT 'member',
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (budget_id, user_id),
    FOREIGN KEY (budget_id) REFERENCES budgets(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE : budget_categories
-- ============================================================
CREATE TABLE IF NOT EXISTS budget_categories (
    budget_id    INT            NOT NULL,
    categorie_id INT            NOT NULL,
    plafond      DECIMAL(10,2)  NOT NULL,
    PRIMARY KEY (budget_id, categorie_id),
    FOREIGN KEY (budget_id)    REFERENCES budgets(id)    ON DELETE CASCADE,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE : transactions
-- ============================================================
CREATE TABLE IF NOT EXISTS transactions (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT            NOT NULL,
    categorie_id INT            NULL,
    montant      DECIMAL(10,2)  NOT NULL,
    type         ENUM('revenu','depense') NOT NULL,
    date         DATE           NOT NULL,
    description  VARCHAR(255)   NULL,
    budget_id    INT            NULL,
    created_at   TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)      REFERENCES users(id)       ON DELETE CASCADE,
    FOREIGN KEY (categorie_id) REFERENCES categories(id)  ON DELETE SET NULL,
    FOREIGN KEY (budget_id)    REFERENCES budgets(id)     ON DELETE SET NULL,
    INDEX idx_user_date (user_id, date),
    INDEX idx_type (type)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE : alertes
-- ============================================================
CREATE TABLE IF NOT EXISTS alertes (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    budget_id  INT            NOT NULL,
    user_id    INT            NOT NULL,
    type       ENUM('warning','danger','info') DEFAULT 'warning',
    seuil      DECIMAL(5,2)   NOT NULL,
    message    VARCHAR(255)   NULL,
    is_read    TINYINT(1)    DEFAULT 0,
    created_at TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (budget_id) REFERENCES budgets(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read)
) ENGINE=InnoDB;

-- ============================================================
-- DONNÉES DE TEST
-- ============================================================

-- Utilisateurs
-- admin@budget.com / Admin123!
-- user1@budget.com / User123!
-- user2@budget.com / User123!

INSERT INTO users (nom, email, password_hash, role, is_active) VALUES
('Administrateur',  'admin@budget.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1),
('Marie Dupont',    'user1@budget.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user',  1),
('Jean Martin',     'user2@budget.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user',  1);

-- Note: les mots de passe ci-dessus sont 'password' (hash Laravel demo).
-- Pour un vrai test, regénérez avec: password_hash('Admin123!', PASSWORD_BCRYPT)

-- Catégories par défaut
INSERT INTO categories (nom, type, icone, couleur, user_id, is_default) VALUES
('Alimentation',  'depense', '🛒', '#EF4444', NULL, 1),
('Transport',     'depense', '🚗', '#F59E0B', NULL, 1),
('Logement',      'depense', '🏠', '#8B5CF6', NULL, 1),
('Santé',         'depense', '💊', '#EC4899', NULL, 1),
('Loisirs',       'depense', '🎮', '#06B6D4', NULL, 1),
('Études',        'depense', '📚', '#84CC16', NULL, 1),
('Salaire',       'revenu',  '💼', '#10B981', NULL, 1),
('Freelance',     'revenu',  '💻', '#2563EB', NULL, 1),
('Investissement','revenu',  '📈', '#F97316', NULL, 1),
('Autre',         'both',    '📦', '#6B7280', NULL, 1);

-- Budget individuel Marie (mensuel Mars 2026)
INSERT INTO budgets (nom, periode, plafond_global, date_debut, date_fin, is_shared, created_by, description) VALUES
('Budget Mars 2026',  'mensuel', 2000.00, '2026-03-01', '2026-03-31', 0, 2, 'Budget personnel mensuel'),
('Budget Avril 2026', 'mensuel', 2000.00, '2026-04-01', '2026-04-30', 0, 2, 'Budget personnel mensuel'),
('Budget Mai 2026',   'mensuel', 2200.00, '2026-05-01', '2026-05-31', 0, 2, 'Budget personnel mensuel');

-- Budget partagé Marie + Jean
INSERT INTO budgets (nom, periode, plafond_global, date_debut, date_fin, is_shared, created_by, description) VALUES
('Vacances Été 2026', 'custom', 3000.00, '2026-06-01', '2026-08-31', 1, 2, 'Budget vacances partagé Marie & Jean');

-- Membres budgets
INSERT INTO budget_membres (budget_id, user_id, role) VALUES
(1, 2, 'owner'),
(2, 2, 'owner'),
(3, 2, 'owner'),
(4, 2, 'owner'),
(4, 3, 'member');

-- Plafonds par catégorie (budget Mai 2026)
INSERT INTO budget_categories (budget_id, categorie_id, plafond) VALUES
(3, 1, 400.00),  -- Alimentation
(3, 2, 150.00),  -- Transport
(3, 3, 800.00),  -- Logement
(3, 4, 100.00),  -- Santé
(3, 5, 200.00),  -- Loisirs
(3, 6, 150.00);  -- Études

-- Plafonds budget vacances
INSERT INTO budget_categories (budget_id, categorie_id, plafond) VALUES
(4, 1, 600.00),  -- Alimentation
(4, 2, 400.00),  -- Transport
(4, 3, 1500.00), -- Logement
(4, 5, 500.00);  -- Loisirs

-- Transactions Marie - Mars 2026
INSERT INTO transactions (user_id, categorie_id, montant, type, date, description, budget_id) VALUES
(2, 7,  2200.00, 'revenu',  '2026-03-01', 'Salaire Mars',           1),
(2, 1,   380.00, 'depense', '2026-03-03', 'Courses supermarché',    1),
(2, 2,    45.00, 'depense', '2026-03-05', 'Abonnement transport',   1),
(2, 3,   750.00, 'depense', '2026-03-05', 'Loyer + charges',        1),
(2, 5,    35.00, 'depense', '2026-03-08', 'Cinema + restaurant',    1),
(2, 1,    92.00, 'depense', '2026-03-12', 'Restaurant déjeuner',    1),
(2, 4,    55.00, 'depense', '2026-03-15', 'Pharmacie',              1),
(2, 6,   120.00, 'depense', '2026-03-18', 'Livres universitaires',  1),
(2, 2,    30.00, 'depense', '2026-03-20', 'Essence voiture',        1),
(2, 5,    60.00, 'depense', '2026-03-25', 'Sortie weekend',         1),
(2, 8,   350.00, 'revenu',  '2026-03-28', 'Mission freelance',      1);

-- Transactions Marie - Avril 2026
INSERT INTO transactions (user_id, categorie_id, montant, type, date, description, budget_id) VALUES
(2, 7,  2200.00, 'revenu',  '2026-04-01', 'Salaire Avril',          2),
(2, 1,   410.00, 'depense', '2026-04-04', 'Courses Leclerc',        2),
(2, 2,    45.00, 'depense', '2026-04-05', 'Pass Navigo',            2),
(2, 3,   750.00, 'depense', '2026-04-05', 'Loyer Avril',            2),
(2, 4,    80.00, 'depense', '2026-04-10', 'Consultation médecin',   2),
(2, 5,   110.00, 'depense', '2026-04-14', 'Netflix + Spotify',      2),
(2, 1,   145.00, 'depense', '2026-04-18', 'Restaurant anniversaire',2),
(2, 6,    65.00, 'depense', '2026-04-22', 'Cours en ligne',         2),
(2, 9,   500.00, 'revenu',  '2026-04-25', 'Dividendes actions',     2),
(2, 2,    40.00, 'depense', '2026-04-28', 'Parking + péage',        2);

-- Transactions Marie - Mai 2026
INSERT INTO transactions (user_id, categorie_id, montant, type, date, description, budget_id) VALUES
(2, 7,  2200.00, 'revenu',  '2026-05-01', 'Salaire Mai',            3),
(2, 1,   320.00, 'depense', '2026-05-03', 'Supermarché semaine 1',  3),
(2, 2,    45.00, 'depense', '2026-05-05', 'Transport mensuel',      3),
(2, 3,   750.00, 'depense', '2026-05-05', 'Loyer Mai',              3),
(2, 1,    85.00, 'depense', '2026-05-10', 'Épicerie bio',           3),
(2, 4,    35.00, 'depense', '2026-05-12', 'Mutuelle santé',         3),
(2, 5,    90.00, 'depense', '2026-05-17', 'Concert + boissons',     3),
(2, 6,   140.00, 'depense', '2026-05-20', 'Formation certifiante',  3),
(2, 8,   480.00, 'revenu',  '2026-05-22', 'Projet freelance web',   3),
(2, 1,    75.00, 'depense', '2026-05-25', 'Marché local',           3);

-- Transactions Jean - Mai 2026
INSERT INTO transactions (user_id, categorie_id, montant, type, date, description, budget_id) VALUES
(3, 7,  1800.00, 'revenu',  '2026-05-01', 'Salaire Mai Jean',       NULL),
(3, 1,   250.00, 'depense', '2026-05-05', 'Courses alimentation',   NULL),
(3, 2,    60.00, 'depense', '2026-05-07', 'Carburant',              NULL),
(3, 3,   650.00, 'depense', '2026-05-05', 'Loyer Jean',             NULL),
(3, 5,    75.00, 'depense', '2026-05-15', 'Jeux vidéo',             NULL);

-- Transactions budget vacances partagé
INSERT INTO transactions (user_id, categorie_id, montant, type, date, description, budget_id) VALUES
(2, 2,   350.00, 'depense', '2026-06-01', 'Billets avion Marseille', 4),
(3, 3,   800.00, 'depense', '2026-06-01', 'Location villa 1 semaine',4),
(2, 1,   120.00, 'depense', '2026-06-05', 'Courses vacances',        4),
(3, 5,   200.00, 'depense', '2026-06-10', 'Activités nautiques',     4);

-- Alertes
INSERT INTO alertes (budget_id, user_id, type, seuil, message, is_read) VALUES
(3, 2, 'warning', 80.00, 'Vous avez consommé 80% de votre budget Alimentation en Mai', 0),
(4, 2, 'info',    50.00, 'Budget vacances : 50% consommé - restez vigilant !',         0),
(4, 3, 'info',    50.00, 'Budget vacances partagé : 50% atteint',                      1);
