<?php
require '../includes/auth.php';
exigerRole('candidat');
require '../config/db.php';
require '../includes/app.php';

// L'identifiant doit être un entier positif
$idOffre = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

$offre = false;
if ($idOffre !== false) {
    $st = $pdo->prepare(
        'SELECT o.id_offre, o.titre, o.description, o.competences_requises, o.type_contrat,
                o.salaire, o.localisation, o.date_limite, o.date_publication,
                e.id_entreprise, e.nom AS entreprise, e.secteur_activite,
                c.libelle AS categorie
         FROM offre_emploi o
         JOIN entreprise e ON e.id_entreprise = o.id_entreprise
         LEFT JOIN categorie c ON c.id_categorie = o.id_categorie
         WHERE o.id_offre = ? AND o.est_active = 1 AND e.est_validee = 1 AND o.date_limite >= CURDATE()'
    );
    $st->execute([$idOffre]);
    $offre = $st->fetch();
}

if (!$offre) {
    http_response_code(404);
    entete('Offre introuvable');
    ?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <h1>Offre introuvable</h1>
        <p class="erreur">Cette offre n'existe pas ou n'est plus disponible.</p>
        <a href="offres.php" class="bouton secondaire">Retour aux offres</a>
    </main>
</body>
</html>
    <?php
    exit;
}

// Transforme "PHP, MySQL" en liste de compétences
$competences = array_filter(array_map('trim', explode(',', (string) $offre['competences_requises'])), 'strlen');

entete($offre['titre']);
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <h1><?= e($offre['titre']) ?></h1>

        <div class="bloc">
            <p>
                <a href="../entreprise/fiche.php?id=<?= (int) $offre['id_entreprise'] ?>"><?= e($offre['entreprise']) ?></a>
                <?php if (!empty($offre['secteur_activite'])): ?>
                    <span class="discret"> · <?= e($offre['secteur_activite']) ?></span>
                <?php endif; ?>
            </p>

            <p>
                <span class="etiquette"><?= e($offre['type_contrat']) ?></span>
                <?php if (!empty($offre['categorie'])): ?>
                    <span class="etiquette"><?= e($offre['categorie']) ?></span>
                <?php endif; ?>
            </p>

            <p><strong>Localisation :</strong> <?= e($offre['localisation']) ?></p>
            <p><strong>Salaire :</strong>
                <?= $offre['salaire'] !== null ? e(number_format((float) $offre['salaire'], 0, ',', ' ')) : 'Non précisé' ?>
            </p>
            <p><strong>Date de publication :</strong> <?= e(date('d/m/Y', strtotime($offre['date_publication']))) ?></p>
            <p><strong>Date limite :</strong> <?= e(date('d/m/Y', strtotime($offre['date_limite']))) ?></p>
        </div>

        <div class="bloc">
            <h2>Description</h2>
            <p><?= nl2br(e($offre['description'])) ?></p>

            <h2>Compétences requises</h2>
            <?php if ($competences): ?>
                <p>
                    <?php foreach ($competences as $competence): ?>
                        <span class="etiquette"><?= e($competence) ?></span>
                    <?php endforeach; ?>
                </p>
            <?php else: ?>
                <p class="discret">Non précisées.</p>
            <?php endif; ?>
        </div>

        <p>
            <a href="postuler.php?id=<?= (int) $offre['id_offre'] ?>" class="bouton">Postuler</a>
            <a href="offres.php" class="bouton secondaire">Retour aux offres</a>
        </p>
    </main>
</body>
</html>