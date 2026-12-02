<?php
require_once __DIR__ . '/../src/auth.php';
verifierAuthentification();
require_once __DIR__ . '/../src/config/database.php';

function supprimerElement(PDO $pdo, int $id, bool $menu = false): bool
{
    if ($menu) {
        $pdo->beginTransaction();
    }

    try {
        if ($menu) {
            $requete = $pdo->prepare('DELETE FROM menu_categories WHERE menu_id = ?');
            $requete->execute([$id]);
        }

        $table = $menu ? 'menus' : 'produits';
        $requete = $pdo->prepare("DELETE FROM $table WHERE id = ?");
        $requete->execute([$id]);
        $supprime = $requete->rowCount() > 0;

        if ($menu) {
            $pdo->commit();
        }

        return $supprime;
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

$e = static fn($valeur): string => htmlspecialchars(
    is_scalar($valeur) ? (string) $valeur : '',
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);

$ordre = ($_GET['ordre'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
$message = '';
$erreur = '';
$actionPostee = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
$idMenuPourEdition = $actionPostee === 'modifier_menu'
    ? ($_POST['menu_id'] ?? null)
    : ($_GET['modifier_menu'] ?? null);
$idMenuDemande = filter_var(
    $idMenuPourEdition,
    FILTER_VALIDATE_INT
);
$menuEnEdition = null;
$produitsMenuSelectionnes = [];
$quantitesMenu = [];

$requete = $pdo->query('SELECT id, nom FROM categories ORDER BY nom ASC');
$categories = $requete->fetchAll(PDO::FETCH_ASSOC);
$categorieIds = array_column($categories, 'id');
$requete = $pdo->query(
    'SELECT id, nom, categorie_id
     FROM produits
     ORDER BY categorie_id, nom'
);
$produitsPourMenu = $requete->fetchAll(PDO::FETCH_ASSOC);

if ($idMenuDemande !== false && $idMenuDemande !== null && $idMenuDemande > 0) {
    $requete = $pdo->prepare('SELECT id, nom, prix FROM menus WHERE id = ?');
    $requete->execute([$idMenuDemande]);
    $menuEnEdition = $requete->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($menuEnEdition !== null) {
        $requete = $pdo->prepare('SELECT produit_id FROM menu_produits WHERE menu_id = ?');
        $requete->execute([$idMenuDemande]);
        $produitsMenuSelectionnes = array_map('strval', $requete->fetchAll(PDO::FETCH_COLUMN));

        $requete = $pdo->prepare(
            'SELECT categorie_id, quantite FROM menu_categories WHERE menu_id = ?'
        );
        $requete->execute([$idMenuDemande]);
        foreach ($requete->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $quantitesMenu[(int) $ligne['categorie_id']] = (string) $ligne['quantite'];
        }
    } elseif (isset($_GET['modifier_menu']) || $actionPostee === 'modifier_menu') {
        $erreur = 'Le menu à modifier est introuvable.';
    }
}

if (in_array($actionPostee, ['ajouter_menu', 'modifier_menu'], true)) {
    $produitsSoumis = $_POST['produits_menu'] ?? [];
    if (is_array($produitsSoumis)) {
        $produitsMenuSelectionnes = array_values(array_filter($produitsSoumis, 'is_scalar'));
    }
    $quantitesSoumises = $_POST['quantites'] ?? [];
    if (is_array($quantitesSoumises)) {
        $quantitesMenu = $quantitesSoumises;
    }
}
$produitsMenuSelectionnesTexte = array_map('strval', $produitsMenuSelectionnes);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $actionPostee;

    if ($action === 'ajouter_produit') {
        $nomSaisi = $_POST['nom'] ?? '';
        $nom = is_string($nomSaisi) ? trim($nomSaisi) : '';
        $categorieId = filter_var($_POST['categorie_id'] ?? null, FILTER_VALIDATE_INT);
        $prix = $_POST['prix'] ?? '';

        if (
            $nom === '' || strlen($nom) > 150 || $categorieId === false || $categorieId < 1
            || !in_array($categorieId, $categorieIds) || !is_numeric($prix) || (float) $prix <= 0
        ) {
            $erreur = 'Veuillez saisir un nom, une catégorie et un prix valide supérieur à zéro.';
        } else {
            try {
                $requete = $pdo->prepare(
                    'INSERT INTO produits (nom, prix, categorie_id) VALUES (?, ?, ?)'
                );
                $requete->execute([$nom, $prix, $categorieId]);
                header('Location: produits.php?ordre=' . urlencode($ordre) . '&action=produit_ajoute');
                exit;
            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $erreur = 'Le produit n’a pas pu être ajouté.';
            }
        }
    } elseif (in_array($action, ['ajouter_menu', 'modifier_menu'], true)) {
        $nomSaisi = $_POST['nom_menu'] ?? '';
        $nom = is_string($nomSaisi) ? trim($nomSaisi) : '';
        $prix = $_POST['prix_menu'] ?? '';
        $produitsSelectionnes = $_POST['produits_menu'] ?? [];
        $quantites = $_POST['quantites'] ?? [];
        $menuId = $action === 'modifier_menu'
            ? filter_var($_POST['menu_id'] ?? null, FILTER_VALIDATE_INT)
            : null;

        if (!is_array($produitsSelectionnes) || !is_array($quantites)) {
            $produitsSelectionnes = [];
            $quantites = [];
        }
        $produitsSelectionnes = array_values(array_unique(array_filter($produitsSelectionnes, 'is_scalar')));

        $produitsParCategorie = [];
        foreach ($produitsPourMenu as $produit) {
            $produitsParCategorie[(int) $produit['id']] = (int) $produit['categorie_id'];
        }

        $composition = [];
        foreach ($produitsSelectionnes as $produitSelectionne) {
            $produitId = filter_var($produitSelectionne, FILTER_VALIDATE_INT);
            if ($produitId === false || !isset($produitsParCategorie[$produitId])) {
                $erreur = 'Un produit sélectionné est invalide.';
                break;
            }

            $categorieId = $produitsParCategorie[$produitId];
            $composition[$categorieId]['produits'][] = $produitId;
        }

        foreach ($composition as $categorieId => &$groupe) {
            $quantite = filter_var($quantites[$categorieId] ?? null, FILTER_VALIDATE_INT);
            if ($quantite === false || $quantite < 1) {
                $erreur = 'Indique une quantité entière supérieure à zéro pour chaque catégorie contenant des produits sélectionnés.';
                break;
            }

            $groupe['quantite'] = $quantite;
        }
        unset($groupe);

        if ($erreur === '' && ($nom === '' || strlen($nom) > 150 || !is_numeric($prix) || (float) $prix <= 0)) {
            $erreur = 'Veuillez saisir un nom et un prix valide supérieur à zéro pour le menu.';
        }
        if ($erreur === '' && count($composition) === 0) {
            $erreur = 'Sélectionne au moins un produit pour composer le menu.';
        }
        if ($erreur === '' && $action === 'modifier_menu'
            && ($menuId === false || $menuId < 1 || $menuEnEdition === null)) {
            $erreur = 'Le menu à modifier est introuvable.';
        }

        if ($erreur === '') {
            try {
                $pdo->beginTransaction();

                if ($action === 'modifier_menu') {
                    $requete = $pdo->prepare('UPDATE menus SET nom = ?, prix = ? WHERE id = ?');
                    $requete->execute([$nom, $prix, $menuId]);
                    $requete = $pdo->prepare('DELETE FROM menu_categories WHERE menu_id = ?');
                    $requete->execute([$menuId]);
                    $requete = $pdo->prepare('DELETE FROM menu_produits WHERE menu_id = ?');
                    $requete->execute([$menuId]);
                } else {
                    $requete = $pdo->prepare('INSERT INTO menus (nom, prix) VALUES (?, ?)');
                    $requete->execute([$nom, $prix]);
                    $menuId = (int) $pdo->lastInsertId();
                }

                $requete = $pdo->prepare(
                    'INSERT INTO menu_categories (menu_id, categorie_id, quantite) VALUES (?, ?, ?)'
                );
                foreach ($composition as $categorieId => $groupe) {
                    $requete->execute([$menuId, $categorieId, $groupe['quantite']]);
                }

                $requete = $pdo->prepare(
                    'INSERT INTO menu_produits (menu_id, produit_id) VALUES (?, ?)'
                );
                foreach ($composition as $groupe) {
                    foreach ($groupe['produits'] as $produitId) {
                        $requete->execute([$menuId, $produitId]);
                    }
                }

                $pdo->commit();
                $actionSucces = $action === 'modifier_menu' ? 'menu_modifie' : 'menu_ajoute';
                header('Location: produits.php?ordre=' . urlencode($ordre) . '&action=' . $actionSucces . '#menus');
                exit;
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log($exception->getMessage());
                $erreur = 'Le menu n’a pas pu être ajouté.';
            }
        }
    } else {
        $estMenu = $action === 'supprimer_menu';
        $estSuppression = $estMenu || $action === 'supprimer_produit';

        if (!$estSuppression) {
            $erreur = 'Action non reconnue.';
        } else {
            $id = filter_var($_POST[$estMenu ? 'menu_id' : 'produit_id'] ?? null, FILTER_VALIDATE_INT);
            $nomElement = $estMenu ? 'menu' : 'produit';

            if ($id === false || $id < 1) {
                $erreur = "Le $nomElement à supprimer est invalide.";
            } else {
                try {
                    if (!supprimerElement($pdo, $id, $estMenu)) {
                        $erreur = "Ce $nomElement n’existe plus.";
                    } else {
                        $actionSucces = $estMenu ? 'menu_supprime' : 'produit_supprime';
                        $ancre = $estMenu ? '#menus' : '';
                        header('Location: produits.php?ordre=' . urlencode($ordre) . '&action=' . $actionSucces . $ancre);
                        exit;
                    }
                } catch (PDOException $exception) {
                    error_log($exception->getMessage());
                    $erreur = "Le $nomElement n’a pas pu être supprimé.";
                }
            }
        }
    }
}

$messages = [
    'produit_ajoute' => 'Produit ajouté avec succès.',
    'produit_supprime' => 'Produit supprimé avec succès.',
    'menu_ajoute' => 'Menu ajouté avec succès.',
    'menu_modifie' => 'Menu modifié avec succès.',
    'menu_supprime' => 'Menu supprimé avec succès.',
];
$message = $messages[$_GET['action'] ?? ''] ?? '';

$requete = $pdo->query(
    "SELECT produits.id, produits.nom, produits.prix, categories.nom AS categorie
     FROM produits
     INNER JOIN categories ON produits.categorie_id = categories.id
     ORDER BY produits.prix $ordre, produits.id DESC"
);
$produits = $requete->fetchAll(PDO::FETCH_ASSOC);

$requete = $pdo->query(
    "SELECT menus.id, menus.nom, menus.prix,
            GROUP_CONCAT(
                DISTINCT CONCAT(categories.nom, ' : ', produits.nom, ' — quantité ', menu_categories.quantite)
                ORDER BY categories.nom, produits.nom SEPARATOR ', '
            ) AS composition
     FROM menus
     LEFT JOIN menu_produits ON menu_produits.menu_id = menus.id
     LEFT JOIN produits ON produits.id = menu_produits.produit_id
     LEFT JOIN categories ON categories.id = produits.categorie_id
     LEFT JOIN menu_categories
        ON menu_categories.menu_id = menus.id
        AND menu_categories.categorie_id = categories.id
     GROUP BY menus.id, menus.nom, menus.prix
     ORDER BY menus.prix $ordre, menus.id DESC"
);
$menus = $requete->fetchAll(PDO::FETCH_ASSOC);

$nomProduit = is_scalar($_POST['nom'] ?? null) ? (string) $_POST['nom'] : '';
$categorieProduitSelectionnee = is_scalar($_POST['categorie_id'] ?? null)
    ? (string) $_POST['categorie_id']
    : '';
$prixProduit = is_scalar($_POST['prix'] ?? null) ? (string) $_POST['prix'] : '';
$nomMenu = is_scalar($_POST['nom_menu'] ?? null)
    ? (string) $_POST['nom_menu']
    : (string) ($menuEnEdition['nom'] ?? '');
$prixMenu = is_scalar($_POST['prix_menu'] ?? null)
    ? (string) $_POST['prix_menu']
    : (string) ($menuEnEdition['prix'] ?? '');
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Serena - Produits et menus</title>
    <link rel="stylesheet" href="style.css?v=13">
</head>

<body>
    <header>
        <h1>Serena</h1>
        <p>Gestion des produits et des menus</p>
    </header>

    <main>
        <h2>Produits et menus</h2>

        <?php if ($message !== ''): ?>
            <p class="form-message success-message"><?= $e($message) ?></p>
        <?php endif; ?>
        <?php if ($erreur !== ''): ?>
            <p class="form-message error-message"><?= $e($erreur) ?></p>
        <?php endif; ?>

        <section class="product-form-section">
            <h3>Ajouter un produit</h3>
            <?php if (count($categories) > 0): ?>
                <form method="post" class="product-form">
                    <input type="hidden" name="action" value="ajouter_produit">
                    <label for="nom">Nom du produit</label>
                    <input id="nom" type="text" name="nom" maxlength="150" required
                        value="<?= $e($nomProduit) ?>">

                    <label for="categorie_id">Catégorie</label>
                    <select id="categorie_id" name="categorie_id" required>
                        <option value="">Choisir une catégorie</option>
                        <?php foreach ($categories as $categorie): ?>
                            <option value="<?= (int) $categorie['id'] ?>"
                                <?= $categorieProduitSelectionnee === (string) $categorie['id'] ? 'selected' : '' ?>>
                                <?= $e($categorie['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label for="prix">Prix (€)</label>
                    <input id="prix" type="number" name="prix" min="0.01" step="0.01" required
                        value="<?= $e($prixProduit) ?>">
                    <button type="submit">Ajouter le produit</button>
                </form>
            <?php else: ?>
                <p>Aucune catégorie n’est disponible. Ajoutez une catégorie avant de créer un produit.</p>
            <?php endif; ?>
        </section>

        <section class="management-section">
            <h3>Liste des produits</h3>
            <table class="products-table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Catégorie</th>
                        <th>
                            <span class="price-sort">
                                Prix
                                <form method="get" class="sort-arrows">
                                    <button type="submit" name="ordre" value="asc"
                                        aria-label="Trier par prix croissant" title="Prix croissant"
                                        class="<?= $ordre === 'asc' ? 'active' : '' ?>">↑</button>
                                    <button type="submit" name="ordre" value="desc"
                                        aria-label="Trier par prix décroissant" title="Prix décroissant"
                                        class="<?= $ordre === 'desc' ? 'active' : '' ?>">↓</button>
                                </form>
                            </span>
                        </th>
                        <th class="actions-heading">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produits as $produit): ?>
                        <tr>
                            <td><?= $e($produit['nom']) ?></td>
                            <td><?= $e($produit['categorie']) ?></td>
                            <td><?= number_format($produit['prix'], 2, ',', ' ') ?> €</td>
                            <td class="actions-cell">
                                <form method="post" onsubmit="return confirm('Supprimer ce produit ?');">
                                    <input type="hidden" name="action" value="supprimer_produit">
                                    <input type="hidden" name="produit_id" value="<?= (int) $produit['id'] ?>">
                                    <button type="submit" class="delete-button">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (count($produits) === 0): ?>
                        <tr>
                            <td colspan="4">Aucun produit enregistré.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <section class="product-form-section menu-form-section" id="menus">
            <h3><?= $menuEnEdition !== null ? 'Modifier le menu' : 'Créer un menu' ?></h3>
            <p class="section-description">Choisis les produits autorisés, regroupés par catégorie, et la quantité que le client peut choisir dans chaque catégorie.</p>
            <?php if (count($categories) > 0): ?>
                <form method="post" class="product-form">
                    <input type="hidden" name="action"
                        value="<?= $menuEnEdition !== null ? 'modifier_menu' : 'ajouter_menu' ?>">
                    <?php if ($menuEnEdition !== null): ?>
                        <input type="hidden" name="menu_id" value="<?= (int) $menuEnEdition['id'] ?>">
                    <?php endif; ?>
                    <label for="nom_menu">Nom du menu</label>
                    <input id="nom_menu" type="text" name="nom_menu" maxlength="150" required
                        value="<?= $e($nomMenu) ?>">

                    <label for="prix_menu">Prix (€)</label>
                    <input id="prix_menu" type="number" name="prix_menu" min="0.01" step="0.01" required
                        value="<?= $e($prixMenu) ?>">

                    <fieldset class="category-choices">
                        <legend>Produits autorisés et quantités par catégorie</legend>
                        <?php foreach ($categories as $categorie): ?>
                            <?php $categorieId = (int) $categorie['id']; ?>
                            <?php
                            $produitsCategorie = array_filter(
                                $produitsPourMenu,
                                static fn($produit): bool => (int) $produit['categorie_id'] === $categorieId
                            );
                            ?>
                            <?php if ($produitsCategorie !== []): ?>
                                <div class="menu-category">
                                    <div class="menu-category-heading">
                                        <strong><?= $e($categorie['nom']) ?></strong>
                                        <label>
                                            Quantité à choisir
                                            <?php $quantiteSaisie = $quantitesMenu[$categorieId] ?? 1; ?>
                                            <input type="number" name="quantites[<?= $categorieId ?>]" min="1" step="1"
                                                value="<?= $e($quantiteSaisie) ?>"
                                                aria-label="Quantité à choisir dans la catégorie <?= $e($categorie['nom']) ?>">
                                        </label>
                                    </div>
                                    <div class="menu-products">
                                        <?php foreach ($produitsCategorie as $produit): ?>
                                            <label class="menu-product-choice">
                                                <input type="checkbox" name="produits_menu[]" value="<?= (int) $produit['id'] ?>"
                                                    <?= in_array((string) $produit['id'], $produitsMenuSelectionnesTexte, true) ? 'checked' : '' ?>>
                                                <span><?= $e($produit['nom']) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </fieldset>

                    <button type="submit">
                        <?= $menuEnEdition !== null ? 'Enregistrer les modifications' : 'Créer le menu' ?>
                    </button>
                    <?php if ($menuEnEdition !== null): ?>
                        <a class="cancel-edit" href="produits.php#menus">Annuler</a>
                    <?php endif; ?>
                </form>
            <?php else: ?>
                <p>Aucune catégorie n’est disponible. Ajoutez une catégorie avant de créer un menu.</p>
            <?php endif; ?>
        </section>

        <section class="management-section">
            <h3>Liste des menus</h3>
            <table class="products-table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Composition</th>
                        <th>
                            <span class="price-sort">
                                Prix
                                <form method="get" class="sort-arrows">
                                    <button type="submit" name="ordre" value="asc"
                                        aria-label="Trier par prix croissant" title="Prix croissant"
                                        class="<?= $ordre === 'asc' ? 'active' : '' ?>">↑</button>
                                    <button type="submit" name="ordre" value="desc"
                                        aria-label="Trier par prix décroissant" title="Prix décroissant"
                                        class="<?= $ordre === 'desc' ? 'active' : '' ?>">↓</button>
                                </form>
                            </span>
                        </th>
                        <th class="actions-heading">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($menus as $menu): ?>
                        <tr>
                            <td><?= $e($menu['nom']) ?></td>
                            <td><?= $e($menu['composition'] ?? 'Aucune composition enregistrée') ?></td>
                            <td><?= number_format($menu['prix'], 2, ',', ' ') ?> €</td>
                            <td class="actions-cell">
                                <div class="menu-actions">
                                    <a class="edit-button"
                                        href="produits.php?ordre=<?= urlencode($ordre) ?>&amp;modifier_menu=<?= (int) $menu['id'] ?>#menus">
                                        Modifier
                                    </a>
                                    <form method="post" onsubmit="return confirm('Supprimer ce menu ?');">
                                        <input type="hidden" name="action" value="supprimer_menu">
                                        <input type="hidden" name="menu_id" value="<?= (int) $menu['id'] ?>">
                                        <button type="submit" class="delete-button">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (count($menus) === 0): ?>
                        <tr>
                            <td colspan="4">Aucun menu enregistré.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <p class="page-links">
            <a href="statistiques.php">Voir les statistiques</a>
            <a href="index.php">Retour à l’accueil</a>
        </p>
    </main>
</body>

</html>