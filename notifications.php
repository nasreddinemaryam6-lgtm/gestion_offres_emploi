<?php
session_start();
require 'config/db.php';
require 'includes/app.php';
require 'includes/notifications.php';

if (!isset($_SESSION['id'])) {
    header('Location: login.php');
    exit;
}
$idUser = (int) $_SESSION['id'];

if (empty($_SESSION['jeton'])) { $_SESSION['jeton'] = bin2hex(random_bytes(32)); }

// Ouvrir une notification : on la marque comme lue puis on va vers la page concernée
if (isset($_GET['ouvrir'])) {
    $stmt = $pdo->prepare('SELECT lien FROM notification WHERE id_notification = ? AND id_utilisateur = ?');
    $stmt->execute([(int) $_GET['ouvrir'], $idUser]);
    $notif = $stmt->fetch();
    if ($notif) {
        $maj = $pdo->prepare('UPDATE notification SET est_lue = 1 WHERE id_notification = ? AND id_utilisateur = ?');
        $maj->execute([(int) $_GET['ouvrir'], $idUser]);
        if (!empty($notif['lien'])) {
            header('Location: ' . APP_BASE . ltrim($notif['lien'], '/'));
            exit;
        }
    }
    header('Location: notifications.php');
    exit;
}

// Actions groupées (formulaire POST protégé par le jeton CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['jeton'], $_POST['jeton'] ?? '')) { die('Requête non valide.'); }
    if (($_POST['action'] ?? '') === 'tout_lire') {
        $pdo->prepare('UPDATE notification SET est_lue = 1 WHERE id_utilisateur = ?')->execute([$idUser]);
    } elseif (($_POST['action'] ?? '') === 'supprimer_lues') {
        $pdo->prepare('DELETE FROM notification WHERE id_utilisateur = ? AND est_lue = 1')->execute([$idUser]);
    }
    header('Location: notifications.php');
    exit;
}

$stmt = $pdo->prepare('SELECT id_notification, type, message, lien, est_lue, date_creation
                       FROM notification WHERE id_utilisateur = ?
                       ORDER BY date_creation DESC, id_notification DESC LIMIT 50');
$stmt->execute([$idUser]);
$notifs = $stmt->fetchAll();
$nonLues = 0;
foreach ($notifs as $n) { if (!$n['est_lue']) $nonLues++; }

$icones = [
    'nouvelle_candidature' => 'users',
    'candidature_statut'   => 'send',
    'entreprise_validee'   => 'check',
    'entreprise_retiree'   => 'x',
    'nouvelle_entreprise'  => 'building',
];

entete('Notifications');
?>
<body>
    <?php include 'includes/nav.php'; ?>
    <main>
        <div class="banniere banniere-simple">
            <div class="ligne-b">
                <h1>Notifications<?= $nonLues ? ' (' . $nonLues . ' non lue' . ($nonLues > 1 ? 's' : '') . ')' : '' ?></h1>
                <?php if ($notifs): ?>
                <form method="post" class="actions" style="margin:0">
                    <input type="hidden" name="jeton" value="<?= e($_SESSION['jeton']) ?>">
                    <?php if ($nonLues): ?>
                        <button type="submit" name="action" value="tout_lire" class="bouton"><?= ico('check') ?> Tout marquer comme lu</button>
                    <?php endif; ?>
                    <button type="submit" name="action" value="supprimer_lues" class="bouton secondaire"><?= ico('trash') ?> Supprimer les lues</button>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!$notifs): ?>
            <?= vide('Aucune notification', 'Vous serez prévenu ici dès qu\'il se passe quelque chose sur votre compte.') ?>
        <?php else: ?>
        <ul class="notif-liste">
            <?php foreach ($notifs as $n): ?>
            <li class="notif<?= $n['est_lue'] ? '' : ' nonlue' ?>">
                <span class="ico-rond"><?= ico($icones[$n['type']] ?? 'bell') ?></span>
                <div class="notif-corps">
                    <p><?= e($n['message']) ?></p>
                    <small><?= e(date('d/m/Y à H:i', strtotime($n['date_creation']))) ?></small>
                </div>
                <?php if (!empty($n['lien']) || !$n['est_lue']): ?>
                    <a class="bouton secondaire notif-voir" href="notifications.php?ouvrir=<?= (int) $n['id_notification'] ?>">
                        <?= !empty($n['lien']) ? 'Voir' : 'Lu' ?>
                    </a>
                <?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </main>
</body>
</html>
