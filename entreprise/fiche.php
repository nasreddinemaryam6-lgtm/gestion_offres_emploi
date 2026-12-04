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
            <?= vide('Entreprise introuvable', 'Vérifie le lien de la fiche.') ?>
        <?php else: ?>
            <div class="banniere">
                <div class="profil-entete">
                    <?php if (!empty($entreprise['logo'])): ?>
                        <img class="logo-societe" src="<?= e(APP_BASE . $entreprise['logo']) ?>" alt="Logo de <?= e($entreprise['nom']) ?>">
                    <?php else: ?>
                        <?= avatar($entreprise['nom'], '', 'grand carre') ?>
                    <?php endif; ?>
                    <div>
                        <h1 style="margin-bottom:4px"><?= e($entreprise['nom']) ?></h1>
                        <?php if (!empty($entreprise['secteur_activite'])): ?>
                            <p><?= e($entreprise['secteur_activite']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="bloc">
                <div class="liste-info">
                    <?php if (!empty($entreprise['adresse'])): ?>
                        <div><strong class="lbl">Adresse</strong><span class="val"><?= ico('pin') ?> <?= e($entreprise['adresse']) ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($entreprise['description'])): ?>
                        <div><strong class="lbl">À propos</strong><span class="val texte-riche"><?= nl2br(e($entreprise['description'])) ?></span></div>
                    <?php endif; ?>
                </div>
                <?php if ($siteWeb !== ''): ?>
                    <p style="margin:16px 0 0"><a class="bouton secondaire" href="<?= e($siteWeb) ?>"><?= ico('link') ?> Visiter le site web</a></p>
                <?php endif; ?>
            </div>

            <div class="section-titre"><h2>Offres publiées</h2></div>

            <?php if (!$offres): ?>
                <?= vide('Aucune offre publiée', 'Cette entreprise n\'a pas d\'offre ouverte actuellement.') ?>
            <?php else: ?>
                <div class="grille">
                    <?php foreach ($offres as $offre): ?>
                        <article class="carte offre-carte">
                            <div class="tete"><div class="txt"><h3><a href="<?= e(APP_BASE . 'candidat/offre.php?id=' . $offre['id_offre']) ?>"><?= e($offre['titre']) ?></a></h3></div></div>
                            <div class="meta">
                                <span><?= ico('pin') ?><?= e($offre['localisation']) ?></span>
                                <span><?= ico('clock') ?>Date limite : <?= e($offre['date_limite']) ?></span>
                            </div>
                            <div class="pied"><?= badge_contrat($offre['type_contrat']) ?><span class="aller">Voir l’offre <?= ico('arrow') ?></span></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>
