<?php
require 'config/db.php';

$erreurs = [];
$succes = false;
$nom = $prenom = $email = $telephone = $role = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom        = trim($_POST['nom'] ?? '');
    $prenom     = trim($_POST['prenom'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $telephone  = trim($_POST['telephone'] ?? '');
    $role       = $_POST['role'] ?? '';
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    // Vérification des champs
    if ($nom === '' || $prenom === '') $erreurs[] = 'Le nom et le prénom sont obligatoires.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erreurs[] = 'Adresse e-mail invalide.';
    if (strlen($motDePasse) < 8) $erreurs[] = 'Mot de passe : 8 caractères minimum.';
    if (!in_array($role, ['candidat', 'entreprise'], true)) $erreurs[] = 'Choisissez un rôle.';

    if (!$erreurs) {
        $verif = $pdo->prepare('SELECT 1 FROM utilisateur WHERE email = ?');
        $verif->execute([$email]);

        if ($verif->fetch()) {
            $erreurs[] = 'Cet e-mail est déjà utilisé.';
        } else {
            $ajout = $pdo->prepare('INSERT INTO utilisateur
                (nom, prenom, email, mot_de_passe, telephone, role)
                VALUES (?, ?, ?, ?, ?, ?)');
            $ajout->execute([$nom, $prenom, $email,
                password_hash($motDePasse, PASSWORD_DEFAULT), $telephone, $role]);
            $succes = true;
        }
    }
}

function e($texte) {
    return htmlspecialchars($texte, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Inscription</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 400px; margin: 40px auto; }
        input, select, button { width: 100%; padding: 8px; margin: 6px 0; box-sizing: border-box; }
        .erreur { color: red; }
        .succes { color: green; }
    </style>
</head>
<body>
    <h1>Créer un compte</h1>

    <?php foreach ($erreurs as $erreur): ?>
        <p class="erreur"><?= e($erreur) ?></p>
    <?php endforeach; ?>

    <?php if ($succes): ?>
        <p class="succes">Compte créé avec succès !</p>
    <?php endif; ?>

    <form method="post">
        <input type="text" name="nom" placeholder="Nom" value="<?= e($nom) ?>" required>
        <input type="text" name="prenom" placeholder="Prénom" value="<?= e($prenom) ?>" required>
        <input type="email" name="email" placeholder="E-mail" value="<?= e($email) ?>" required>
        <input type="tel" name="telephone" placeholder="Téléphone" value="<?= e($telephone) ?>">
        <input type="password" name="mot_de_passe" placeholder="Mot de passe" minlength="8" required>
        <select name="role" required>
            <option value="">-- Je suis --</option>
            <option value="candidat">Candidat</option>
            <option value="entreprise">Entreprise</option>
        </select>
        <button type="submit">S'inscrire</button>
    </form>
</body>
</html>