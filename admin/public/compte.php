<?php
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/config/database.php';

$erreur = '';
$nomUtilisateur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (!verifierJetonCsrf($_POST['jeton_csrf'] ?? null)) {
        $erreur = 'Votre session a expiré. Rechargez la page et réessayez.';

    } elseif ($action === 'connexion') {
    $nomSaisi = $_POST['nom_utilisateur'] ?? '';
    $nomUtilisateur = is_string($nomSaisi) ? trim($nomSaisi) : '';
    $motDePasseSaisi = $_POST['mot_de_passe'] ?? '';

    if ($nomUtilisateur === '' || !is_string($motDePasseSaisi)) {
        $erreur = 'Saisissez vos identifiants.';
    } else {
        $requete = $pdo->prepare(
            'SELECT * FROM administrateurs WHERE nom_utilisateur = ?'
        );
        $requete->execute([$nomUtilisateur]);
        $administrateur = $requete->fetch(PDO::FETCH_ASSOC);

        if ($administrateur && password_verify(
            $motDePasseSaisi,
            $administrateur['mot_de_passe']
        )) {
            session_regenerate_id(true);

            $_SESSION['administrateur'] = [
                'id' => $administrateur['id'],
                'nom_utilisateur' => $administrateur['nom_utilisateur'],
                'role' => $administrateur['role']
            ];

            unset($_SESSION['jeton_csrf']);
            header('Location: index.php');
            exit;
        } else {
            $erreur = 'Nom d’utilisateur ou mot de passe incorrect.';
        }
    }
    } elseif ($action === 'deconnexion') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $parametres = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $parametres['path'],
                'domain' => $parametres['domain'],
                'secure' => $parametres['secure'],
                'httponly' => $parametres['httponly'],
                'samesite' => $parametres['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
        header('Location: compte.php');
        exit;
    } else {
        $erreur = 'Action non reconnue.';
    }
}

$estConnecte = isset($_SESSION['administrateur']);
$e = static fn($valeur): string => htmlspecialchars(
    is_scalar($valeur) ? (string) $valeur : '',
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Serena - Compte</title>
    <link rel="stylesheet" href="style.css?v=13">
</head>
<body>
    <header>
        <h1>Serena</h1>
        <p>Compte administrateur</p>
    </header>

    <main class="account-main">
        <section class="account-card">
            <?php if ($estConnecte): ?>
                <h2>Vous êtes connecté</h2>
                <p class="account-welcome">Bonjour <?= $e($_SESSION['administrateur']['nom_utilisateur']) ?>.</p>
                <a class="account-link" href="index.php">Accéder à l’administration</a>
                <form method="post" class="account-form">
                    <input type="hidden" name="jeton_csrf" value="<?= $e(jetonCsrf()) ?>">
                    <input type="hidden" name="action" value="deconnexion">
                    <button type="submit" class="account-secondary-button">Se déconnecter</button>
                </form>
            <?php else: ?>
                <h2>Connexion</h2>
                <p class="account-description">Connectez-vous pour accéder à l’administration de Serena.</p>

                <?php if ($erreur !== ''): ?>
                    <p class="form-message error-message" role="alert"><?= $e($erreur) ?></p>
                <?php endif; ?>

                <form method="post" class="account-form">
                    <input type="hidden" name="jeton_csrf" value="<?= $e(jetonCsrf()) ?>">
                    <input type="hidden" name="action" value="connexion">

                    <label for="nom_utilisateur">Nom d’utilisateur</label>
                    <input id="nom_utilisateur" name="nom_utilisateur" type="text"
                        maxlength="100" autocomplete="username" required
                        value="<?= $e($nomUtilisateur) ?>">

                    <label for="mot_de_passe">Mot de passe</label>
                    <input id="mot_de_passe" name="mot_de_passe" type="password"
                        autocomplete="current-password" required>

                    <button type="submit">Se connecter</button>
                </form>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>