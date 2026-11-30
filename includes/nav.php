<?php
require_once __DIR__ . '/app.php';

function lien($chemin, $texte) {
    $actif = $_SERVER['SCRIPT_NAME'] === APP_BASE . $chemin ? ' class="actif"' : '';
    echo '<a' . $actif . ' href="' . APP_BASE . $chemin . '">' . e($texte) . '</a>';
}
?>
<nav class="menu">
    <?php logo(); ?>
    <?php
    $role = $_SESSION['role'] ?? '';
    if ($role === 'admin') {
        lien('admin/index.php', 'Tableau de bord');
        lien('admin/utilisateurs.php', 'Utilisateurs');
        lien('admin/entreprises.php', 'Entreprises');
        lien('admin/offres.php', 'Offres');
        lien('admin/categories.php', 'Catégories');
    } elseif ($role === 'candidat') {
        lien('candidat/index.php', 'Mon espace');
        lien('candidat/profil.php', 'Profil candidat');
        lien('candidat/offres.php', 'Offres d\'emploi');
        lien('candidat/candidatures.php', 'Mes candidatures');
    } elseif ($role === 'entreprise') {
        lien('entreprise/index.php', 'Mon espace');
        lien('entreprise/profil.php', 'Mon entreprise');
        lien('entreprise/offres.php', 'Mes offres');
        lien('entreprise/candidatures.php', 'Candidatures reçues');
    }
    ?>
    <div class="bas">
        <?php lien('profil.php', 'Mon profil'); ?>
        <?php lien('logout.php', 'Déconnexion'); ?>
    </div>
</nav>
