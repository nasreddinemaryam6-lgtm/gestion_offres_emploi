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

entete('Administration');
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <div class="banniere">
            <h1>Bonjour <?= e($_SESSION['prenom']) ?></h1>
            <p>Voici l'activité de la plateforme.</p>
        </div>
        <div class="cartes">
            <?php foreach ($cartes as [$titre, $page, $sql]): ?>
                <a class="carte" href="<?= $page ?>">
                    <strong class="chiffre"><?= (int) $pdo->query($sql)->fetchColumn() ?></strong>
                    <?= e($titre) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </main>
</body>
</html>
