<?php
require '../includes/auth.php';
exigerRole('entreprise');
require '../config/db.php';
require '../includes/app.php';

$requete = $pdo->prepare(
    'SELECT entreprise.est_validee,
            (
                SELECT COUNT(*)
                FROM offre_emploi
                WHERE offre_emploi.id_entreprise = entreprise.id_entreprise
            ) AS nombre_offres
     FROM entreprise
     WHERE entreprise.id_utilisateur = :id_utilisateur'
);
$requete->execute(['id_utilisateur' => $_SESSION['id']]);
$entreprise = $requete->fetch();

$statut = 'Profil entreprise à compléter';
$nombreOffres = 0;

if ($entreprise !== false) {
    $nombreOffres = (int) $entreprise['nombre_offres'];
    $statut = (int) $entreprise['est_validee'] === 1
        ? 'Entreprise validée'
        : 'En attente de validation';
}

entete('Espace entreprise');
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <div class="banniere">
            <h1>Bonjour <?= e($_SESSION['prenom']) ?></h1>
            <p>Espace entreprise</p>
        </div>

        <div class="bloc">
            <p>Statut : <strong><?= e($statut) ?></strong></p>
            <p>Nombre total d’offres : <strong><?= e((string) $nombreOffres) ?></strong></p>
        </div>
    </main>
</body>
</html>