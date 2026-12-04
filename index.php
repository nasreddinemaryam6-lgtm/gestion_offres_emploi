<?php
session_start();
require 'config/db.php';
require 'includes/app.php';

// Déjà connectée : aller directement à son espace
if (isset($_SESSION['id'])) {
    header('Location: accueil.php');
    exit;
}

/* Données réelles affichées sur la page d'accueil (lecture seule) */
$visible = "o.est_active = 1 AND e.est_validee = 1 AND o.date_limite >= CURDATE()";

$nbOffres = (int) $pdo->query("SELECT COUNT(*) FROM offre_emploi o JOIN entreprise e ON e.id_entreprise = o.id_entreprise WHERE $visible")->fetchColumn();
$nbEntreprises = (int) $pdo->query('SELECT COUNT(*) FROM entreprise WHERE est_validee = 1')->fetchColumn();
$nbCandidats = (int) $pdo->query("SELECT COUNT(*) FROM utilisateur WHERE role = 'candidat'")->fetchColumn();
$nbCategories = (int) $pdo->query('SELECT COUNT(*) FROM categorie')->fetchColumn();

$categories = $pdo->query(
    "SELECT c.libelle, COUNT(o.id_offre) AS nb
     FROM categorie c
     LEFT JOIN offre_emploi o ON o.id_categorie = c.id_categorie AND o.est_active = 1 AND o.date_limite >= CURDATE()
          AND EXISTS (SELECT 1 FROM entreprise e WHERE e.id_entreprise = o.id_entreprise AND e.est_validee = 1)
     GROUP BY c.id_categorie, c.libelle
     ORDER BY nb DESC, c.libelle
     LIMIT 7"
)->fetchAll();

$offres = $pdo->query(
    "SELECT o.id_offre, o.titre, o.type_contrat, o.localisation, o.date_limite, e.nom AS entreprise, e.logo
     FROM offre_emploi o JOIN entreprise e ON e.id_entreprise = o.id_entreprise
     WHERE $visible
     ORDER BY o.date_publication DESC, o.id_offre DESC LIMIT 6"
)->fetchAll();

$entreprises = $pdo->query(
    "SELECT e.id_entreprise, e.nom, e.logo, e.secteur_activite,
            (SELECT COUNT(*) FROM offre_emploi o WHERE o.id_entreprise = e.id_entreprise AND o.est_active = 1 AND o.date_limite >= CURDATE()) AS nb
     FROM entreprise e WHERE e.est_validee = 1
     ORDER BY nb DESC, e.nom LIMIT 4"
)->fetchAll();

