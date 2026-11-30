<?php
require_once __DIR__ . '/../src/config/database.php';

$ordre = ($_GET['ordre'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
$message = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'ajouter') {
        $nom = trim($_POST['nom'] ?? '');
        $prix = $_POST['prix'] ?? '';

        if ($nom === '' || strlen($nom) > 150 || !is_numeric($prix) || (float) $prix <= 0) {
            $erreur = 'Veuillez saisir un nom et un prix valide supérieur à zéro.';
        } else {
            try {
                $requete = $pdo->prepare('INSERT INTO menus (nom, prix) VALUES (?, ?)');
                $requete->execute([$nom, $prix]);
                header('Location: menus.php?ordre=' . urlencode($ordre) . '&action=ajoute');
                exit;
            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $erreur = 'Le menu n’a pas pu être ajouté.';
            }
        }
    } elseif ($action === 'supprimer') {
        $menuId = filter_var($_POST['menu_id'] ?? null, FILTER_VALIDATE_INT);

        if ($menuId === false || $menuId < 1) {
            $erreur = 'Le menu à supprimer est invalide.';
        } else {
            try {
                $pdo->beginTransaction();

                $requete = $pdo->prepare('DELETE FROM menu_categories WHERE menu_id = ?');
                $requete->execute([$menuId]);

                $requete = $pdo->prepare('DELETE FROM menus WHERE id = ?');
                $requete->execute([$menuId]);
                $menuSupprime = $requete->rowCount() > 0;

                $pdo->commit();

                if (!$menuSupprime) {
                    $erreur = 'Ce menu n’existe plus.';
                } else {
                    header('Location: menus.php?ordre=' . urlencode($ordre) . '&action=supprime');
                    exit;
                }
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log($exception->getMessage());
                $erreur = 'Le menu n’a pas pu être supprimé.';
            }
        }
    } else {
        $erreur = 'Action non reconnue.';
    }
}

if (($_GET['action'] ?? '') === 'ajoute') {
    $message = 'Menu ajouté avec succès.';
} elseif (($_GET['action'] ?? '') === 'supprime') {
    $message = 'Menu supprimé avec succès.';
}

$requete = $pdo->query("SELECT id, nom, prix FROM menus ORDER BY prix $ordre, id DESC");
$menus = $requete->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Serena - Menus</title>
    <link rel="stylesheet" href="style.css?v=9">
</head>
<body>
    <header>
        <h1>Serena</h1>
        <p>Gestion des menus</p>
    </header>

    <main>
        <h2>Liste des menus</h2>

        <?php if ($message !== ''): ?>
            <p class="form-message success-message"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>
        <?php if ($erreur !== ''): ?>
            <p class="form-message error-message"><?= htmlspecialchars($erreur) ?></p>
        <?php endif; ?>

        <section class="product-form-section">
            <h3>Ajouter un menu</h3>
            <form method="post" class="product-form">
                <input type="hidden" name="action" value="ajouter">
                <label for="nom">Nom du menu</label>
                <input id="nom" type="text" name="nom" maxlength="150" required
                    value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">

                <label for="prix">Prix (€)</label>
                <input id="prix" type="number" name="prix" min="0.01" step="0.01" required
                    value="<?= htmlspecialchars($_POST['prix'] ?? '') ?>">

                <button type="submit">Ajouter le menu</button>
            </form>
        </section>

        <table class="products-table">
            <thead> ,,
                <tr>
                    <th>Nom</th>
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
                <?php foreach ($menus as $menu): ?>
                    <tr>
                        <td><?= htmlspecialchars($menu['nom']) ?></td>
                        <td><?= number_format($menu['prix'], 2, ',', ' ') ?> €</td>
                        <td class="actions-cell">
                            <form method="post" onsubmit="return confirm('Supprimer ce menu ?');">
                                <input type="hidden" name="action" value="supprimer">
                                <input type="hidden" name="menu_id" value="<?= (int) $menu['id'] ?>">
                                <button type="submit" class="delete-button">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (count($menus) === 0): ?>
                    <tr>
                        <td colspan="3">Aucun menu enregistré.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <p class="page-links"><a href="index.php">Retour à l'accueil</a></p>
    </main>
</body>
</html>
