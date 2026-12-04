<?php
require_once __DIR__ . '/../src/auth.php';
verifierAuthentification();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Serena - Administration</title>
    <link rel="stylesheet" href="style.css?v=13">
</head>

<body>

    <header>
        <h1>Serena</h1>
        <p>Administration du restaurant</p>
    </header>

    <main>
        <h2>Bienvenue sur votre espace d'administration</h2>

        <section class="dashboard">
            <div class="card">
                <h3>Produits</h3>
                <p>Gérer les produits du restaurant</p>
                <a href="produits.php">Accéder</a>
            </div>

            <div class="card">
                <h3>Statistiques</h3>
                <p>Consulter les statistiques</p>
                <a href="statistiques.php">Accéder</a>
            </div>
        </section>

        <p class="page-links">
            Connecté comme <?= htmlspecialchars($_SESSION['administrateur']['nom_utilisateur']) ?> —
            <a href="compte.php">Compte et déconnexion</a>
        </p>
    </main>

</body>
</html>
