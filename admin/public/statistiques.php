<?php

require_once __DIR__ . '/../src/auth.php';
verifierAuthentification();
verifierRole('admin');
require_once __DIR__ . '/../src/config/database.php';

// 1. Statistiques générales
$totalProduits = $pdo->query(
    "SELECT COUNT(*) FROM produits"
)->fetchColumn();

$totalMenus = $pdo->query(
    "SELECT COUNT(*) FROM menus"
)->fetchColumn();

$totalCategories = $pdo->query(
    "SELECT COUNT(*) FROM categories"
)->fetchColumn();

$prixMoyen = $pdo->query(
    "SELECT COALESCE(AVG(prix), 0) FROM produits"
)->fetchColumn();


// 2. Produits par catégorie
$requete = $pdo->query("
    SELECT categories.nom, COUNT(produits.id) AS total
    FROM categories
    LEFT JOIN produits
        ON produits.categorie_id = categories.id
    GROUP BY categories.id, categories.nom
    ORDER BY categories.nom
");

$produitsParCategorie = $requete->fetchAll(PDO::FETCH_ASSOC);


// 3. Prix des produits
$requete = $pdo->query("
    SELECT nom, prix
    FROM produits
    ORDER BY nom
");

$produits = $requete->fetchAll(PDO::FETCH_ASSOC);


// 4. Prix des menus
$requete = $pdo->query("
    SELECT nom, prix
    FROM menus
    ORDER BY nom
");

$menus = $requete->fetchAll(PDO::FETCH_ASSOC);


// Préparer les données pour Chart.js
$categories = array_column($produitsParCategorie, 'nom');
$nombres = array_map('intval', array_column($produitsParCategorie, 'total'));

$nomsProduits = array_column($produits, 'nom');
$prixProduits = array_map('floatval', array_column($produits, 'prix'));

$nomsMenus = array_column($menus, 'nom');
$prixMenus = array_map('floatval', array_column($menus, 'prix'));

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Serena - Statistiques</title>

    <link rel="stylesheet" href="style.css?v=13">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px #00000015;
        }

        .stat-card h3 {
            color: #174c45;
            margin-bottom: 15px;
        }

        .stat-card p {
            font-size: 28px;
            font-weight: bold;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .chart-container {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px #00000015;
            min-width: 0;
        }

        .chart-container h3 {
            color: #174c45;
            margin-bottom: 20px;
        }

        .chart-container canvas {
            max-height: 350px;
        }
    </style>

</head>

<body>

    <header>
        <h1>Serena</h1>
        <p>Statistiques du restaurant</p>
    </header>

    <main>

        <h2>Tableau de bord statistique</h2>

        <!-- Cartes statistiques -->
        <section class="stats-container">

            <div class="stat-card">
                <h3>Total produits</h3>
                <p><?= (int) $totalProduits ?></p>
            </div>

            <div class="stat-card">
                <h3>Total menus</h3>
                <p><?= (int) $totalMenus ?></p>
            </div>

            <div class="stat-card">
                <h3>Catégories</h3>
                <p><?= (int) $totalCategories ?></p>
            </div>

            <div class="stat-card">
                <h3>Prix moyen des produits</h3>
                <p><?= number_format((float) $prixMoyen, 2, ',', ' ') ?> €</p>
            </div>

        </section>


        <!-- Les quatre graphiques -->
        <section class="charts-grid">

            <div class="chart-container">
                <h3>Répartition des produits</h3>
                <canvas id="graphiqueCamembert"></canvas>
            </div>

            <div class="chart-container">
                <h3>Produits par catégorie</h3>
                <canvas id="graphiqueColonnes"></canvas>
            </div>

            <div class="chart-container">
                <h3>Prix des produits</h3>
                <canvas id="graphiqueCourbe"></canvas>
            </div>

            <div class="chart-container">
                <h3>Prix des menus</h3>
                <canvas id="graphiqueMenus"></canvas>
            </div>

        </section>

        <p class="page-links">
            <a href="index.php">Retour à l'accueil</a>
        </p>

    </main>


    <script>
        // Données récupérées depuis PHP
        const categories = <?= json_encode($categories, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

        const nombres = <?= json_encode($nombres) ?>;

        const nomsProduits = <?= json_encode($nomsProduits, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

        const prixProduits = <?= json_encode($prixProduits) ?>;

        const nomsMenus = <?= json_encode($nomsMenus, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

        const prixMenus = <?= json_encode($prixMenus) ?>;


        // 1. Graphique en camembert
        new Chart(document.getElementById('graphiqueCamembert'), {

            type: 'pie',

            data: {
                labels: categories,

                datasets: [{
                    data: nombres,
                    backgroundColor: [
                        '#119466',
                        '#F2B84B',
                        '#E76F51',
                        '#457B9D',
                        '#9B5DE5',
                        '#F15BB5'
                    ]
                }]
            },

            options: {
                responsive: true
            }

        });


        // 2. Graphique en colonnes
        new Chart(document.getElementById('graphiqueColonnes'), {

            type: 'bar',

            data: {
                labels: categories,

                datasets: [{
                    label: 'Nombre de produits',
                    data: nombres,
                    backgroundColor: '#119466'
                }]
            },

            options: {
                responsive: true,

                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }

        });


        // 3. Graphique en courbes : prix des produits
        new Chart(document.getElementById('graphiqueCourbe'), {

            type: 'line',

            data: {
                labels: nomsProduits,

                datasets: [{
                    label: 'Prix des produits (€)',
                    data: prixProduits,
                    borderColor: '#119466',
                    backgroundColor: '#11946633',
                    fill: true,
                    tension: 0.3
                }]
            },

            options: {
                responsive: true,

                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }

        });


        // 4. Graphique en colonnes : prix des menus
        new Chart(document.getElementById('graphiqueMenus'), {

            type: 'bar',

            data: {
                labels: nomsMenus,

                datasets: [{
                    label: 'Prix des menus (€)',
                    data: prixMenus,
                    backgroundColor: '#457B9D'
                }]
            },

            options: {
                responsive: true,

                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }

        });
    </script>

</body>

</html>