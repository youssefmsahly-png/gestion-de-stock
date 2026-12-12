CREATE DATABASE IF NOT EXISTS gestion_stock_db2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_stock_db2;

-- 1. Table des Categories
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL UNIQUE
);

-- 2. Table des Produits
CREATE TABLE IF NOT EXISTS produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL,
    prix DECIMAL(10,2) NOT NULL,
    quantite INT NOT NULL DEFAULT 0,
    seuil_alerte INT NOT NULL DEFAULT 5,
    categorie_id INT,
    date_ajout DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- 3. Table des Utilisateurs
CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('ADMIN', 'GESTIONNAIRE') DEFAULT 'GESTIONNAIRE'
);

-- Jeu de donnees de test initial
INSERT IGNORE INTO categories (libelle) VALUES ('Informatique'), ('Peripheriques'), ('Bureautique');

-- Comptes de test (Mot de passe : password)
INSERT IGNORE INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES
('Alami', 'Sara', 'admin@estock.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMIN'),
('Bennani', 'Youssef', 'stock@estock.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'GESTIONNAIRE');
