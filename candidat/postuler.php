<?php
require '../includes/auth.php';
exigerRole('candidat');
require '../config/db.php';
require '../includes/app.php';
require '../includes/notifications.php';

// Jeton de protection CSRF
if (empty($_SESSION['jeton'])) { $_SESSION['jeton'] = bin2hex(random_bytes(32)); }

$id_offre = (int)($_GET['id'] ?? $_POST['id_offre'] ?? 0);
$erreur = '';

// 1. L'offre est-elle visible pour les candidats ?
$stmt = $pdo->prepare(
    'SELECT o.id_offre, o.titre, o.localisation, o.type_contrat, e.nom AS entreprise
     FROM offre_emploi o
     JOIN entreprise e ON e.id_entreprise = o.id_entreprise
     WHERE o.id_offre = ? AND o.est_active = 1 AND e.est_validee = 1 AND o.date_limite >= CURDATE()'
);
$stmt->execute([$id_offre]);
$offre = $stmt->fetch();

// 2. Le candidat connecté a-t-il un profil avec un CV ?
$stmt = $pdo->prepare('SELECT id_candidat, cv FROM profil_candidat WHERE id_utilisateur = ?');
$stmt->execute([$_SESSION['id']]);
$profil = $stmt->fetch();
$aUnCv = $profil && !empty($profil['cv']);

// 3. A-t-il déjà postulé à cette offre ?
$dejaPostule = false;
if ($offre && $profil) {
    $stmt = $pdo->prepare('SELECT 1 FROM candidature WHERE id_candidat = ? AND id_offre = ?');
    $stmt->execute([$profil['id_candidat'], $offre['id_offre']]);
    $dejaPostule = (bool)$stmt->fetchColumn();
}

// Enregistrement de la candidature
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $offre && $aUnCv && !$dejaPostule) {
    if (!hash_equals($_SESSION['jeton'], $_POST['jeton'] ?? '')) { die('Requête non valide.'); }

    $lettre = trim($_POST['lettre_motivation'] ?? '');
    if ($lettre === '') {
        $erreur = 'Veuillez écrire votre lettre de motivation.';
    } elseif (mb_strlen($lettre) > 5000) {
        $erreur = 'La lettre de motivation est trop longue (5000 caractères maximum).';
    } else {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO candidature (id_candidat, id_offre, cv, lettre_motivation) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$profil['id_candidat'], $offre['id_offre'], $profil['cv'], $lettre]);
            $idNouvelle = (int) $pdo->lastInsertId();

            // Notification pour l'entreprise qui a publié l'offre
            $dest = $pdo->prepare('SELECT en.id_utilisateur FROM offre_emploi o
                                   JOIN entreprise en ON en.id_entreprise = o.id_entreprise
                                   WHERE o.id_offre = ?');
            $dest->execute([$offre['id_offre']]);
            $idEntrepriseUser = $dest->fetchColumn();
            if ($idEntrepriseUser) {
                notifier($pdo, $idEntrepriseUser, 'nouvelle_candidature',
                    ($_SESSION['prenom'] ?? 'Un candidat') . ' a postulé à votre offre « ' . $offre['titre'] . ' ».',
                    'entreprise/candidatures.php?voir=' . $idNouvelle);
            }
            header('Location: candidatures.php?ok=1');
            exit;
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {      // doublon (déjà postulé)
                $dejaPostule = true;
            } else {
                $erreur = 'Une erreur est survenue. Réessayez.';
            }
        }
    }
}

entete('Postuler');
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <div class="banniere banniere-simple"><h1>Postuler à une offre</h1></div>

        <?php if (!$offre): ?>
            <p class="erreur">Cette offre n'est pas disponible.</p>
            <a class="bouton secondaire" href="<?= APP_BASE ?>accueil.php">Retour</a>

        <?php elseif (!$aUnCv): ?>
            <p class="erreur">Vous devez d'abord ajouter un CV à votre profil pour postuler.</p>
            <a class="bouton" href="<?= APP_BASE ?>profil.php">Compléter mon profil</a>

        <?php elseif ($dejaPostule): ?>
            <p class="erreur">Vous avez déjà postulé à cette offre.</p>
            <a class="bouton" href="candidatures.php">Voir mes candidatures</a>

        <?php else: ?>
            <div class="bloc">
                <div class="offre-entete">
                    <?= avatar($offre['entreprise'], '', 'grand carre') ?>
                    <div>
                        <h2 style="margin:0"><?= e($offre['titre']) ?></h2>
                        <p class="discret" style="margin:0"><?= e($offre['entreprise']) ?> · <?= e($offre['localisation']) ?> · <?= e($offre['type_contrat']) ?></p>
                    </div>
                </div>
                <p class="entretien-note" style="margin:16px 0 0"><?= ico('file') ?> CV joint : <strong><?= e(basename($profil['cv'])) ?></strong> (celui de votre profil)</p>
            </div>

            <?php if ($erreur): ?><p class="erreur"><?= e($erreur) ?></p><?php endif; ?>

            <form class="bloc" method="post" action="postuler.php?id=<?= (int)$offre['id_offre'] ?>">
                <input type="hidden" name="jeton" value="<?= e($_SESSION['jeton']) ?>">
                <input type="hidden" name="id_offre" value="<?= (int)$offre['id_offre'] ?>">
                <label for="lettre_motivation">Lettre de motivation</label>
                <textarea id="lettre_motivation" name="lettre_motivation" rows="10" maxlength="5000" required><?= e($_POST['lettre_motivation'] ?? '') ?></textarea>
                <div class="actions" style="margin-top:10px">
                    <button type="submit" class="bouton"><?= ico('send') ?> Envoyer ma candidature</button>
                    <a class="bouton secondaire" href="<?= APP_BASE ?>accueil.php">Annuler</a>
                </div>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>
