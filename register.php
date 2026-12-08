<?php
require 'config/db.php';
require 'includes/app.php';
require 'includes/notifications.php';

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

            // Prévenir les administrateurs d'une nouvelle entreprise
            if ($role === 'entreprise') {
                notifierAdmins($pdo, 'nouvelle_entreprise',
                    'Nouvelle inscription entreprise : ' . $prenom . ' ' . $nom . '. Elle apparaîtra dans « Entreprises » après avoir complété son profil.',
                    'admin/entreprises.php');
            }
            $succes = true;
        }
    }
}

entete('Inscription');
?>
<body class="page-auth">
    <aside class="auth-visuel" aria-hidden="true">
        <?php logo('clair'); ?>
        <div>
            <img class="mascotte-auth" src="<?= APP_BASE ?>assets/logo.svg" alt="">
            <h2>Rejoignez la plateforme qui fait avancer les carrières.</h2>
            <p>Candidat ou recruteur, créez votre compte gratuitement en une minute.</p>
            <ul class="auth-points">
                <li><i><?= ico('check') ?></i>Profil professionnel et CV en ligne</li>
                <li><i><?= ico('check') ?></i>Recherche et filtres avancés</li>
                <li><i><?= ico('check') ?></i>Tableau de bord clair pour chaque rôle</li>
            </ul>
        </div>
        <small>&copy; <?= APP_NOM ?></small>
    </aside>

    <div class="auth-formulaire">
        <div class="auth">
            <?php logo('mobile'); ?>
            <a class="retour" href="<?= APP_BASE ?>index.php"><?= ico('back') ?> Retour à l'accueil</a>
            <h1>Créer un compte</h1>
            <p class="sous">Dites-nous qui vous êtes pour personnaliser votre espace.</p>
            <?php foreach ($erreurs as $erreur): ?><p class="erreur" role="alert"><?= e($erreur) ?></p><?php endforeach; ?>
            <?php if ($succes): ?><p class="succes">Compte créé avec succès ! <a href="login.php">Se connecter</a></p><?php endif; ?>
            <form method="post">
                <div class="choix-role" role="radiogroup" aria-label="Je suis">
                    <label><input type="radio" name="role" value="candidat" <?= $role === 'candidat' ? 'checked' : '' ?> required>
                        <span class="carte-role"><?= ico('user') ?>Candidat<small>Je cherche un emploi</small></span></label>
                    <label><input type="radio" name="role" value="entreprise" <?= $role === 'entreprise' ? 'checked' : '' ?> required>
                        <span class="carte-role"><?= ico('building') ?>Entreprise<small>Je recrute des talents</small></span></label>
                </div>
                <div class="duo">
                    <label class="champ-icone"><span class="sr">Nom</span><?= ico('user') ?>
                        <input type="text" name="nom" placeholder="Nom" value="<?= e($nom) ?>" required></label>
                    <label class="champ-icone"><span class="sr">Prénom</span><?= ico('user') ?>
                        <input type="text" name="prenom" placeholder="Prénom" value="<?= e($prenom) ?>" required></label>
                </div>
                <label class="champ-icone"><span class="sr">E-mail</span><?= ico('mail') ?>
                    <input type="email" name="email" placeholder="E-mail" value="<?= e($email) ?>" required></label>
                <label class="champ-icone"><span class="sr">Téléphone</span><?= ico('phone') ?>
                    <input type="tel" name="telephone" placeholder="Téléphone" value="<?= e($telephone) ?>"></label>
                <label class="champ-icone"><span class="sr">Mot de passe</span><?= ico('lock') ?>
                    <input type="password" name="mot_de_passe" placeholder="Mot de passe (8 caractères minimum)" minlength="8" required></label>
                <button type="submit">S'inscrire</button>
            </form>
            <p class="bas-lien">Déjà inscrit ? <a href="login.php">Se connecter</a></p>
        </div>
    </div>
</body>
</html>
