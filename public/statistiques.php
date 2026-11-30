<?php
$meilleuresCommandes = [
    ['numero' => 'menu tasty crousty', 'montant' => 186.50],
    ['numero' => 'menu serena', 'montant' => 154.00],
    ['numero' => 'kebab special serena', 'montant' => 132.75],
    ['numero' => 'menu enfant', 'montant' => 118.00],
    ['numero' => 'menu classique', 'montant' => 96.50],
    ['numero' => 'menu special + dessert', 'montant' => 84.00],
    ['numero' => 'menu BigSerena', 'montant' => 72.50],
    ['numero' => 'pizza spicy serena', 'montant' => 61.00],
    ['numero' => 'pizza 4 fromages', 'montant' => 48.50],
    ['numero' => 'burger serena', 'montant' => 35.00],
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Serena - Statistiques</title>
    <link rel="stylesheet" href="style.css?v=7">
</head>
<body>
    <header>
        <h1>Serena</h1>
        <p>Statistiques du restaurant</p>
    </header>
    <main>
        <h2>Statistiques</h2>

        <section class="sales-section">
            <h3>Meilleures commandes</h3>
            <p class="section-description">Classement des commandes par montant total.</p>
            <table class="products-table">
                <thead>
                    <tr>
                        <th>Rang</th>
                        <th>Commande</th>
                        <th>Montant total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($meilleuresCommandes as $index => $commande): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= htmlspecialchars($commande['numero']) ?></td>
                            <td><?= number_format($commande['montant'], 2, ',', ' ') ?> €</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <p class="page-links"><a href="index.php">Retour à l’accueil</a></p>
    </main>
</body>
</html>
