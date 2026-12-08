<?php
require '../includes/auth.php';
exigerRole('admin');
require '../config/db.php';
require '../includes/app.php';
require '../includes/notifications.php';

if (empty($_SESSION['jeton'])) {
    $_SESSION['jeton'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['jeton'], $_POST['jeton'] ?? '')) {
        die('Requête non valide.');
    }
    $etat = ($_POST['etat'] ?? '') === '1' ? 1 : 0;
    $idEnt = (int) ($_POST['id'] ?? 0);
    $avant = $pdo->prepare('SELECT id_utilisateur, nom, est_validee FROM entreprise WHERE id_entreprise = ?');
    $avant->execute([$idEnt]);
    $ent = $avant->fetch();

    $maj = $pdo->prepare('UPDATE entreprise SET est_validee = ? WHERE id_entreprise = ?');
    $maj->execute([$etat, $idEnt]);

    // Notification pour l'entreprise concernée
    if ($ent && (int) $ent['est_validee'] !== $etat) {
        if ($etat === 1) {
            notifier($pdo, $ent['id_utilisateur'], 'entreprise_validee',
                'Votre entreprise « ' . $ent['nom'] . ' » a été validée : vous pouvez publier des offres.', 'entreprise/offres.php');
        } else {
            notifier($pdo, $ent['id_utilisateur'], 'entreprise_retiree',
                'La validation de votre entreprise « ' . $ent['nom'] . ' » a été retirée.', 'entreprise/profil.php');
        }
    }
    header('Location: entreprises.php');
    exit;
}

$entreprises = $pdo->query('SELECT e.*, u.email FROM entreprise e
    JOIN utilisateur u ON u.id_utilisateur = e.id_utilisateur
    ORDER BY e.est_validee, e.nom')->fetchAll();

entete('Entreprises');
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <div class="banniere banniere-simple"><h1>Validation des entreprises</h1></div>
        <?php if (!$entreprises): ?>
            <?= vide('Aucune entreprise enregistrée', 'Les entreprises inscrites apparaîtront ici pour validation.') ?>
        <?php endif; ?>

        <div class="cartes-admin">
        <?php foreach ($entreprises as $ent): ?>
        <form method="post" class="bloc">
            <div class="offre-entete" style="gap:14px">
                <?= avatar($ent['nom'], '', 'grand carre') ?>
                <div style="min-width:0"><h2 style="margin:0"><?= e($ent['nom']) ?></h2>
                <p class="discret" style="margin:0"><?= e($ent['email']) ?></p></div>
            </div>
            <div class="badges"><span class="badge <?= $ent['est_validee'] ? 'ok' : 'attente' ?>"><i></i><?= $ent['est_validee'] ? 'Validée' : 'En attente' ?></span></div>
            <input type="hidden" name="jeton" value="<?= e($_SESSION['jeton']) ?>">
            <input type="hidden" name="id" value="<?= (int) $ent['id_entreprise'] ?>">
            <input type="hidden" name="etat" value="<?= $ent['est_validee'] ? '0' : '1' ?>">
            <div class="actions">
                <button type="submit" class="<?= $ent['est_validee'] ? 'secondaire' : '' ?>">
                    <?= ico($ent['est_validee'] ? 'x' : 'check') ?> <?= $ent['est_validee'] ? 'Retirer la validation' : 'Valider' ?>
                </button>
            </div>
        </form>
        <?php endforeach; ?>
        </div>
    </main>
</body>
</html>
