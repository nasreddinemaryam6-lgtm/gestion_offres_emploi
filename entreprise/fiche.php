<?php
session_start();
require '../includes/app.php';

if (empty($_SESSION['id'])) {
    header('Location: ' . APP_BASE . 'login.php');
    exit;
}

require '../config/db.php';

$idEntreprise = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$entreprise = false;
$offres = [];
$siteWeb = '';

if ($idEntreprise) {
    $requete = $pdo->prepare(
        'SELECT nom, logo, description, adresse, site_web, secteur_activite
         FROM entreprise
         WHERE id_entreprise = :id_entreprise'
    );
    $requete->execute(['id_entreprise' => $idEntreprise]);
    $entreprise = $requete->fetch();
}

if ($entreprise === false) {
    http_response_code(404);
} else {
    $url = (string) $entreprise['site_web'];
    $protocole = strtolower((string) parse_url($url, PHP_URL_SCHEME));

    if (filter_var($url, FILTER_VALIDATE_URL)
        && in_array($protocole, ['http', 'https'], true)) {
        $siteWeb = $url;
    }

    $requete = $pdo->prepare(
        'SELECT o.id_offre, o.titre, o.type_contrat, o.localisation, o.date_limite
         FROM offre_emploi AS o
         INNER JOIN entreprise AS en ON en.id_entreprise = o.id_entreprise
         WHERE o.id_entreprise = :id_entreprise
           AND o.est_active = 1
           AND en.est_validee = 1
           AND o.date_limite >= CURDATE()
         ORDER BY o.date_publication DESC, o.id_offre DESC'
    );
    $requete->execute(['id_entreprise' => $idEntreprise]);
    $offres = $requete->fetchAll();
}

entete('Fiche entreprise');
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <?php if ($entreprise === false): ?>
            <h1>Entreprise introuvable</h1>
            <p class="bloc">Vérifie le lien de la fiche.</p>
        <?php else: ?>
            <div class="banniere">
                <h1><?= e($entreprise['nom']) ?></h1>
            </div>

            <div class="bloc">
                <?php if (!empty($entreprise['logo'])): ?>
                    <p>
                        <img src="<?= e(APP_BASE . $entreprise['logo']) ?>"
                             alt="Logo de <?= e($entreprise['nom']) ?>" width="100">
                    </p>
                <?php endif; ?>

                <?php if (!empty($entreprise['secteur_activite'])): ?>
                    <p>Secteur : <?= e($entreprise['secteur_activite']) ?></p>
                <?php endif; ?>

                <?php if (!empty($entreprise['adresse'])): ?>
                    <p>Adresse : <?= e($entreprise['adresse']) ?></p>
                <?php endif; ?>

                <?php if (!empty($entreprise['description'])): ?>
                    <p><?= nl2br(e($entreprise['description'])) ?></p>
                <?php endif; ?>

                <?php if ($siteWeb !== ''): ?>
                    <p><a href="<?= e($siteWeb) ?>">Visiter le site web</a></p>
                <?php endif; ?>
            </div>

            <h2>Offres publiées</h2>

            <?php if (!$offres): ?>
                <p class="bloc discret">Aucune offre publiée actuellement.</p>
            <?php else: ?>
                <div class="cartes">
                    <?php foreach ($offres as $offre): ?>
                        <article class="carte">
                            <h3><?= e($offre['titre']) ?></h3>
                            <p><?= e($offre['type_contrat']) ?> · <?= e($offre['localisation']) ?></p>
                            <p>Date limite : <?= e($offre['date_limite']) ?></p>
                            <a class="bouton"
                               href="<?= e(APP_BASE . 'candidat/offre.php?id=' . $offre['id_offre']) ?>">
                                Voir l’offre
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>