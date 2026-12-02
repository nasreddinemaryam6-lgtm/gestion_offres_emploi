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
        <h1>Offres d'emploi</h1>

        <div class="bloc">
            <form method="get">
                <p><label for="mot_cle">Mot-clé</label>
                <input type="text" id="mot_cle" name="mot_cle" value="<?= e($motCle) ?>" placeholder="Titre, description ou compétence"></p>

                <p><label for="localisation">Localisation</label>
                <input type="text" id="localisation" name="localisation" value="<?= e($localisation) ?>"></p>

                <p><label for="type_contrat">Type de contrat</label>
                <select id="type_contrat" name="type_contrat">
                    <option value="">Tous</option>
                    <?php foreach ($typesContrat as $t): ?>
                        <option value="<?= e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select></p>

                <p><label for="entreprise">Entreprise</label>
                <input type="text" id="entreprise" name="entreprise" value="<?= e($entreprise) ?>"></p>

                <p><label for="secteur">Secteur d'activité</label>
                <select id="secteur" name="secteur">
                    <option value="">Tous</option>
                    <?php foreach ($secteurs as $s): ?>
                        <option value="<?= e($s) ?>" <?= $secteur === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select></p>

                <button type="submit" class="bouton">Rechercher</button>
                <a href="offres.php" class="bouton secondaire">Réinitialiser</a>
            </form>
        </div>

        <p class="discret"><?= count($offres) ?> offre(s) trouvée(s)</p>

        <?php if (!$offres): ?>
            <p class="discret">Aucune offre ne correspond à votre recherche.</p>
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
        <?php endif; ?>
    </main>
</body>
</html>