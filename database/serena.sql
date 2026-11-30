
CREATE DATABASE IF NOT EXISTS serena
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE serena;

-- 1. Catégories
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL
);

-- 2. Produits
CREATE TABLE produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    description TEXT,
    prix DECIMAL(10,2) NOT NULL,
    disponibilite BOOLEAN DEFAULT TRUE,
    categorie_id INT NOT NULL,
    FOREIGN KEY (categorie_id) REFERENCES categories(id)
);

-- 3. Administrateurs
CREATE TABLE administrateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom_utilisateur VARCHAR(100) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL
);

-- 4. Menus
CREATE TABLE menus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    description TEXT,
    prix DECIMAL(10,2) NOT NULL
);

-- 5. Composition des menus
CREATE TABLE menu_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    menu_id INT NOT NULL,
    categorie_id INT NOT NULL,
    quantite INT NOT NULL,
    FOREIGN KEY (menu_id) REFERENCES menus(id),
    FOREIGN KEY (categorie_id) REFERENCES categories(id)
);

-- Produits précis autorisés dans chaque menu
CREATE TABLE menu_produits (
    menu_id INT NOT NULL,
    produit_id INT NOT NULL,
    PRIMARY KEY (menu_id, produit_id),
    FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE
);
