<?php
require '../includes/auth.php';
exigerRole('candidat');
require '../config/db.php';
require '../includes/app.php';

// État du profil : 5 éléments, chacun rempli vaut 20 %
$st = $pdo->prepare('SELECT photo, cv, competences, experience, formation FROM profil_candidat WHERE id_utilisateur = ?');
$st->execute([$_SESSION['id']]);
$profil = $st->fetch() ?: [];

$elements = ['photo', 'cv', 'competences', 'experience', 'formation'];
$remplis = 0;
foreach ($elements as $element) {
    if (trim((string) ($profil[$element] ?? '')) !== '') {
        $remplis++;
    }
}
$pourcentage = (int) round($remplis / count($elements) * 100);

// Dernières offres visibles par les candidats
$st = $pdo->prepare(
    'SELECT o.id_offre, o.titre, o.type_contrat, o.localisation, o.date_limite, e.nom AS entreprise
     FROM offre_emploi o
     JOIN entreprise e ON e.id_entreprise = o.id_entreprise
     WHERE o.est_active = 1 AND e.est_validee = 1 AND o.date_limite >= CURDATE()
     ORDER BY o.date_publication DESC, o.id_offre DESC
     LIMIT 3'
);
$st->execute();
$offres = $st->fetchAll();

entete('Espace candidat');
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <div class="banniere">
            <h1>Bonjour <?= e($_SESSION['prenom']) ?></h1>
            <p>Espace candidat</p>
        </div>

        <div class="cartes">
            <div class="carte">
                <strong class="chiffre"><?= $pourcentage ?> %</strong>
                Profil complété
                <p>
                    <a href="profil.php" class="bouton">
                        <?= $pourcentage < 100 ? 'Compléter mon profil' : 'Modifier mon profil' ?>
                    </a>
                </p>
            </div>
        </div>

        <h2>Dernières offres</h2>
        <?php if (!$offres): ?>
            <p class="discret">Aucune offre disponible pour le moment.</p>
        <?php else: ?>
            <div class="cartes">
                <?php foreach ($offres as $o): ?>
                    <div class="carte">
                        <h2><?= e($o['titre']) ?></h2>
                        <p><?= e($o['entreprise']) ?></p>
                        <p class="discret"><?= e($o['localisation']) ?> · Date limite : <?= e(date('d/m/Y', strtotime($o['date_limite']))) ?></p>
                        <p><span class="etiquette"><?= e($o['type_contrat']) ?></span></p>
                        <a href="offre.php?id=<?= (int) $o['id_offre'] ?>" class="bouton">Voir l'offre</a>
                    </div>
                <?php endforeach; ?>
            </div>
            <p><a href="offres.php" class="bouton secondaire">Voir toutes les offres</a></p>
        <?php endif; ?>
    </main>
</body>
</html>