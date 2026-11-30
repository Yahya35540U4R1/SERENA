USE serena;

CREATE TABLE IF NOT EXISTS menu_produits (
    menu_id INT NOT NULL,
    produit_id INT NOT NULL,
    PRIMARY KEY (menu_id, produit_id),
    FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE
);

-- Conserve le comportement des anciens menus en autorisant leurs produits
-- correspondant aux catégories déjà sélectionnées. Ne complète pas les menus
-- qui ont déjà une composition précise, même si ce fichier est relancé.
INSERT IGNORE INTO menu_produits (menu_id, produit_id)
SELECT menu_categories.menu_id, produits.id
FROM menu_categories
INNER JOIN produits ON produits.categorie_id = menu_categories.categorie_id
LEFT JOIN menu_produits AS compositions_existantes
    ON compositions_existantes.menu_id = menu_categories.menu_id
WHERE compositions_existantes.menu_id IS NULL;
