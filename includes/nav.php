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
    } elseif ($role !== '') {
        // Les pages des autres modules s'ajoutent ici
        lien($role . '/index.php', 'Mon espace');
    }
    ?>
    <div class="bas">
        <?php lien('profil.php', 'Mon profil'); ?>
        <?php lien('logout.php', 'Déconnexion'); ?>
    </div>
</nav>
