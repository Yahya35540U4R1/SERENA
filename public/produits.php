
<?php
require_once __DIR__ . '/../src/config/database.php';

$ordre = ($_GET['ordre'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
$message = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'ajouter') {
        $nom = trim($_POST['nom'] ?? '');
        $categorieId = filter_var($_POST['categorie_id'] ?? null, FILTER_VALIDATE_INT);
        $prix = $_POST['prix'] ?? '';

        if ($nom === '' || strlen($nom) > 150 || $categorieId === false || $categorieId < 1
            || !is_numeric($prix) || (float) $prix <= 0) {
            $erreur = 'Veuillez saisir un nom, une catégorie et un prix valide supérieur à zéro.';
        } else {
            try {
                $requete = $pdo->prepare(
                    'INSERT INTO produits (nom, prix, categorie_id) VALUES (?, ?, ?)'
                );
                $requete->execute([$nom, $prix, $categorieId]);
                header('Location: produits.php?ordre=' . urlencode($ordre) . '&action=ajoute');
                exit;
            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $erreur = 'Le produit n’a pas pu être ajouté. Vérifiez la catégorie sélectionnée.';
            }
        }
    } elseif ($action === 'supprimer') {
        $produitId = filter_var($_POST['produit_id'] ?? null, FILTER_VALIDATE_INT);

        if ($produitId === false || $produitId < 1) {
            $erreur = 'Le produit à supprimer est invalide.';
        } else {
            try {
                $requete = $pdo->prepare('DELETE FROM produits WHERE id = ?');
                $requete->execute([$produitId]);

                if ($requete->rowCount() === 0) {
                    $erreur = 'Ce produit n’existe plus.';
                } else {
                    header('Location: produits.php?ordre=' . urlencode($ordre) . '&action=supprime');
                    exit;
                }
            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $erreur = 'Le produit n’a pas pu être supprimé.';
            }
        }
    } else {
        $erreur = 'Action non reconnue.';
    }
}

if (($_GET['action'] ?? '') === 'ajoute') {
    $message = 'Produit ajouté avec succès.';
} elseif (($_GET['action'] ?? '') === 'supprime') {
    $message = 'Produit supprimé avec succès.';
}

$requete = $pdo->query('SELECT id, nom FROM categories ORDER BY nom ASC');
$categories = $requete->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les produits depuis la base de données
$requete = $pdo->query(
    "SELECT produits.id, produits.nom, produits.prix, categories.nom AS categorie
     FROM produits
     INNER JOIN categories ON produits.categorie_id = categories.id
     ORDER BY produits.prix $ordre, produits.id DESC"
);

$produits = $requete->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Serena - Produits</title>
    <link rel="stylesheet" href="style.css?v=8">
</head>
<body>

<header>
    <h1>Serena</h1>
    <p>Gestion des produits</p>
</header>

<main>
    <h2>Liste des produits</h2>

    <?php if ($message !== ''): ?>
        <p class="form-message success-message"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>
    <?php if ($erreur !== ''): ?>
        <p class="form-message error-message"><?= htmlspecialchars($erreur) ?></p>
    <?php endif; ?>

    <section class="product-form-section">
        <h3>Ajouter un produit</h3>
        <?php if (count($categories) > 0): ?>
            <form method="post" class="product-form">
                <input type="hidden" name="action" value="ajouter">
                <label for="nom">Nom du produit</label>
                <input id="nom" type="text" name="nom" maxlength="150" required
                    value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">

                <label for="categorie_id">Catégorie</label>
                <select id="categorie_id" name="categorie_id" required>
                    <option value="">Choisir une catégorie</option>
                    <?php foreach ($categories as $categorie): ?>
                        <option value="<?= (int) $categorie['id'] ?>"
                            <?= (string) ($_POST['categorie_id'] ?? '') === (string) $categorie['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($categorie['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="prix">Prix (€)</label>
                <input id="prix" type="number" name="prix" min="0.01" step="0.01" required
                    value="<?= htmlspecialchars($_POST['prix'] ?? '') ?>">

                <button type="submit">Ajouter le produit</button>
            </form>
        <?php else: ?>
            <p>Aucune catégorie n’est disponible. Ajoutez une catégorie avant de créer un produit.</p>
        <?php endif; ?>
    </section>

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
                                aria-label="Trier du prix le plus bas au plus haut" title="Prix croissant"
                                class="<?= $ordre === 'asc' ? 'active' : '' ?>">↑</button>
                            <button type="submit" name="ordre" value="desc"
                                aria-label="Trier du prix le plus haut au plus bas" title="Prix décroissant"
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
                    <td><?= htmlspecialchars($produit["nom"]) ?></td>
                    <td><?= htmlspecialchars($produit["categorie"]) ?></td>
                    <td><?= number_format($produit["prix"], 2, ",", " ") ?> €</td>
                    <td class="actions-cell">
                        <form method="post" onsubmit="return confirm('Supprimer ce produit ?');">
                            <input type="hidden" name="action" value="supprimer">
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
    <p class="page-links"><a href="index.php">Retour à l'accueil</a></p>
</main>

</body>
</html>
