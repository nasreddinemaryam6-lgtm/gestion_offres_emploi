<?php
require '../includes/auth.php';
exigerRole('candidat');
require '../config/db.php';
require '../includes/app.php';

$idUtilisateur = $_SESSION['id'];
$erreurs = [];
$succes = false;

if (empty($_SESSION['jeton'])) {
    $_SESSION['jeton'] = bin2hex(random_bytes(32));
}

// Message de succès après la redirection
if (!empty($_SESSION['profil_enregistre'])) {
    $succes = true;
    unset($_SESSION['profil_enregistre']);
}

// Vérifie un fichier envoyé : renvoie [fichier ou null, erreur ou null]
function verifierFichier($champ, $extensions, $types)
{
    if (!isset($_FILES[$champ]) || $_FILES[$champ]['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    $f = $_FILES[$champ];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        return [null, "Le fichier n'a pas pu être envoyé (2 Mo maximum)."];
    }
    if ($f['size'] > 2 * 1024 * 1024) {
        return [null, 'Le fichier dépasse 2 Mo.'];
    }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $extensions, true)) {
        return [null, 'Extension non autorisée : ' . implode(', ', $extensions) . '.'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $type = $finfo->file($f['tmp_name']);
    if (!in_array($type, $types, true)) {
        return [null, "Le type réel du fichier n'est pas valide."];
    }
    return [['tmp' => $f['tmp_name'], 'ext' => $ext], null];
}

// Enregistre le fichier avec un nom aléatoire et renvoie le chemin relatif
function enregistrerFichier($fichier, $sousDossier)
{
    $dossier = __DIR__ . '/../uploads/' . $sousDossier;
    if (!is_dir($dossier)) {
        mkdir($dossier, 0755, true);
    }
    $nom = bin2hex(random_bytes(16)) . '.' . $fichier['ext'];
    if (!move_uploaded_file($fichier['tmp'], $dossier . '/' . $nom)) {
        return false;
    }
    return 'uploads/' . $sousDossier . '/' . $nom;
}

// Données actuelles
$st = $pdo->prepare('SELECT nom, prenom FROM utilisateur WHERE id_utilisateur = ?');
$st->execute([$idUtilisateur]);
$utilisateur = $st->fetch();

$st = $pdo->prepare('SELECT photo, cv, competences, experience, formation FROM profil_candidat WHERE id_utilisateur = ?');
$st->execute([$idUtilisateur]);
$profil = $st->fetch() ?: [];

$nom = $utilisateur['nom'];
$prenom = $utilisateur['prenom'];
$photo = $profil['photo'] ?? null;
$cv = $profil['cv'] ?? null;
$competences = $profil['competences'] ?? '';
$experience = $profil['experience'] ?? '';
$formation = $profil['formation'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['jeton'], $_POST['jeton'] ?? '')) {
        die('Requête non valide.');
    }

    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $competences = trim($_POST['competences'] ?? '');
    $experience = trim($_POST['experience'] ?? '');
    $formation = trim($_POST['formation'] ?? '');

    if ($nom === '' || $prenom === '') {
        $erreurs[] = 'Le nom et le prénom sont obligatoires.';
    }
    if (mb_strlen($nom) > 100 || mb_strlen($prenom) > 100) {
        $erreurs[] = 'Le nom et le prénom sont trop longs (100 caractères maximum).';
    }
    foreach ([$competences, $experience, $formation] as $texte) {
        if (mb_strlen($texte) > 3000) {
            $erreurs[] = 'Un des champs texte est trop long (3000 caractères maximum).';
            break;
        }
    }

    [$nouvellePhoto, $erreurPhoto] = verifierFichier('photo', ['jpg', 'jpeg', 'png'], ['image/jpeg', 'image/png']);
    if ($erreurPhoto) {
        $erreurs[] = 'Photo : ' . $erreurPhoto;
    }
    [$nouveauCv, $erreurCv] = verifierFichier('cv', ['pdf'], ['application/pdf']);
    if ($erreurCv) {
        $erreurs[] = 'CV : ' . $erreurCv;
    }

    if (!$erreurs) {
        $cheminPhoto = null;
        $cheminCv = null;
        if ($nouvellePhoto) {
            $cheminPhoto = enregistrerFichier($nouvellePhoto, 'photos');
            if ($cheminPhoto === false) {
                $erreurs[] = "La photo n'a pas pu être enregistrée.";
            }
        }
        if ($nouveauCv) {
            $cheminCv = enregistrerFichier($nouveauCv, 'cv');
            if ($cheminCv === false) {
                $erreurs[] = "Le CV n'a pas pu être enregistré.";
            }
        }
    }

    if (!$erreurs) {
        $st = $pdo->prepare('UPDATE utilisateur SET nom = ?, prenom = ? WHERE id_utilisateur = ?');
        $st->execute([$nom, $prenom, $idUtilisateur]);
        $_SESSION['prenom'] = $prenom;

        // Crée le profil la première fois, le modifie ensuite.
        // Si aucun nouveau fichier n'est envoyé, l'ancien est conservé (COALESCE).
        $st = $pdo->prepare(
            'INSERT INTO profil_candidat (id_utilisateur, photo, cv, competences, experience, formation)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                photo = COALESCE(VALUES(photo), photo),
                cv = COALESCE(VALUES(cv), cv),
                competences = VALUES(competences),
                experience = VALUES(experience),
                formation = VALUES(formation)'
        );
        $st->execute([$idUtilisateur, $cheminPhoto, $cheminCv, $competences, $experience, $formation]);

        $_SESSION['profil_enregistre'] = true;
        header('Location: profil.php');
        exit;
    }
}

