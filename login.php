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
<body>
    <div class="auth">
        <?php logo(); ?>
        <div class="bloc">
            <h1>Connexion</h1>
            <?php if ($erreur): ?><p class="erreur"><?= e($erreur) ?></p><?php endif; ?>
            <form method="post">
                <input type="email" name="email" placeholder="E-mail" value="<?= e($email) ?>" required>
                <input type="password" name="mot_de_passe" placeholder="Mot de passe" required>
                <button type="submit">Se connecter</button>
            </form>
        </div>
        <p>Pas de compte ? <a href="register.php">S'inscrire</a></p>
    </div>
</body>
</html>
