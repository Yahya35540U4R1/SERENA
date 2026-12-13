-- Base de données du restaurant Serena
-- (administration + tablettes des serveurs + cuisine)

CREATE DATABASE serena;
USE serena;
SET NAMES utf8mb4;


-- La carte, remplie par la direction dans l'administration

CREATE TABLE administrateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom_utilisateur VARCHAR(100) NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    role VARCHAR(30) DEFAULT 'admin'
);

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL
);

CREATE TABLE produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    prix DECIMAL(10,2) NOT NULL,
    categorie_id INT NOT NULL,
    FOREIGN KEY (categorie_id) REFERENCES categories(id)
);

CREATE TABLE menus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    prix DECIMAL(10,2) NOT NULL
);

-- combien de produits on peut prendre dans chaque catégorie d'un menu
CREATE TABLE menu_categories (
    menu_id INT,
    categorie_id INT,
    quantite INT DEFAULT 1,
    PRIMARY KEY (menu_id, categorie_id),
    FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE CASCADE,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- les produits qu'on a le droit de choisir dans chaque menu
CREATE TABLE menu_produits (
    menu_id INT,
    produit_id INT,
    PRIMARY KEY (menu_id, produit_id),
    FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE
);


-- Le service : les commandes des tables

-- une commande par table ; quand elle paye, payee passe à 1 et on garde le total
CREATE TABLE commandes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_table INT NOT NULL,
    payee BOOLEAN DEFAULT FALSE,
    total DECIMAL(10,2),
    date_commande DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- chaque plat commandé
-- statut : 'en_cuisine' puis 'pret' quand le cuisinier a fini
CREATE TABLE lignes_commande (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commande_id INT NOT NULL,
    nom VARCHAR(255) NOT NULL,
    prix DECIMAL(10,2) NOT NULL,
    quantite INT DEFAULT 1,
    statut VARCHAR(20) DEFAULT 'en_cuisine',
    FOREIGN KEY (commande_id) REFERENCES commandes(id)
);


-- Pour démarrer : les catégories de la carte et le compte de la direction
-- (mot de passe : Serena 2026)

INSERT INTO categories (nom) VALUES ('Pizzas'), ('Pâtes'), ('Plats'), ('Desserts'), ('Boissons');

INSERT INTO administrateurs (nom_utilisateur, mot_de_passe)
VALUES ('admin', '$2y$12$hr2ycocE1A68otGbKGsX5Opl7Cg7KulWB3CoqEOKq3ReeCFmYBtxW');