entete('Profil candidat');
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <div class="banniere banniere-simple">
            <div class="ligne-b">
                <h1>Profil candidat</h1>
                <span class="pastille-role"><?= ico('sparkle') ?> Un profil complet = plus de visibilité</span>
            </div>
        </div>

        <?php if ($succes): ?>
            <p class="succes">Profil enregistré.</p>
        <?php endif; ?>
        <?php foreach ($erreurs as $erreur): ?>
            <p class="erreur"><?= e($erreur) ?></p>
        <?php endforeach; ?>

        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="jeton" value="<?= e($_SESSION['jeton']) ?>">

            <div class="bloc">
                <h2><?= ico('user') ?> Identité</h2>
                <div class="profil-entete" style="margin-bottom:14px">
                    <?php if ($photo): ?>
                        <img class="profil-photo" src="<?= e(APP_BASE . $photo) ?>" alt="Ma photo">
                    <?php else: ?>
                        <?= avatar($prenom, $nom, 'grand') ?>
                    <?php endif; ?>
                    <div style="flex:1;min-width:220px">
                        <label for="photo">Photo (jpg ou png, 2 Mo maximum)</label>
                        <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png">
                    </div>
                </div>
                <div class="recherche-grille">
                    <p><label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" value="<?= e($nom) ?>" required></p>
                    <p><label for="prenom">Prénom</label>
                    <input type="text" id="prenom" name="prenom" value="<?= e($prenom) ?>" required></p>
                </div>
            </div>

            <div class="bloc">
                <h2><?= ico('file') ?> Mon CV</h2>
                <?php if ($cv): ?>
                    <p class="champ-fichier-actuel"><a class="bouton secondaire petit" href="<?= e(APP_BASE . $cv) ?>" target="_blank"><?= ico('eye') ?> Voir mon CV actuel</a></p>
                <?php endif; ?>
                <label for="cv">CV (PDF, 2 Mo maximum)</label>
                <input type="file" id="cv" name="cv" accept=".pdf">
            </div>

            <div class="bloc">
                <h2><?= ico('bolt') ?> Parcours</h2>
                <p><label for="competences">Compétences </label>
                <textarea id="competences" name="competences" rows="3"><?= e($competences) ?></textarea></p>

                <p><label for="experience">Expérience</label>
                <textarea id="experience" name="experience" rows="5"><?= e($experience) ?></textarea></p>

                <p><label for="formation">Formation</label>
                <textarea id="formation" name="formation" rows="5"><?= e($formation) ?></textarea></p>

                <button type="submit" class="bouton"><?= ico('check') ?> Enregistrer</button>
            </div>
        </form>
    </main>
</body>
</html>
