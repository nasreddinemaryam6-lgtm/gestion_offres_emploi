<?php
require '../includes/auth.php';
exigerRole('admin');
require '../config/db.php';
require '../includes/app.php';

if (empty($_SESSION['jeton'])) {
    $_SESSION['jeton'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['jeton'], $_POST['jeton'] ?? '')) {
        die('Requête non valide.');
    }
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'basculer') {
        $r = $pdo->prepare('UPDATE offre_emploi SET est_active = 1 - est_active WHERE id_offre = ?');
        $r->execute([$id]);
    } elseif ($action === 'supprimer') {
        $r = $pdo->prepare('DELETE FROM offre_emploi WHERE id_offre = ?');
        $r->execute([$id]);
    }
    header('Location: offres.php');
    exit;
}

$offres = $pdo->query('SELECT o.*, e.nom AS entreprise, c.libelle AS categorie
    FROM offre_emploi o
    JOIN entreprise e ON e.id_entreprise = o.id_entreprise
    JOIN categorie c ON c.id_categorie = o.id_categorie
    ORDER BY o.date_publication DESC')->fetchAll();

entete('Offres');
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <div class="banniere banniere-simple"><h1>Supervision des offres</h1></div>
        <?php if (!$offres): ?>
            <?= vide('Aucune offre publiée', 'Les offres des entreprises apparaîtront ici.') ?>
        <?php endif; ?>

        <div class="cartes-admin">
        <?php foreach ($offres as $o): ?>
        <form method="post" class="bloc">
            <div class="offre-entete" style="gap:14px">
                <?= avatar($o['entreprise'], '', 'grand carre') ?>
                <div style="min-width:0"><h2 style="margin:0"><?= e($o['titre']) ?></h2>
                <p class="discret" style="margin:0"><?= e($o['entreprise']) ?> · <?= e($o['localisation']) ?></p></div>
            </div>
            <div class="badges">
                <?= badge_contrat($o['type_contrat']) ?>
                <span class="etiquette"><?= e($o['categorie']) ?></span>
                <span class="badge <?= $o['est_active'] ? 'ok' : 'neutre' ?>"><i></i><?= $o['est_active'] ? 'Visible' : 'Masquée' ?></span>
            </div>
            <p class="discret" style="margin:0"><?= ico('clock') ?> Date limite : <?= e($o['date_limite']) ?></p>
            <input type="hidden" name="jeton" value="<?= e($_SESSION['jeton']) ?>">
            <input type="hidden" name="id" value="<?= (int) $o['id_offre'] ?>">
            <div class="actions">
                <button type="submit" name="action" value="basculer" class="secondaire petit">
                    <?= ico($o['est_active'] ? 'eye' : 'check') ?> <?= $o['est_active'] ? 'Masquer' : 'Réactiver' ?>
                </button>
                <button type="submit" name="action" value="supprimer" class="danger petit"
                        onclick="return confirm('Supprimer cette offre ?');"><?= ico('trash') ?> Supprimer</button>
            </div>
        </form>
        <?php endforeach; ?>
        </div>
    </main>
</body>
</html>
