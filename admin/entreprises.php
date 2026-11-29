<?php
require '../includes/auth.php';
exigerRole('admin');
require '../config/db.php';

if (empty($_SESSION['jeton'])) {
    $_SESSION['jeton'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['jeton'], $_POST['jeton'] ?? '')) {
        die('Requête non valide.');
    }
    $etat = ($_POST['etat'] ?? '') === '1' ? 1 : 0;
    $maj = $pdo->prepare('UPDATE entreprise SET est_validee = ? WHERE id_entreprise = ?');
    $maj->execute([$etat, (int) ($_POST['id'] ?? 0)]);
    header('Location: entreprises.php');
    exit;
}

$entreprises = $pdo->query('SELECT e.*, u.email FROM entreprise e
    JOIN utilisateur u ON u.id_utilisateur = e.id_utilisateur
    ORDER BY e.est_validee, e.nom')->fetchAll();

function e($texte) {
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Entreprises</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <h1>Validation des entreprises</h1>

    <?php if (!$entreprises): ?>
        <p>Aucune entreprise enregistrée.</p>
    <?php endif; ?>

    <?php foreach ($entreprises as $ent): ?>
    <form method="post">
        <p><strong><?= e($ent['nom']) ?></strong> (<?= e($ent['email']) ?>)</p>
        <p>État : <?= $ent['est_validee'] ? 'Validée' : 'En attente' ?></p>
        <input type="hidden" name="jeton" value="<?= e($_SESSION['jeton']) ?>">
        <input type="hidden" name="id" value="<?= (int) $ent['id_entreprise'] ?>">
        <input type="hidden" name="etat" value="<?= $ent['est_validee'] ? '0' : '1' ?>">
        <button type="submit">
            <?= $ent['est_validee'] ? 'Retirer la validation' : 'Valider' ?>
        </button>
    </form>
    <br>
    <?php endforeach; ?>

    <p><a href="index.php">Retour</a></p>
</body>
</html>