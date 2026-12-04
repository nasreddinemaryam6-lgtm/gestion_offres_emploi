<?php
require '../includes/auth.php';
exigerRole('admin');
require '../config/db.php';
require '../includes/app.php';

$cartes = [
    ['Utilisateurs', 'utilisateurs.php', 'SELECT COUNT(*) FROM utilisateur'],
    ['Entreprises en attente', 'entreprises.php', 'SELECT COUNT(*) FROM entreprise WHERE est_validee = 0'],
    ['Offres', 'offres.php', 'SELECT COUNT(*) FROM offre_emploi'],
    ['Catégories', 'categories.php', 'SELECT COUNT(*) FROM categorie'],
];

// Données réelles pour les indicateurs (lecture seule)
$roles = $pdo->query('SELECT role, COUNT(*) FROM utilisateur GROUP BY role')->fetchAll(PDO::FETCH_KEY_PAIR);
$visibles = (int) $pdo->query('SELECT COUNT(*) FROM offre_emploi WHERE est_active = 1')->fetchColumn();
$masquees = (int) $pdo->query('SELECT COUNT(*) FROM offre_emploi WHERE est_active = 0')->fetchColumn();
$totalCand = (int) $pdo->query('SELECT COUNT(*) FROM candidature')->fetchColumn();
$enAttente = $pdo->query(
    'SELECT e.nom, u.email FROM entreprise e JOIN utilisateur u ON u.id_utilisateur = e.id_utilisateur
     WHERE e.est_validee = 0 ORDER BY e.id_entreprise DESC LIMIT 5'
)->fetchAll();
$totalOffres = $visibles + $masquees;
$libRoles = ['candidat' => 'Candidats', 'entreprise' => 'Recruteurs', 'admin' => 'Administrateurs'];
$parts = [];
foreach ($libRoles as $cle => $lib) {
    if (!empty($roles[$cle])) $parts[] = ['label' => $lib, 'valeur' => $roles[$cle]];
}
$icones = ['users', 'building', 'briefcase', 'grid'];
$classes = ['', 'c2', 'c3', 'c4'];

entete('Administration');
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <div class="banniere">
            <div class="ligne-b">
                <div>
                    <span class="pastille-role"><?= ico('shield') ?> Administration</span>
                    <h1>Bonjour <?= e($_SESSION['prenom']) ?> 👋</h1>
                    <p>Voici l'activité de la plateforme.</p>
                </div>
                <?php if ($enAttente): ?><a class="bouton" href="entreprises.php"><?= ico('check') ?> <?= count($enAttente) ?> entreprise(s) à valider</a><?php endif; ?>
            </div>
        </div>

        <div class="grille stats">
            <?php foreach ($cartes as $i => [$titre, $page, $sql]): ?>
                <a class="carte stat" href="<?= $page ?>">
                    <span class="stat-ico <?= $classes[$i] ?>"><?= ico($icones[$i]) ?></span>
                    <div><strong class="chiffre" data-count="<?= (int) $pdo->query($sql)->fetchColumn() ?>">0</strong>
                    <span class="libelle"><?= e($titre) ?></span></div>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="deux">
            <div class="bloc">
                <div class="bloc-titre"><h2><?= ico('users') ?> Répartition des utilisateurs</h2><a href="utilisateurs.php">Gérer</a></div>
                <?= donut($parts, array_sum($roles), 'comptes') ?>
            </div>
            <div class="bloc">
                <div class="bloc-titre"><h2><?= ico('briefcase') ?> Supervision des offres</h2><a href="offres.php">Gérer</a></div>
                <div class="barres">
                    <div class="barre-ligne"><div class="tete"><span>Offres visibles</span><b><?= $visibles ?></b></div>
                        <div class="piste"><span style="--w:<?= $totalOffres ? max(3, round($visibles / $totalOffres * 100)) : 0 ?>%"></span></div></div>
                    <div class="barre-ligne"><div class="tete"><span>Offres masquées</span><b><?= $masquees ?></b></div>
                        <div class="piste"><span style="--w:<?= $totalOffres ? max(3, round($masquees / $totalOffres * 100)) : 0 ?>%"></span></div></div>
                    <div class="barre-ligne"><div class="tete"><span>Candidatures déposées</span><b><?= $totalCand ?></b></div>
                        <div class="piste"><span style="--w:100%"></span></div></div>
                </div>
            </div>
        </div>

        <div class="bloc" style="margin-top:20px">
            <div class="bloc-titre"><h2><?= ico('clock') ?> Entreprises en attente de validation</h2><a href="entreprises.php">Tout voir</a></div>
            <?php if (!$enAttente): ?>
                <p class="discret">Aucune entreprise en attente : tout est à jour.</p>
            <?php else: ?>
                <div class="liste-attente">
                    <?php foreach ($enAttente as $a): ?>
                        <div class="ligne-a"><?= avatar($a['nom'], '', 'carre') ?><div><strong><?= e($a['nom']) ?></strong><small><?= e($a['email']) ?></small></div>
                            <span class="badge attente"><i></i>En attente</span></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
