<?php
require '../includes/auth.php';
exigerRole('candidat');
require '../config/db.php';
require '../includes/app.php';

// Libellés affichés pour chaque statut
$libelles = [
    'envoyee'            => 'envoyée',
    'en_examen'          => 'en cours d\'examen',
    'preselectionnee'    => 'présélectionnée',
    'entretien_planifie' => 'entretien planifié',
    'acceptee'           => 'acceptée',
    'refusee'            => 'refusée',
];

// Uniquement les candidatures du candidat connecté
$stmt = $pdo->prepare(
    'SELECT c.id_candidature, c.date_candidature, c.statut, c.date_entretien,
            o.id_offre, o.titre, e.nom AS entreprise
     FROM candidature c
     JOIN profil_candidat p ON p.id_candidat = c.id_candidat
     JOIN offre_emploi o    ON o.id_offre = c.id_offre
     JOIN entreprise e      ON e.id_entreprise = o.id_entreprise
     WHERE p.id_utilisateur = ?
     ORDER BY c.date_candidature DESC'
);
$stmt->execute([$_SESSION['id']]);
$candidatures = $stmt->fetchAll();

entete('Mes candidatures');
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <div class="banniere banniere-simple"><h1>Mes candidatures</h1></div>

        <?php if (isset($_GET['ok'])): ?>
            <p class="succes">Votre candidature a bien été envoyée.</p>
        <?php endif; ?>

        <?php if (!$candidatures): ?>
            <?= vide('Vous n\'avez pas encore postulé', 'Parcourez les offres et envoyez votre première candidature : vous pourrez ensuite suivre chaque étape ici.', APP_BASE . 'accueil.php', 'Voir les offres') ?>
        <?php else: ?>
            <?php foreach ($candidatures as $c): ?>
                <article class="bloc candidature">
                    <div class="candidature-tete">
                        <?= avatar($c['entreprise'], '', 'grand carre') ?>
                        <div class="infos">
                            <h3><a href="offre.php?id=<?= (int) $c['id_offre'] ?>" style="color:inherit"><?= e($c['titre']) ?></a></h3>
                            <p><?= e($c['entreprise']) ?> · postulé le <?= e(date('d/m/Y', strtotime($c['date_candidature']))) ?></p>
                        </div>
                        <?php if ($c['statut'] === 'entretien_planifie' && $c['date_entretien']): ?>
                            <span class="entretien-note"><?= ico('calendar') ?> Entretien le <?= e(date('d/m/Y à H:i', strtotime($c['date_entretien']))) ?></span>
                        <?php endif; ?>
                        <?= badge_statut($c['statut'], $libelles[$c['statut']] ?? $c['statut']) ?>
                    </div>
                    <?= suivi($c['statut'], $c['date_entretien']) ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</body>
</html>
