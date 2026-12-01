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
        <h1>Mes candidatures</h1>

        <?php if (isset($_GET['ok'])): ?>
            <p class="succes">Votre candidature a bien été envoyée.</p>
        <?php endif; ?>

        <?php if (!$candidatures): ?>
            <div class="bloc">
                <p>Vous n'avez pas encore postulé à une offre.</p>
                <a class="bouton" href="<?= APP_BASE ?>accueil.php">Voir les offres</a>
            </div>
        <?php else: ?>
            <div class="tableau">
                <table>
                    <thead>
                        <tr>
                            <th>Offre</th>
                            <th>Entreprise</th>
                            <th>Date</th>
                            <th>Statut</th>
                            <th>Entretien</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($candidatures as $c): ?>
                            <tr>
                                <td><?= e($c['titre']) ?></td>
                                <td><?= e($c['entreprise']) ?></td>
                                <td><?= e(date('d/m/Y', strtotime($c['date_candidature']))) ?></td>
                                <td><span class="etiquette"><?= e($libelles[$c['statut']] ?? $c['statut']) ?></span></td>
                                <td>
                                    <?php if ($c['statut'] === 'entretien_planifie' && $c['date_entretien']): ?>
                                        <?= e(date('d/m/Y à H:i', strtotime($c['date_entretien']))) ?>
                                    <?php else: ?>
                                        <span class="discret">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>