<?php
require '../includes/auth.php';
exigerRole('candidat');
require '../config/db.php';
require '../includes/app.php';

$typesContrat = ['CDI', 'CDD', 'Stage', 'Freelance', 'Temps partiel'];

// Lit un paramètre GET en texte (ignore les tableaux)
function texteGet($nom)
{
    $valeur = $_GET[$nom] ?? '';
    return is_string($valeur) ? mb_substr(trim($valeur), 0, 100) : '';
}

// Protège les caractères spéciaux de LIKE (% et _)
function motifLike($texte)
{
    return '%' . addcslashes($texte, '%_\\') . '%';
}

$motCle = texteGet('mot_cle');
$localisation = texteGet('localisation');
$entreprise = texteGet('entreprise');
$secteur = texteGet('secteur');
$type = texteGet('type_contrat');
if (!in_array($type, $typesContrat, true)) {
    $type = '';
}

// Liste des secteurs pour le menu déroulant
$secteurs = $pdo->query(
    "SELECT DISTINCT secteur_activite FROM entreprise
     WHERE est_validee = 1 AND secteur_activite IS NOT NULL AND secteur_activite <> ''
     ORDER BY secteur_activite"
)->fetchAll(PDO::FETCH_COLUMN);

// Requête : seulement les offres visibles par les candidats
$sql = 'SELECT o.id_offre, o.titre, o.type_contrat, o.localisation, o.date_limite,
               e.nom AS entreprise, e.secteur_activite
        FROM offre_emploi o
        JOIN entreprise e ON e.id_entreprise = o.id_entreprise
        WHERE o.est_active = 1 AND e.est_validee = 1 AND o.date_limite >= CURDATE()';
$params = [];

if ($motCle !== '') {
    $sql .= ' AND (o.titre LIKE ? OR o.description LIKE ? OR o.competences_requises LIKE ?)';
    $motif = motifLike($motCle);
    array_push($params, $motif, $motif, $motif);
}
if ($localisation !== '') {
    $sql .= ' AND o.localisation LIKE ?';
    $params[] = motifLike($localisation);
}
if ($type !== '') {
    $sql .= ' AND o.type_contrat = ?';
    $params[] = $type;
}
if ($entreprise !== '') {
    $sql .= ' AND e.nom LIKE ?';
    $params[] = motifLike($entreprise);
}
if ($secteur !== '') {
    $sql .= ' AND e.secteur_activite = ?';
    $params[] = $secteur;
}

$sql .= ' ORDER BY o.date_publication DESC, o.id_offre DESC';

$st = $pdo->prepare($sql);
$st->execute($params);
$offres = $st->fetchAll();

entete('Offres d\'emploi');
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <div class="banniere banniere-simple"><h1>Offres d'emploi</h1></div>

        <form method="get" class="bloc recherche">
            <div class="recherche-grille">
                <p class="champ-icone"><label for="mot_cle">Mot-clé</label><?= ico('search') ?>
                <input type="text" id="mot_cle" name="mot_cle" value="<?= e($motCle) ?>" placeholder="Titre, description ou compétence"></p>

                <p class="champ-icone"><label for="localisation">Localisation</label><?= ico('pin') ?>
                <input type="text" id="localisation" name="localisation" value="<?= e($localisation) ?>" placeholder="Ville"></p>

                <p><label for="type_contrat">Type de contrat</label>
                <select id="type_contrat" name="type_contrat">
                    <option value="">Tous</option>
                    <?php foreach ($typesContrat as $t): ?>
                        <option value="<?= e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select></p>

                <p class="champ-icone"><label for="entreprise">Entreprise</label><?= ico('building') ?>
                <input type="text" id="entreprise" name="entreprise" value="<?= e($entreprise) ?>" placeholder="Nom de l'entreprise"></p>

                <p><label for="secteur">Secteur d'activité</label>
                <select id="secteur" name="secteur">
                    <option value="">Tous</option>
                    <?php foreach ($secteurs as $s): ?>
                        <option value="<?= e($s) ?>" <?= $secteur === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select></p>
            </div>
            <div class="recherche-actions">
                <button type="submit" class="bouton"><?= ico('search') ?> Rechercher</button>
                <a href="offres.php" class="bouton secondaire">Réinitialiser</a>
            </div>
        </form>

        <p class="resultat-info"><b><?= count($offres) ?></b> offre(s) trouvée(s)</p>

        <?php if (!$offres): ?>
            <?= vide('Aucune offre ne correspond', 'Essayez d\'autres mots-clés ou retirez certains filtres.', 'offres.php', 'Réinitialiser la recherche') ?>
        <?php else: ?>
            <div class="grille">
                <?php foreach ($offres as $o): ?>
                    <article class="carte offre-carte">
                        <div class="tete">
                            <?= avatar($o['entreprise'], '', 'grand carre') ?>
                            <div class="txt">
                                <h2><a href="offre.php?id=<?= (int) $o['id_offre'] ?>"><?= e($o['titre']) ?></a></h2>
                                <p class="societe"><?= e($o['entreprise']) ?></p>
                            </div>
                            <button type="button" class="fav" data-id="<?= (int) $o['id_offre'] ?>" data-titre="<?= e($o['titre']) ?>" data-societe="<?= e($o['entreprise']) ?>" data-url="<?= e(APP_BASE . 'candidat/offre.php?id=' . (int) $o['id_offre']) ?>"><?= ico('heart') ?></button>
                        </div>
                        <div class="meta">
                            <span><?= ico('pin') ?><?= e($o['localisation']) ?></span>
                            <span><?= ico('clock') ?>Date limite : <?= e(date('d/m/Y', strtotime($o['date_limite']))) ?></span>
                            <?php if (!empty($o['secteur_activite'])): ?><span><?= ico('tag') ?><?= e($o['secteur_activite']) ?></span><?php endif; ?>
                        </div>
                        <div class="pied"><?= badge_contrat($o['type_contrat']) ?><span class="aller">Voir l'offre <?= ico('arrow') ?></span></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
