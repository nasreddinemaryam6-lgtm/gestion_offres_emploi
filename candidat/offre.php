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
        <?= vide('Offre introuvable', 'Cette offre n\'existe pas ou n\'est plus disponible.', 'offres.php', 'Retour aux offres') ?>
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
        <a class="retour-lien" href="offres.php"><?= ico('back') ?> Retour aux offres</a>

        <div class="bloc">
            <div class="offre-entete">
                <?= avatar($offre['entreprise'], '', 'grand carre') ?>
                <div style="flex:1;min-width:220px">
                    <h1><?= e($offre['titre']) ?></h1>
                    <p class="societe">
                        <a href="../entreprise/fiche.php?id=<?= (int) $offre['id_entreprise'] ?>"><?= e($offre['entreprise']) ?></a>
                        <?php if (!empty($offre['secteur_activite'])): ?>
                            <span class="discret">· <?= e($offre['secteur_activite']) ?></span>
                        <?php endif; ?>
                        <?= badge_contrat($offre['type_contrat']) ?>
                        <?php if (!empty($offre['categorie'])): ?>
                            <span class="etiquette"><?= e($offre['categorie']) ?></span>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            <div class="infos-cles">
                <div class="info-cle"><?= ico('pin') ?><div><small>Localisation</small><strong><?= e($offre['localisation']) ?></strong></div></div>
                <div class="info-cle"><?= ico('wallet') ?><div><small>Salaire</small><strong><?= $offre['salaire'] !== null ? e(number_format((float) $offre['salaire'], 0, ',', ' ')) : 'Non précisé' ?></strong></div></div>
                <div class="info-cle"><?= ico('calendar') ?><div><small>Publiée le</small><strong><?= e(date('d/m/Y', strtotime($offre['date_publication']))) ?></strong></div></div>
                <div class="info-cle"><?= ico('clock') ?><div><small>Date limite</small><strong><?= e(date('d/m/Y', strtotime($offre['date_limite']))) ?></strong></div></div>
            </div>
        </div>

        <div class="offre-corps">
            <div>
                <div class="bloc">
                    <h2><?= ico('file') ?> Description</h2>
                    <p class="texte-riche"><?= nl2br(e($offre['description'])) ?></p>
                </div>
                <div class="bloc">
                    <h2><?= ico('bolt') ?> Compétences requises</h2>
                    <?php if ($competences): ?>
                        <div class="competences">
                            <?php foreach ($competences as $competence): ?>
                                <span class="etiquette comp"><?= e($competence) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="discret">Non précisées.</p>
                    <?php endif; ?>
                </div>
            </div>
            <aside class="bloc lateral-sticky">
                <a href="postuler.php?id=<?= (int) $offre['id_offre'] ?>" class="bouton"><?= ico('send') ?> Postuler</a>
                <button type="button" class="fav large" data-id="<?= (int) $offre['id_offre'] ?>" data-titre="<?= e($offre['titre']) ?>" data-societe="<?= e($offre['entreprise']) ?>" data-url="<?= e(APP_BASE . 'candidat/offre.php?id=' . (int) $offre['id_offre']) ?>"><?= ico('heart') ?> Sauvegarder</button>
                <a href="offres.php" class="bouton secondaire" style="margin-top:10px"><?= ico('back') ?> Retour aux offres</a>
            </aside>
        </div>
    </main>
</body>
</html>
