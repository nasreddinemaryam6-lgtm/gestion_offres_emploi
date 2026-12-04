<?php
session_start();
require 'config/db.php';
require 'includes/app.php';

if (!isset($_SESSION['id'])) {
    header('Location: login.php');
    exit;
}

$requete = $pdo->prepare('SELECT * FROM utilisateur WHERE id_utilisateur = ?');
$requete->execute([$_SESSION['id']]);
$user = $requete->fetch();

if (!$user) {
    header('Location: logout.php');
    exit;
}

$erreurs = [];
$succes = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user['nom']       = trim($_POST['nom'] ?? '');
    $user['prenom']    = trim($_POST['prenom'] ?? '');
    $user['email']     = trim($_POST['email'] ?? '');
    $user['telephone'] = trim($_POST['telephone'] ?? '');
    $ancien  = $_POST['ancien'] ?? '';
    $nouveau = $_POST['nouveau'] ?? '';

    if ($user['nom'] === '' || $user['prenom'] === '') $erreurs[] = 'Nom et prénom obligatoires.';
    if (!filter_var($user['email'], FILTER_VALIDATE_EMAIL)) $erreurs[] = 'E-mail invalide.';

    if ($nouveau !== '') {
        if (!password_verify($ancien, $user['mot_de_passe'])) $erreurs[] = 'Ancien mot de passe incorrect.';
        if (strlen($nouveau) < 8) $erreurs[] = 'Nouveau mot de passe : 8 caractères minimum.';
    }

    if (!$erreurs) {
        $verif = $pdo->prepare('SELECT 1 FROM utilisateur WHERE email = ? AND id_utilisateur <> ?');
        $verif->execute([$user['email'], $_SESSION['id']]);
        if ($verif->fetch()) $erreurs[] = 'Cet e-mail est déjà utilisé.';
    }

    if (!$erreurs) {
        $hash = $nouveau !== '' ? password_hash($nouveau, PASSWORD_DEFAULT) : $user['mot_de_passe'];
        $maj = $pdo->prepare('UPDATE utilisateur
            SET nom = ?, prenom = ?, email = ?, telephone = ?, mot_de_passe = ?
            WHERE id_utilisateur = ?');
        $maj->execute([$user['nom'], $user['prenom'], $user['email'],
            $user['telephone'], $hash, $_SESSION['id']]);
        $_SESSION['prenom'] = $user['prenom'];
        $succes = true;
    }
}

entete('Mon profil');
?>
<body>
    <?php include 'includes/nav.php'; ?>
    <main>
        <div class="banniere banniere-simple">
            <div class="profil-entete">
                <?= avatar($user['prenom'], $user['nom'], 'grand') ?>
                <h1><?= e($user['prenom'] . ' ' . $user['nom']) ?></h1>
            </div>
        </div>
        <?php foreach ($erreurs as $erreur): ?><p class="erreur"><?= e($erreur) ?></p><?php endforeach; ?>
        <?php if ($succes): ?><p class="succes">Profil mis à jour.</p><?php endif; ?>
        <form method="post">
            <div class="bloc">
                <h2><?= ico('user') ?> Informations personnelles</h2>
                <div class="recherche-grille" style="gap:0 16px">
                    <input type="text" name="nom" placeholder="Nom" value="<?= e($user['nom']) ?>" required>
                    <input type="text" name="prenom" placeholder="Prénom" value="<?= e($user['prenom']) ?>" required>
                    <input type="email" name="email" placeholder="E-mail" value="<?= e($user['email']) ?>" required>
                    <input type="tel" name="telephone" placeholder="Téléphone" value="<?= e($user['telephone']) ?>">
                </div>
            </div>
            <div class="bloc">
                <h2><?= ico('lock') ?> Mot de passe</h2>
                <div class="recherche-grille" style="gap:0 16px">
                    <input type="password" name="ancien" placeholder="Ancien mot de passe (si changement)">
                    <input type="password" name="nouveau" placeholder="Nouveau mot de passe (facultatif)">
                </div>
                <button type="submit"><?= ico('check') ?> Enregistrer</button>
            </div>
        </form>
    </main>
</body>
</html>
