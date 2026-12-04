<?php
require '../includes/auth.php';
exigerRole('entreprise');
require '../config/db.php';
require '../includes/app.php';

$idUtilisateur = (int) $_SESSION['id'];

$requete = $pdo->prepare(
    'SELECT nom, logo, description, adresse, site_web, secteur_activite
     FROM entreprise
     WHERE id_utilisateur = :id_utilisateur'
);
$requete->execute(['id_utilisateur' => $idUtilisateur]);
$entreprise = $requete->fetch();

$champs = [
    'nom' => '',
    'description' => '',
    'adresse' => '',
    'site_web' => '',
    'secteur_activite' => '',
];

if ($entreprise !== false) {
    foreach ($champs as $nomChamp => $valeur) {
        $champs[$nomChamp] = (string) $entreprise[$nomChamp];
    }
}

$logoActuel = $entreprise === false ? '' : (string) $entreprise['logo'];
$erreurs = [];

if (empty($_SESSION['jeton'])) {
    $_SESSION['jeton'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jeton = $_POST['jeton'] ?? '';

    if (!is_string($jeton) || !hash_equals($_SESSION['jeton'], $jeton)) {
        http_response_code(403);
        exit('Requête non valide.');
    }

    foreach ($champs as $nomChamp => $valeur) {
        $saisie = $_POST[$nomChamp] ?? '';
        $champs[$nomChamp] = is_string($saisie) ? trim($saisie) : '';
    }

    if ($champs['nom'] === '') {
        $erreurs[] = 'Le nom de l’entreprise est obligatoire.';
    }

    if ($champs['site_web'] !== '') {
        $url = $champs['site_web'];
        $protocole = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if (!filter_var($url, FILTER_VALIDATE_URL)
            || !in_array($protocole, ['http', 'https'], true)) {
            $erreurs[] = 'Entre une adresse de site qui commence par http:// ou https://.';
        }
    }

    $logoRelatif = null;
    $logoLocal = null;
    $fichier = $_FILES['logo'] ?? null;

    if (!$erreurs && $fichier && $fichier['error'] !== UPLOAD_ERR_NO_FILE) {
        $typesAutorises = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
        ];

        if ($fichier['error'] !== UPLOAD_ERR_OK) {
            $erreurs[] = 'Le logo n’a pas pu être envoyé. Choisis une image de 2 Mo maximum.';
        } elseif ($fichier['size'] < 1 || $fichier['size'] > 2 * 1024 * 1024) {
            $erreurs[] = 'Le logo doit être une image de 2 Mo maximum.';
        } else {
            $extension = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
            $typeReel = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);

            if (!isset($typesAutorises[$extension])
                || $typeReel !== $typesAutorises[$extension]) {
                $erreurs[] = 'Le logo doit être une image JPG ou PNG.';
            } else {
                $dossierLogos = dirname(__DIR__) . '/uploads/logos';

                if (!is_dir($dossierLogos)
                    && !@mkdir($dossierLogos, 0755, true)
                    && !is_dir($dossierLogos)) {
                    $erreurs[] = 'Impossible de créer le dossier des logos.';
                } else {
                    $nomFichier = bin2hex(random_bytes(16)) . '.' . $extension;
                    $destination = $dossierLogos . '/' . $nomFichier;

                    if (move_uploaded_file($fichier['tmp_name'], $destination)) {
                        $logoLocal = $destination;
                        $logoRelatif = 'uploads/logos/' . $nomFichier;
                    } else {
                        $erreurs[] = 'Impossible d’enregistrer le logo.';
                    }
                }
            }
        }
    }

    if (!$erreurs) {
        $parametres = $champs + [
            'id_utilisateur' => $idUtilisateur,
            'logo' => $logoRelatif,
        ];

        try {
            if ($entreprise === false) {
                $enregistrement = $pdo->prepare(
                    'INSERT INTO entreprise
                        (id_utilisateur, nom, logo, description, adresse, site_web, secteur_activite)
                     VALUES
                        (:id_utilisateur, :nom, :logo, :description, :adresse, :site_web, :secteur_activite)'
                );
            } else {
                $enregistrement = $pdo->prepare(
                    'UPDATE entreprise
                     SET nom = :nom,
                         logo = COALESCE(:logo, logo),
                         description = :description,
                         adresse = :adresse,
                         site_web = :site_web,
                         secteur_activite = :secteur_activite
                     WHERE id_utilisateur = :id_utilisateur'
                );
            }

            $enregistrement->execute($parametres);
            $_SESSION['profil_entreprise_enregistre'] = true;

            header('Location: ' . APP_BASE . 'entreprise/profil.php');
            exit;
        } catch (PDOException $exception) {
            if ($logoLocal !== null) {
                unlink($logoLocal);
            }

            error_log($exception->getMessage());
            $erreurs[] = 'Le profil n’a pas pu être enregistré. Réessaie.';
        }
    }
}

$profilEnregistre = !empty($_SESSION['profil_entreprise_enregistre']);
unset($_SESSION['profil_entreprise_enregistre']);

entete('Profil entreprise');
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <div class="banniere banniere-simple"><h1>Profil entreprise</h1></div>

        <?php if ($profilEnregistre): ?>
            <p class="succes" role="status">Profil enregistré.</p>
        <?php endif; ?>

        <?php if ($erreurs): ?>
            <ul class="erreur" role="alert">
                <?php foreach ($erreurs as $erreur): ?>
                    <li><?= e($erreur) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form class="bloc" method="post" enctype="multipart/form-data">
            <input type="hidden" name="jeton" value="<?= e($_SESSION['jeton']) ?>">

            <div class="recherche-grille" style="margin-bottom:14px">
                <div class="ligne" style="flex-direction:column;align-items:stretch;gap:0">
                    <label for="nom">Nom de l’entreprise</label>
                    <input type="text" id="nom" name="nom" value="<?= e($champs['nom']) ?>" required>
                </div>
                <div class="ligne" style="flex-direction:column;align-items:stretch;gap:0">
                    <label for="secteur_activite">Secteur d’activité</label>
                    <input type="text" id="secteur_activite" name="secteur_activite"
                           value="<?= e($champs['secteur_activite']) ?>">
                </div>
            </div>

            <div class="ligne">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="5"><?= e($champs['description']) ?></textarea>
            </div>

            <div class="recherche-grille" style="margin-bottom:14px">
                <div class="ligne" style="flex-direction:column;align-items:stretch;gap:0">
                    <label for="adresse">Adresse</label>
                    <input type="text" id="adresse" name="adresse" value="<?= e($champs['adresse']) ?>">
                </div>
                <div class="ligne" style="flex-direction:column;align-items:stretch;gap:0">
                    <label for="site_web">Site web</label>
                    <input type="url" id="site_web" name="site_web" value="<?= e($champs['site_web']) ?>"
                           placeholder="https://exemple.com">
                </div>
            </div>

            <div class="ligne">
                <?php if ($logoActuel !== ''): ?>
                    <p class="champ-fichier-actuel">
                        <img class="logo-societe" src="<?= e(APP_BASE . $logoActuel) ?>" alt="Logo actuel" style="width:64px;height:64px;border-radius:18px">
                        <a href="<?= e(APP_BASE . $logoActuel) ?>">Voir le logo actuel</a>
                    </p>
                <?php endif; ?>
                <label for="logo">Logo (JPG ou PNG, 2 Mo maximum)</label>
                <input type="file" id="logo" name="logo" accept="image/jpeg,image/png">
            </div>

            <button class="bouton" type="submit"><?= ico('check') ?> Enregistrer le profil</button>
        </form>
    </main>
</body>
</html>
