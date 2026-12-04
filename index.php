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
        <div class="barre-in">
            <?php logo(); ?>
            <nav aria-label="Navigation du site">
                <a class="lien" href="#categories">Catégories</a>
                <a class="lien" href="#offres">Offres</a>
                <a class="lien" href="#fonctionnement">Fonctionnement</a>
                <a class="lien" href="#entreprises">Entreprises</a>
                <a class="bouton secondaire petit" href="login.php">Connexion</a>
                <a class="bouton petit" href="register.php">S'inscrire</a>
            </nav>
        </div>
    </header>

    <div class="hero-band">
        <div class="conteneur">
            <section class="hero">
                <div class="texte">
                    <span class="surtitre"><i><?= ico('check') ?></i> Candidats et recruteurs, au même endroit</span>
                    <h1>Votre avenir <em>professionnel</em> se dessine ici</h1>
                    <p class="accroche">Trouvez l'offre qui vous correspond, postulez en quelques clics et suivez chaque étape de votre candidature. Recruteurs : publiez vos offres et choisissez vos talents.</p>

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
                </div>

                <div class="apercu" aria-hidden="true">
                    <div class="apercu-carte">
                        <header><b>Offres récentes</b><span class="badge"><i></i><?= $nbOffres ?> ouverte<?= $nbOffres > 1 ? 's' : '' ?></span></header>
                        <?php if ($offres): foreach (array_slice($offres, 0, 4) as $o): ?>
                            <div class="apercu-ligne">
                                <?= avatar($o['entreprise'], '', 'carre') ?>
                                <div class="txt"><b><?= e($o['titre']) ?></b><small><?= e($o['entreprise']) ?> · <?= e($o['localisation']) ?></small></div>
                                <?= badge_contrat($o['type_contrat']) ?>
                            </div>
                        <?php endforeach; else: ?>
                            <div class="apercu-ligne"><div class="txt"><b>Les premières offres arrivent bientôt</b><small>Créez votre compte pour être prêt.</small></div></div>
                        <?php endif; ?>
                    </div>
                    <div class="apercu-puce p1"><span class="pastille"><?= ico('building') ?></span><span><?= $nbEntreprises ?> entreprise<?= $nbEntreprises > 1 ? 's' : '' ?><small>validées par l'équipe</small></span></div>
                    <div class="apercu-puce p2"><span class="pastille"><?= ico('check') ?></span><span>Suivi des candidatures<small>étape par étape</small></span></div>
                </div>
            </section>
        </div>
    </div>

    <div class="conteneur">
        <section class="chiffres rev" aria-label="La plateforme en chiffres">
            <div><strong data-count="<?= $nbOffres ?>">0</strong><span>Offres ouvertes</span></div>
            <div><strong data-count="<?= $nbEntreprises ?>">0</strong><span>Entreprises partenaires</span></div>
            <div><strong data-count="<?= $nbCandidats ?>">0</strong><span>Candidats inscrits</span></div>
            <div><strong data-count="<?= $nbCategories ?>">0</strong><span>Catégories de métiers</span></div>
        </section>

        <?php if ($categories): ?>
        <section class="section" id="categories">
            <div class="section-tete rev">
                <h2>Explorez par domaine</h2>
                <p>Choisissez le secteur qui vous ressemble et découvrez les offres qui s'y trouvent.</p>
            </div>
            <div class="mosaique">
                <?php foreach ($categories as $c): ?>
                    <a class="cat rev" href="login.php">
                        <span class="ico-cat"><?= ico(ico_categorie($c['libelle'])) ?></span>
                        <span><b><?= e($c['libelle']) ?></b><small><?= (int) $c['nb'] ?> offre<?= $c['nb'] > 1 ? 's' : '' ?></small></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <section class="section" id="offres">
            <div class="section-titre rev" style="margin-top:0">
                <div><h2>Offres récentes</h2><p>Les dernières opportunités publiées par nos entreprises.</p></div>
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
                    <h3>Postulez en quelques clics</h3>
                    <p>Recherchez par mot-clé, ville ou contrat, puis envoyez votre candidature avec votre lettre de motivation.</p>
                </div>
                <div class="bloc etape rev">
                    <div class="ico-etape"><?= ico('check') ?></div>
                    <h3>Suivez chaque étape</h3>
                    <p>Examen, présélection, entretien : visualisez la progression de votre candidature.</p>
                </div>
            </div>

            <div class="duo-roles">
                <div class="bloc role-panneau rev">
                    <span class="etiquette">Pour les candidats</span>
                    <h3>Trouvez le poste qui vous ressemble</h3>
                    <ul>
                        <li><?= ico('check') ?>Un profil professionnel avec CV et compétences</li>
                        <li><?= ico('check') ?>Recherche et filtres par ville, contrat, entreprise, secteur</li>
                        <li><?= ico('check') ?>Candidature avec lettre de motivation</li>
                        <li><?= ico('check') ?>Suivi du statut jusqu'à l'entretien</li>
                    </ul>
                    <a class="bouton" href="register.php">Je cherche un emploi <?= ico('arrow') ?></a>
                </div>
                <div class="bloc role-panneau fonce rev">
                    <span class="etiquette">Pour les recruteurs</span>
                    <h3>Recrutez les bons profils</h3>
                    <ul>
                        <li><?= ico('check') ?>Publication et gestion de vos offres</li>
                        <li><?= ico('check') ?>Consultation des candidatures et des CV</li>
                        <li><?= ico('check') ?>Mise à jour des statuts et planification des entretiens</li>
                        <li><?= ico('check') ?>Entreprise validée par l'administration</li>
                    </ul>
                    <a class="bouton" href="register.php">Je recrute <?= ico('arrow') ?></a>
                </div>
            </div>
        </section>

        <?php if ($entreprises): ?>
        <section class="section" id="entreprises">
            <div class="section-titre rev" style="margin-top:0">
                <div><h2>Elles recrutent</h2><p>Des entreprises validées par notre équipe d'administration.</p></div>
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
