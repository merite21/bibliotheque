-- ============================================================
-- SYST?ME DE GESTION DE BIBLIOTH?QUE
-- Base de donn?es compl?te
-- ============================================================

SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS bibliotheque CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bibliotheque;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS amende;
DROP TABLE IF EXISTS reservation;
DROP TABLE IF EXISTS pret;
DROP TABLE IF EXISTS exemplaire;
DROP TABLE IF EXISTS livre_auteur;
DROP TABLE IF EXISTS livre;
DROP TABLE IF EXISTS bibliothecaire;
DROP TABLE IF EXISTS membre;
DROP TABLE IF EXISTS auteur;
DROP TABLE IF EXISTS categorie;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- TABLE CATEGORIE
-- ============================================================
CREATE TABLE categorie (
    id_categorie INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    duree_max_pret INT NOT NULL DEFAULT 14 COMMENT 'Dur?e max en jours'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE LIVRE
-- ============================================================
CREATE TABLE livre (
    isbn VARCHAR(20) PRIMARY KEY,
    titre VARCHAR(255) NOT NULL,
    editeur VARCHAR(150),
    annee_publication YEAR DEFAULT NULL,
    id_categorie INT NOT NULL,
    couverture VARCHAR(255) DEFAULT NULL,
    resume TEXT,
    FOREIGN KEY (id_categorie) REFERENCES categorie(id_categorie)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE AUTEUR
-- ============================================================
CREATE TABLE auteur (
    id_auteur INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100),
    nationalite VARCHAR(80)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE LIVRE_AUTEUR
-- ============================================================
CREATE TABLE livre_auteur (
    isbn VARCHAR(20) NOT NULL,
    id_auteur INT NOT NULL,
    PRIMARY KEY (isbn, id_auteur),
    FOREIGN KEY (isbn) REFERENCES livre(isbn) ON DELETE CASCADE,
    FOREIGN KEY (id_auteur) REFERENCES auteur(id_auteur) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE EXEMPLAIRE
-- ============================================================
CREATE TABLE exemplaire (
    id_exemplaire INT AUTO_INCREMENT PRIMARY KEY,
    isbn VARCHAR(20) NOT NULL,
    code_barres VARCHAR(50) NOT NULL UNIQUE,
    etat ENUM('DISPONIBLE','EMPRUNTE','RESERVE','ABIME','PERDU') NOT NULL DEFAULT 'DISPONIBLE',
    localisation VARCHAR(100),
    FOREIGN KEY (isbn) REFERENCES livre(isbn) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE MEMBRE
-- ============================================================
CREATE TABLE membre (
    id_membre INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    adresse TEXT,
    date_inscription DATE NOT NULL DEFAULT (CURRENT_DATE),
    date_expiration DATE,
    statut ENUM('ACTIF','SUSPENDU','EXPIRE') NOT NULL DEFAULT 'ACTIF',
    quota_prets INT NOT NULL DEFAULT 3
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE BIBLIOTHECAIRE
-- ============================================================
CREATE TABLE bibliothecaire (
    id_bibliothecaire INT AUTO_INCREMENT PRIMARY KEY,
    matricule VARCHAR(20) NOT NULL UNIQUE,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('AGENT','RESPONSABLE','ADMINISTRATEUR') NOT NULL DEFAULT 'AGENT'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE PRET
-- ============================================================
CREATE TABLE pret (
    id_pret INT AUTO_INCREMENT PRIMARY KEY,
    id_membre INT NOT NULL,
    id_exemplaire INT NOT NULL,
    id_bibliothecaire INT NOT NULL,
    date_emprunt DATE NOT NULL DEFAULT (CURRENT_DATE),
    date_retour_prevu DATE NOT NULL,
    date_retour_effectif DATE DEFAULT NULL,
    statut ENUM('ACTIF','RETOURNE','EN_RETARD','PERDU') NOT NULL DEFAULT 'ACTIF',
    FOREIGN KEY (id_membre) REFERENCES membre(id_membre),
    FOREIGN KEY (id_exemplaire) REFERENCES exemplaire(id_exemplaire),
    FOREIGN KEY (id_bibliothecaire) REFERENCES bibliothecaire(id_bibliothecaire)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE AMENDE
-- ============================================================
CREATE TABLE amende (
    id_amende INT AUTO_INCREMENT PRIMARY KEY,
    id_pret INT NOT NULL,
    id_membre INT NOT NULL,
    montant DECIMAL(8,2) NOT NULL,
    motif VARCHAR(255),
    date_emission DATE NOT NULL DEFAULT (CURRENT_DATE),
    date_paiement DATE DEFAULT NULL,
    statut ENUM('EN_ATTENTE','CONFIRMEE','ANNULEE','EXPIREE') NOT NULL DEFAULT 'EN_ATTENTE',
    FOREIGN KEY (id_pret) REFERENCES pret(id_pret),
    FOREIGN KEY (id_membre) REFERENCES membre(id_membre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE RESERVATION
-- ============================================================
CREATE TABLE reservation (
    id_reservation INT AUTO_INCREMENT PRIMARY KEY,
    id_membre INT NOT NULL,
    isbn VARCHAR(20) NOT NULL,
    date_demande DATE NOT NULL DEFAULT (CURRENT_DATE),
    date_expiration DATE,
    statut ENUM('EN_ATTENTE','CONFIRMEE','ANNULEE','EXPIREE') NOT NULL DEFAULT 'EN_ATTENTE',
    FOREIGN KEY (id_membre) REFERENCES membre(id_membre),
    FOREIGN KEY (isbn) REFERENCES livre(isbn)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DONN?ES DE D?MONSTRATION
-- ============================================================

INSERT INTO categorie (libelle, description, duree_max_pret) VALUES
('Roman',        'Litt?rature romanesque fran?aise et ?trang?re', 21),
('Science',      'Sciences exactes, physique, chimie, biologie', 14),
('Histoire',     'Histoire mondiale, biographies, m?moires', 21),
('Informatique', 'D?veloppement, r?seaux, IA, cybers?curit?', 14),
('Philosophie',  'Philosophie, ?thique, ?pist?mologie', 21),
('Art',          'Beaux-arts, musique, cin?ma, architecture', 14);

INSERT INTO auteur (nom, prenom, nationalite) VALUES
('Hugo',   'Victor',     'Fran?aise'),
('Camus',  'Albert',     'Fran?aise'),
('Knuth',  'Donald',     'Am?ricaine'),
('Harari', 'Yuval Noah', 'Isra?lienne'),
('Orwell', 'George',     'Britannique');

INSERT INTO livre (isbn, titre, editeur, annee_publication, id_categorie, resume) VALUES
('978-2-07-040850-4', 'Les Mis?rables',                 'Gallimard',       1862, 1, 'L'?pop?e de Jean Valjean dans la France du XIXe si?cle.'),
('978-2-07-036024-5', 'L'?tranger',                    'Gallimard',       1942, 1, 'Meursault, un homme indiff?rent au monde qui l'entoure.'),
('978-0-201-89683-1', 'The Art of Computer Programming', 'Addison-Wesley',  1968, 4, 'La r?f?rence absolue en algorithmique.'),
('978-2-226-25990-1', 'Sapiens',                        'Albin Michel',    2015, 3, 'Une br?ve histoire de l'humanit?.'),
('978-2-07-036822-7', '1984',                           'Gallimard',       1949, 1, 'Dystopie totalitaire dans un futur sombre.');

INSERT INTO livre_auteur VALUES
('978-2-07-040850-4', 1),
('978-2-07-036024-5', 2),
('978-0-201-89683-1', 3),
('978-2-226-25990-1', 4),
('978-2-07-036822-7', 5);

INSERT INTO exemplaire (isbn, code_barres, etat, localisation) VALUES
('978-2-07-040850-4', 'EX-001', 'DISPONIBLE', 'Rayon A-01'),
('978-2-07-040850-4', 'EX-002', 'EMPRUNTE',   'Rayon A-01'),
('978-2-07-036024-5', 'EX-003', 'DISPONIBLE', 'Rayon A-02'),
('978-0-201-89683-1', 'EX-004', 'DISPONIBLE', 'Rayon C-01'),
('978-2-226-25990-1', 'EX-005', 'RESERVE',    'Rayon B-03'),
('978-2-07-036822-7', 'EX-006', 'DISPONIBLE', 'Rayon A-03'),
('978-2-07-036822-7', 'EX-007', 'ABIME',      'Rayon A-03');

INSERT INTO bibliothecaire (matricule, nom, prenom, email, mot_de_passe, role) VALUES
('BIB-001', 'Dupont',  'Marie',  'marie.dupont@biblio.fr',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMINISTRATEUR'),
('BIB-002', 'Martin',  'Pierre', 'pierre.martin@biblio.fr', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'AGENT'),
('BIB-003', 'Bernard', 'Sophie', 'sophie.bernard@biblio.fr','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'RESPONSABLE');

INSERT INTO membre (nom, prenom, email, mot_de_passe, telephone, date_inscription, date_expiration, statut) VALUES
('Diallo',  'Aminata', 'aminata.diallo@mail.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0601010101', '2024-01-15', '2025-01-15', 'ACTIF'),
('Kone',    'Ibrahim', 'ibrahim.kone@mail.com',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0602020202', '2024-03-01', '2025-03-01', 'ACTIF'),
('Lemaire', 'Claire',  'claire.lemaire@mail.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0603030303', '2023-06-10', '2024-06-10', 'EXPIRE');

INSERT INTO pret (id_membre, id_exemplaire, id_bibliothecaire, date_emprunt, date_retour_prevu, statut) VALUES
(1, 2, 2, '2025-04-20', '2025-05-11', 'EN_RETARD'),
(2, 5, 2, '2025-04-28', '2025-05-19', 'ACTIF');

INSERT INTO amende (id_pret, id_membre, montant, motif, statut) VALUES
(1, 1, 2.50, 'Retard de 5 jours (0.50?/jour)', 'EN_ATTENTE');

INSERT INTO reservation (id_membre, isbn, date_demande, date_expiration, statut) VALUES
(2, '978-2-07-040850-4', '2025-05-01', '2025-05-15', 'EN_ATTENTE');
