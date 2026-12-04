<?php
session_start();
require 'config/db.php';
require 'includes/app.php';

$erreur = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email      = trim($_POST['email'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    $requete = $pdo->prepare('SELECT * FROM utilisateur WHERE email = ?');
    $requete->execute([$email]);
    $user = $requete->fetch();

    if ($user && password_verify($motDePasse, $user['mot_de_passe'])) {
        session_regenerate_id(true);
        $_SESSION['id']     = $user['id_utilisateur'];
        $_SESSION['prenom'] = $user['prenom'];
        $_SESSION['role']   = $user['role'];
        header('Location: accueil.php');
        exit;
    }
    $erreur = 'E-mail ou mot de passe incorrect.';
}

entete('Connexion');
?>
<body class="page-auth">
    <aside class="auth-visuel" aria-hidden="true">
        <?php logo('clair'); ?>
        <div>
            <img class="mascotte-auth" src="<?= APP_BASE ?>assets/logo.svg" alt="">
            <h2>Votre avenir professionnel se dessine ici.</h2>
            <p>Retrouvez vos offres, vos candidatures et vos recrutements au même endroit.</p>
            <ul class="auth-points">
                <li><i><?= ico('check') ?></i>Candidatures suivies étape par étape</li>
                <li><i><?= ico('check') ?></i>Offres publiées et gérées en quelques clics</li>
                <li><i><?= ico('check') ?></i>Entreprises validées par l'administration</li>
            </ul>
        </div>
        <small>&copy; <?= APP_NOM ?></small>
    </aside>

    <div class="auth-formulaire">
        <div class="auth">
            <?php logo('mobile'); ?>
            <a class="retour" href="<?= APP_BASE ?>index.php"><?= ico('back') ?> Retour à l'accueil</a>
            <h1>Content de vous revoir</h1>
            <p class="sous">Connectez-vous pour accéder à votre espace.</p>
            <?php if ($erreur): ?><p class="erreur" role="alert"><?= e($erreur) ?></p><?php endif; ?>
            <form method="post">
                <label class="champ-icone"><span class="sr">E-mail</span><?= ico('mail') ?>
                    <input type="email" name="email" placeholder="E-mail" value="<?= e($email) ?>" autocomplete="email" required></label>
                <label class="champ-icone"><span class="sr">Mot de passe</span><?= ico('lock') ?>
                    <input type="password" name="mot_de_passe" placeholder="Mot de passe" autocomplete="current-password" required></label>
                <button type="submit">Se connecter</button>
            </form>
            <p class="bas-lien">Pas encore de compte ? <a href="register.php">S'inscrire</a></p>
        </div>
    </div>
</body>
</html>
