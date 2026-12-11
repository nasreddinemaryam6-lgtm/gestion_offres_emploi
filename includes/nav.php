<?php
require_once __DIR__ . '/app.php';

function lien($chemin, $texte, $icone = 'grid', $badge = 0) {
    $actif = $_SERVER['SCRIPT_NAME'] === APP_BASE . $chemin ? ' class="actif" aria-current="page"' : '';
    echo '<a' . $actif . ' href="' . APP_BASE . $chemin . '">' . ico($icone) . '<span>' . e($texte) . '</span>'
       . ($badge > 0 ? '<em class="nav-badge" aria-label="' . (int) $badge . ' non lues">' . ($badge > 99 ? '99+' : (int) $badge) . '</em>' : '')
       . '</a>';
}

$role = $_SESSION['role'] ?? '';

// Nombre de notifications non lues (pour la cloche)
require_once __DIR__ . '/notifications.php';
$nbNotifs = 0;
if (isset($pdo) && isset($_SESSION['id'])) {
    $nbNotifs = compterNotifications($pdo, $_SESSION['id']);
}
// Photo du candidat (si elle existe) pour l'avatar du menu
$photoMenu = null;
if ($role === 'candidat' && isset($pdo) && isset($_SESSION['id'])) {
    $st = $pdo->prepare('SELECT photo FROM profil_candidat WHERE id_utilisateur = ?');
    $st->execute([$_SESSION['id']]);
    $photoMenu = $st->fetchColumn() ?: null;
}

$roleLibelle = ['admin' => 'Administrateur', 'candidat' => 'Candidat', 'entreprise' => 'Recruteur'][$role] ?? '';
?>
<nav class="menu" aria-label="Navigation principale">
    <?php logo(); ?>
    <div class="menu-role"><?= e($roleLibelle) ?></div>
    <div class="menu-liens">
    <?php
    if ($role === 'admin') {
        lien('admin/index.php', 'Tableau de bord', 'home');
        lien('admin/utilisateurs.php', 'Utilisateurs', 'users');
        lien('admin/entreprises.php', 'Entreprises', 'building');
        lien('admin/offres.php', 'Offres', 'briefcase');
        lien('admin/categories.php', 'Catégories', 'grid');
    } elseif ($role === 'candidat') {
        lien('candidat/index.php', 'Mon espace', 'home');
        lien('candidat/profil.php', 'Profil candidat', 'user');
        lien('candidat/offres.php', 'Offres d\'emploi', 'search');
        lien('candidat/candidatures.php', 'Mes candidatures', 'send');
    } elseif ($role === 'entreprise') {
        lien('entreprise/index.php', 'Mon espace', 'home');
        lien('entreprise/profil.php', 'Mon entreprise', 'building');
        lien('entreprise/offres.php', 'Mes offres', 'briefcase');
        lien('entreprise/candidatures.php', 'Candidatures reçues', 'users');
    }
    if ($role !== '') {
        lien('notifications.php', 'Notifications', 'bell', $nbNotifs);
    }
    ?>
    </div>
    <div class="bas">
        <a class="profil-chip<?= $_SERVER['SCRIPT_NAME'] === APP_BASE . 'profil.php' ? ' actif' : '' ?>" href="<?= APP_BASE ?>profil.php">
            <?php if ($photoMenu): ?>
                <img class="avatar" style="object-fit:cover" src="<?= e(APP_BASE . $photoMenu) ?>" alt="">
            <?php else: ?>
                <?= avatar($_SESSION['prenom'] ?? '') ?>
            <?php endif; ?>
            <span><b><?= e($_SESSION['prenom'] ?? '') ?></b><small>Mon profil</small></span>
        </a>
        <a class="deconnexion" href="<?= APP_BASE ?>logout.php"><?= ico('logout') ?><span>Déconnexion</span></a>
    </div>
</nav>
<div class="toasts" aria-live="polite"></div>
