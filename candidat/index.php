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

// Statistiques réelles du candidat (lecture seule)
$st = $pdo->prepare(
    'SELECT c.statut, COUNT(*) AS nb
     FROM candidature c JOIN profil_candidat p ON p.id_candidat = c.id_candidat
     WHERE p.id_utilisateur = ? GROUP BY c.statut'
);
$st->execute([$_SESSION['id']]);
$parStatut = $st->fetchAll(PDO::FETCH_KEY_PAIR);
$totalCand = array_sum($parStatut);
$enCours = ($parStatut['envoyee'] ?? 0) + ($parStatut['en_examen'] ?? 0) + ($parStatut['preselectionnee'] ?? 0);

$st = $pdo->prepare(
    'SELECT c.statut, c.date_entretien, o.titre, e.nom AS entreprise
     FROM candidature c
     JOIN profil_candidat p ON p.id_candidat = c.id_candidat
     JOIN offre_emploi o ON o.id_offre = c.id_offre
     JOIN entreprise e ON e.id_entreprise = o.id_entreprise
     WHERE p.id_utilisateur = ? ORDER BY c.date_candidature DESC LIMIT 1'
);
$st->execute([$_SESSION['id']]);
$derniere = $st->fetch();

$parts = [];
foreach (STATUTS_TITRE as $cle => $titre) {
    if (!empty($parStatut[$cle])) $parts[] = ['label' => $titre, 'valeur' => $parStatut[$cle]];
}

entete('Espace candidat');
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <div class="banniere">
            <div class="ligne-b">
                <div>
                    <span class="pastille-role"><?= ico('user') ?> Espace candidat</span>
                    <h1>Bonjour <?= e($_SESSION['prenom']) ?> 👋</h1>
                    <p>Voici où en est votre recherche. Complétez votre profil pour être repéré plus vite.</p>
                </div>
                <a class="bouton" href="offres.php"><?= ico('search') ?> Explorer les offres</a>
            </div>
        </div>

        <div class="grille stats">
            <a class="carte stat" href="candidatures.php"><span class="stat-ico"><?= ico('send') ?></span><div><strong class="chiffre" data-count="<?= (int) $totalCand ?>">0</strong><span class="libelle">Candidatures</span></div></a>
            <a class="carte stat" href="candidatures.php"><span class="stat-ico c2"><?= ico('clock') ?></span><div><strong class="chiffre" data-count="<?= (int) $enCours ?>">0</strong><span class="libelle">En cours</span></div></a>
            <a class="carte stat" href="candidatures.php"><span class="stat-ico c3"><?= ico('calendar') ?></span><div><strong class="chiffre" data-count="<?= (int) ($parStatut['entretien_planifie'] ?? 0) ?>">0</strong><span class="libelle">Entretiens</span></div></a>
            <a class="carte stat" href="candidatures.php"><span class="stat-ico c4"><?= ico('check') ?></span><div><strong class="chiffre" data-count="<?= (int) ($parStatut['acceptee'] ?? 0) ?>">0</strong><span class="libelle">Acceptées</span></div></a>
        </div>

        <div class="deux">
            <div class="bloc">
                <div class="bloc-titre"><h2><?= ico('user') ?> Mon profil</h2></div>
                <div class="donut">
                    <?= anneau($pourcentage) ?>
                    <div style="flex:1;min-width:200px">
                        <p><strong>Profil complété</strong></p>
                        <p class="discret">Photo, CV, compétences, expérience et formation : chaque élément compte pour 20 %.</p>
                        <a href="profil.php" class="bouton">
                            <?= $pourcentage < 100 ? 'Compléter mon profil' : 'Modifier mon profil' ?>
                        </a>
                    </div>
                </div>
            </div>
            <div class="bloc">
                <div class="bloc-titre"><h2><?= ico('chart') ?> Mes candidatures</h2></div>
                <?php if ($parts): ?>
                    <?= donut($parts, $totalCand, 'au total') ?>
                <?php else: ?>
                    <p class="discret">Vos statistiques apparaîtront dès votre première candidature.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($derniere): ?>
        <div class="bloc" style="margin-top:20px">
            <div class="bloc-titre"><h2><?= ico('send') ?> Ma dernière candidature</h2><a href="candidatures.php">Tout voir</a></div>
            <p style="margin-bottom:18px"><strong><?= e($derniere['titre']) ?></strong> <span class="discret">· <?= e($derniere['entreprise']) ?></span></p>
            <?= suivi($derniere['statut'], $derniere['date_entretien']) ?>
        </div>
        <?php endif; ?>

        <div class="bloc">
            <div class="bloc-titre"><h2><?= ico('heart') ?> Offres sauvegardées <span class="pastille-nb" id="favoris-nb">0</span></h2></div>
            <div id="favoris-liste"></div>
            <p class="discret" id="favoris-vide">Touchez le cœur d'une offre pour la retrouver ici. Ces favoris sont enregistrés sur cet appareil.</p>
        </div>

        <div class="section-titre">
            <div><h2>Dernières offres</h2><p>Les opportunités les plus récentes.</p></div>
            <a href="offres.php">Voir toutes les offres <?= ico('arrow') ?></a>
        </div>
        <?php if (!$offres): ?>
            <?= vide('Aucune offre disponible', 'Revenez bientôt : de nouvelles offres sont publiées régulièrement.') ?>
        <?php else: ?>
            <div class="grille">
                <?php foreach ($offres as $o): ?>
                    <article class="carte offre-carte">
                        <div class="tete">
                            <?= avatar($o['entreprise'], '', 'grand carre') ?>
                            <div class="txt">
                                <h3><a href="offre.php?id=<?= (int) $o['id_offre'] ?>"><?= e($o['titre']) ?></a></h3>
                                <p class="societe"><?= e($o['entreprise']) ?></p>
                            </div>
                            <button type="button" class="fav" data-id="<?= (int) $o['id_offre'] ?>" data-titre="<?= e($o['titre']) ?>" data-societe="<?= e($o['entreprise']) ?>" data-url="<?= e(APP_BASE . 'candidat/offre.php?id=' . (int) $o['id_offre']) ?>"><?= ico('heart') ?></button>
                        </div>
                        <div class="meta">
                            <span><?= ico('pin') ?><?= e($o['localisation']) ?></span>
                            <span><?= ico('clock') ?>Date limite : <?= e(date('d/m/Y', strtotime($o['date_limite']))) ?></span>
                        </div>
                        <div class="pied"><?= badge_contrat($o['type_contrat']) ?><span class="aller">Voir l'offre <?= ico('arrow') ?></span></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