entete('Trouvez votre prochain emploi');
?>
<body>
    <header class="barre">
        <?php logo(); ?>
        <nav aria-label="Navigation du site">
            <a class="lien" href="#categories">Catégories</a>
            <a class="lien" href="#offres">Offres</a>
            <a class="lien" href="#fonctionnement">Fonctionnement</a>
            <a class="lien" href="#entreprises">Entreprises</a>
            <a class="bouton secondaire petit" href="login.php">Connexion</a>
            <a class="bouton petit" href="register.php">S'inscrire</a>
        </nav>
    </header>

    <div class="conteneur">
        <section class="hero">
            <div class="texte">
                <span class="surtitre"><i><?= ico('sparkle') ?></i> La plateforme qui rapproche talents et entreprises</span>
                <h1>Votre avenir <em>professionnel</em> se dessine ici</h1>
                <p class="accroche">Parcourez les offres, postulez en quelques clics et suivez chaque étape de vos candidatures. Les recruteurs, eux, publient et sélectionnent les meilleurs profils.</p>

                <form class="recherche-hero" method="get" action="candidat/offres.php" role="search">
                    <label class="champ"><?= ico('search') ?><span class="sr">Métier ou compétence</span>
                        <input type="text" name="mot_cle" placeholder="Métier, compétence…" maxlength="100"></label>
                    <label class="champ"><?= ico('pin') ?><span class="sr">Ville</span>
                        <input type="text" name="localisation" placeholder="Ville" maxlength="100"></label>
                    <button type="submit">Rechercher</button>
                </form>
                <div class="mots">
                    <span>Contrats :</span>
                    <a href="candidat/offres.php?type_contrat=CDI">CDI</a>
                    <a href="candidat/offres.php?type_contrat=Stage">Stage</a>
                    <a href="candidat/offres.php?type_contrat=Freelance">Freelance</a>
                </div>

                <div class="hero-cta">
                    <a class="bouton" href="register.php">Créer mon compte <?= ico('arrow') ?></a>
                    <a class="bouton secondaire" href="login.php">J'ai déjà un compte</a>
                </div>
            </div>

            <div class="scene" aria-hidden="true">
                <div class="orbite o1"><i></i></div>
                <div class="orbite o2"><i></i></div>
                <div class="disque" data-prof="14"></div>
                <img class="mascotte" src="assets/logo.svg" alt="" data-prof="26">

                <div class="verre-flottant vf1" data-prof="-30">
                    <span class="pastille"><?= ico('briefcase') ?></span>
                    <span><?= $nbOffres ?> offre<?= $nbOffres > 1 ? 's' : '' ?><small>actuellement ouvertes</small></span>
                </div>
                <div class="verre-flottant vf2" data-prof="36">
                    <span class="pastille"><?= ico('building') ?></span>
                    <span><?= $nbEntreprises ?> entreprise<?= $nbEntreprises > 1 ? 's' : '' ?><small>validées</small></span>
                </div>
                <div class="verre-flottant vf3" data-prof="-22">
                    <span class="pastille"><?= ico('check') ?></span>
                    <span>Suivi en temps réel<small>de chaque candidature</small></span>
                </div>
                <?php if ($offres): ?>
                <div class="verre-flottant vf4" data-prof="20">
                    <b>Dernières offres</b>
                    <?php foreach (array_slice($offres, 0, 3) as $o): ?>
                        <div class="mini"><?= avatar($o['entreprise'], '', 'carre') ?><span><?= e($o['titre']) ?></span></div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="chiffres rev" aria-label="La plateforme en chiffres">
            <div class="bloc"><strong data-count="<?= $nbOffres ?>">0</strong><span>Offres ouvertes</span></div>
            <div class="bloc"><strong data-count="<?= $nbEntreprises ?>">0</strong><span>Entreprises partenaires</span></div>
            <div class="bloc"><strong data-count="<?= $nbCandidats ?>">0</strong><span>Candidats inscrits</span></div>
            <div class="bloc"><strong data-count="<?= $nbCategories ?>">0</strong><span>Catégories de métiers</span></div>
        </section>

        <?php if ($categories): ?>
        <section class="section" id="categories">
            <div class="section-tete rev">
                <span class="surtitre"><i><?= ico('grid') ?></i> Explorer</span>
                <h2>Des métiers pour chaque ambition</h2>
                <p>Choisissez le domaine qui vous ressemble et découvrez les offres qui l'animent.</p>
            </div>
            <div class="mosaique">
                <?php foreach ($categories as $i => $c): ?>
                    <a class="cat rev<?= $i === 0 ? ' large' : '' ?>" href="login.php">
                        <span class="ico-cat"><?= ico(ico_categorie($c['libelle'])) ?></span>
                        <span><b><?= e($c['libelle']) ?></b><small><?= (int) $c['nb'] ?> offre<?= $c['nb'] > 1 ? 's' : '' ?></small></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <section class="section" id="offres">
            <div class="section-titre rev">
                <div>
                    <h2>Offres récentes</h2>
                    <p>Les dernières opportunités publiées par nos entreprises.</p>
                </div>
                <a href="login.php">Voir toutes les offres <?= ico('arrow') ?></a>
            </div>
            <?php if (!$offres): ?>
                <?= vide('Aucune offre pour le moment', 'Les entreprises publieront bientôt de nouvelles opportunités. Créez votre compte pour être prêt.', 'register.php', 'Créer mon compte') ?>
            <?php else: ?>
                <div class="grille">
                    <?php foreach ($offres as $o): ?>
                        <article class="carte offre-carte rev">
                            <div class="tete">
                                <?php if (!empty($o['logo'])): ?>
                                    <img class="avatar grand carre" style="object-fit:cover" src="<?= e(APP_BASE . $o['logo']) ?>" alt="">
                                <?php else: ?>
                                    <?= avatar($o['entreprise'], '', 'grand carre') ?>
                                <?php endif; ?>
                                <div class="txt">
                                    <h3><a href="login.php"><?= e($o['titre']) ?></a></h3>
                                    <p class="societe"><?= e($o['entreprise']) ?></p>
                                </div>
                            </div>
                            <div class="meta">
                                <span><?= ico('pin') ?><?= e($o['localisation']) ?></span>
                                <span><?= ico('clock') ?>Jusqu'au <?= e(date('d/m/Y', strtotime($o['date_limite']))) ?></span>
                            </div>
                            <div class="pied">
                                <?= badge_contrat($o['type_contrat']) ?>
                                <span class="aller">Se connecter <?= ico('arrow') ?></span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="section" id="fonctionnement">
            <div class="section-tete rev">
                <span class="surtitre"><i><?= ico('bolt') ?></i> Simple et rapide</span>
                <h2>Comment ça marche ?</h2>
                <p>Trois étapes suffisent pour passer de l'envie à l'entretien.</p>
            </div>
            <div class="etapes">
                <div class="bloc etape rev">
                    <div class="ico-etape"><?= ico('user') ?></div>
                    <h3>Créez votre profil</h3>
                    <p>Ajoutez votre CV, vos compétences et votre parcours. Un profil complet, c'est plus de visibilité.</p>
                </div>
                <div class="bloc etape rev">
                    <div class="ico-etape"><?= ico('send') ?></div>
                    <h3>Postulez en un clic</h3>
                    <p>Recherchez par mot-clé, ville ou contrat, puis envoyez votre candidature avec votre lettre de motivation.</p>
                </div>
                <div class="bloc etape rev">
                    <div class="ico-etape"><?= ico('check') ?></div>
                    <h3>Suivez chaque étape</h3>
                    <p>Examen, présélection, entretien : visualisez la progression de votre candidature en temps réel.</p>
                </div>
            </div>
        </section>

        <?php if ($entreprises): ?>
        <section class="section" id="entreprises">
            <div class="section-titre rev">
                <div>
                    <h2>Elles recrutent</h2>
                    <p>Des entreprises validées par notre équipe d'administration.</p>
                </div>
            </div>
            <div class="grille etroite">
                <?php foreach ($entreprises as $s): ?>
                    <div class="carte societe-carte rev">
                        <div class="tete">
                            <?php if (!empty($s['logo'])): ?>
                                <img class="logo-s" src="<?= e(APP_BASE . $s['logo']) ?>" alt="Logo <?= e($s['nom']) ?>">
                            <?php else: ?>
                                <?= avatar($s['nom'], '', 'grand carre') ?>
                            <?php endif; ?>
                            <div><h3><?= e($s['nom']) ?></h3><small><?= e($s['secteur_activite'] ?: 'Entreprise') ?></small></div>
                        </div>
                        <div class="pied"><span><?= (int) $s['nb'] ?> offre<?= $s['nb'] > 1 ? 's' : '' ?> ouverte<?= $s['nb'] > 1 ? 's' : '' ?></span><?= ico('building', 'discret') ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <section class="cta rev">
            <h2>Prêt à écrire la suite ?</h2>
            <p>Rejoignez Postula : candidats, trouvez votre prochain poste ; recruteurs, publiez vos offres et choisissez vos talents.</p>
            <div class="actions">
                <a class="bouton" href="register.php">Créer un compte <?= ico('arrow') ?></a>
                <a class="bouton secondaire" href="login.php">Se connecter</a>
            </div>
        </section>
    </div>

    <footer class="pied-site">
        <div class="conteneur">
            <?php logo(); ?>
            <span><?= APP_NOM ?> · Votre avenir professionnel se dessine ici · Projet académique</span>
        </div>
    </footer>
</body>
</html>
