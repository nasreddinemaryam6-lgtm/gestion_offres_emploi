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

// Statistiques réelles du recruteur (lecture seule)
$st = $pdo->prepare(
    'SELECT c.statut, COUNT(*) FROM candidature c
     JOIN offre_emploi o ON o.id_offre = c.id_offre
     JOIN entreprise e ON e.id_entreprise = o.id_entreprise
     WHERE e.id_utilisateur = ? GROUP BY c.statut'
);
$st->execute([$_SESSION['id']]);
$parStatut = $st->fetchAll(PDO::FETCH_KEY_PAIR);
$totalCand = array_sum($parStatut);

$st = $pdo->prepare(
    'SELECT COUNT(*) FROM offre_emploi o JOIN entreprise e ON e.id_entreprise = o.id_entreprise
     WHERE e.id_utilisateur = ? AND o.est_active = 1 AND o.date_limite >= CURDATE()'
);
$st->execute([$_SESSION['id']]);
$offresActives = (int) $st->fetchColumn();

$st = $pdo->prepare(
    'SELECT o.id_offre, o.titre, COUNT(c.id_candidature) AS nb
     FROM offre_emploi o JOIN entreprise e ON e.id_entreprise = o.id_entreprise
     LEFT JOIN candidature c ON c.id_offre = o.id_offre
     WHERE e.id_utilisateur = ? GROUP BY o.id_offre, o.titre ORDER BY nb DESC, o.titre LIMIT 5'
);
$st->execute([$_SESSION['id']]);
$topOffres = $st->fetchAll();
$maxNb = max(1, ...array_map(fn($r) => (int) $r['nb'], $topOffres ?: [['nb' => 1]]));

$parts = [];
foreach (STATUTS_TITRE as $cle => $titre) {
    if (!empty($parStatut[$cle])) $parts[] = ['label' => $titre, 'valeur' => $parStatut[$cle]];
}
$validee = $entreprise !== false && (int) $entreprise['est_validee'] === 1;

entete('Espace entreprise');
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <div class="banniere">
            <div class="ligne-b">
                <div>
                    <span class="pastille-role"><?= ico('building') ?> Espace recruteur</span>
                    <h1>Bonjour <?= e($_SESSION['prenom']) ?> 👋</h1>
                    <p>Pilotez vos offres et suivez les candidatures reçues.</p>
                </div>
                <?php if ($validee): ?>
                    <a class="bouton" href="offre_form.php"><?= ico('plus') ?> Nouvelle offre</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="grille stats">
            <div class="carte stat"><span class="stat-ico"><?= ico('shield') ?></span><div>
                <strong class="chiffre" style="font-size:19px;line-height:1.3"><?= e($statut) ?></strong><span class="libelle">Statut</span></div></div>
            <a class="carte stat" href="offres.php"><span class="stat-ico c2"><?= ico('briefcase') ?></span><div><strong class="chiffre" data-count="<?= $nombreOffres ?>">0</strong><span class="libelle">Offres au total</span></div></a>
            <a class="carte stat" href="offres.php"><span class="stat-ico c3"><?= ico('bolt') ?></span><div><strong class="chiffre" data-count="<?= $offresActives ?>">0</strong><span class="libelle">Offres actives</span></div></a>
            <a class="carte stat" href="candidatures.php"><span class="stat-ico c4"><?= ico('users') ?></span><div><strong class="chiffre" data-count="<?= (int) $totalCand ?>">0</strong><span class="libelle">Candidatures reçues</span></div></a>
        </div>

        <?php if ($entreprise === false): ?>
            <div class="bloc">
                <h2><?= ico('building') ?> Complétez votre profil</h2>
                <p>Renseignez les informations de votre entreprise pour pouvoir publier des offres.</p>
                <a class="bouton" href="profil.php">Compléter le profil</a>
            </div>
        <?php elseif (!$validee): ?>
            <div class="bloc">
                <h2><?= ico('clock') ?> Validation en cours</h2>
                <p>Votre entreprise est en attente de validation par l'administration. Vous pourrez publier des offres dès qu'elle sera validée.</p>
            </div>
        <?php endif; ?>

        <div class="deux">
            <div class="bloc">
                <div class="bloc-titre"><h2><?= ico('chart') ?> Candidatures par statut</h2><a href="candidatures.php">Voir</a></div>
                <?php if ($parts): ?>
                    <?= donut($parts, $totalCand, 'candidatures') ?>
                <?php else: ?>
                    <p class="discret">Aucune candidature reçue pour le moment.</p>
                <?php endif; ?>
            </div>
            <div class="bloc">
                <div class="bloc-titre"><h2><?= ico('briefcase') ?> Offres les plus suivies</h2></div>
                <?php if ($topOffres): ?>
                    <div class="barres">
                        <?php foreach ($topOffres as $t): ?>
                            <div class="barre-ligne">
                                <div class="tete"><span><?= e($t['titre']) ?></span><b><?= (int) $t['nb'] ?></b></div>
                                <div class="piste"><span style="--w:<?= max(4, round($t['nb'] / $maxNb * 100)) ?>%"></span></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="discret">Publiez une offre pour voir ses statistiques.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>
