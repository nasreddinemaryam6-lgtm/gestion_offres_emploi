<?php
require '../includes/auth.php';
exigerRole('entreprise');
require '../config/db.php';
require '../includes/app.php';

$idUtilisateur = (int) $_SESSION['id'];
$urlOffres = APP_BASE . 'entreprise/offres.php';

$idOffre = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$modification = $idOffre !== null;
$titrePage = $modification ? 'Modifier une offre' : 'Nouvelle offre';

$requete = $pdo->prepare(
    'SELECT id_entreprise, est_validee, CURDATE() AS aujourd_hui
     FROM entreprise
     WHERE id_utilisateur = :id_utilisateur'
);
$requete->execute(['id_utilisateur' => $idUtilisateur]);
$entreprise = $requete->fetch();

$contrats = ['CDI', 'CDD', 'Stage', 'Freelance', 'Temps partiel'];
$champs = [
    'titre' => '',
    'description' => '',
    'competences_requises' => '',
    'type_contrat' => '',
    'salaire' => '',
    'localisation' => '',
    'date_limite' => '',
    'id_categorie' => '',
];

$messageBlocage = '';
$erreurs = [];
$categories = [];

if ($modification && $idOffre === false) {
    http_response_code(404);
    $messageBlocage = 'Offre introuvable.';
} elseif ($entreprise === false) {
    $messageBlocage = 'Complète le profil de ton entreprise pour gérer ses offres.';
} elseif (!$modification && (int) $entreprise['est_validee'] !== 1) {
    $messageBlocage = 'En attente de validation';
} elseif ($modification) {
    $requete = $pdo->prepare(
        'SELECT titre, description, competences_requises, type_contrat,
                salaire, localisation, date_limite, id_categorie
         FROM offre_emploi
         WHERE id_offre = :id_offre
           AND id_entreprise = :id_entreprise'
    );
    $requete->execute([
        'id_offre' => $idOffre,
        'id_entreprise' => $entreprise['id_entreprise'],
    ]);
    $offre = $requete->fetch();

    if ($offre === false) {
        http_response_code(404);
        $messageBlocage = 'Offre introuvable.';
    } else {
        foreach ($champs as $nom => $valeur) {
            $champs[$nom] = (string) $offre[$nom];
        }
    }
}

if ($messageBlocage === '') {
    $requete = $pdo->prepare(
        'SELECT id_categorie, libelle
         FROM categorie
         ORDER BY libelle'
    );
    $requete->execute();
    $categories = $requete->fetchAll();

    if (!$categories) {
        $messageBlocage = 'Aucune catégorie disponible. Demande à l’administrateur d’en ajouter une.';
    }
}

if (empty($_SESSION['jeton'])) {
    $_SESSION['jeton'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jeton = $_POST['jeton'] ?? '';

    if (!is_string($jeton) || !hash_equals($_SESSION['jeton'], $jeton)) {
        http_response_code(403);
        exit('Requête non valide.');
    }

    if ($messageBlocage === '') {
        foreach ($champs as $nom => $valeur) {
            $saisie = $_POST[$nom] ?? '';
            $champs[$nom] = is_string($saisie) ? trim($saisie) : '';
        }

        $libellesObligatoires = [
            'titre' => 'Indique le titre de l’offre.',
            'description' => 'Indique la description de l’offre.',
            'competences_requises' => 'Indique les compétences requises.',
            'localisation' => 'Indique la localisation.',
        ];

        foreach ($libellesObligatoires as $nom => $message) {
            if ($champs[$nom] === '') {
                $erreurs[] = $message;
            }
        }

        if (!in_array($champs['type_contrat'], $contrats, true)) {
            $erreurs[] = 'Choisis un type de contrat.';
        }

        $idCategorie = filter_var(
            $champs['id_categorie'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $idsCategories = array_map('intval', array_column($categories, 'id_categorie'));

        if (!in_array($idCategorie, $idsCategories, true)) {
            $erreurs[] = 'Choisis une catégorie disponible.';
        }

        $dateLimite = $champs['date_limite'];

        if (!preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $dateLimite, $date)
            || !checkdate((int) $date[2], (int) $date[3], (int) $date[1])) {
            $erreurs[] = 'Choisis une date limite valide.';
        } elseif (!$modification && $dateLimite < $entreprise['aujourd_hui']) {
            $erreurs[] = 'La date limite doit être aujourd’hui ou plus tard.';
        }

        $salaire = str_replace(',', '.', $champs['salaire']);

        if ($salaire !== '' && !preg_match('/\A[0-9]+(?:\.[0-9]{1,2})?\z/', $salaire)) {
            $erreurs[] = 'Saisis un salaire positif ou nul, avec deux décimales au maximum.';
        }

        if (!$erreurs) {
            $parametres = $champs;
            $parametres['id_categorie'] = $idCategorie;
            $parametres['salaire'] = $salaire === '' ? null : $salaire;
            $parametres['id_entreprise'] = $entreprise['id_entreprise'];
            $parametres['id_utilisateur'] = $idUtilisateur;

            try {
                if ($modification) {
                    $parametres['id_offre'] = $idOffre;
                    $enregistrement = $pdo->prepare(
                        'UPDATE offre_emploi AS o
                         INNER JOIN entreprise AS en ON en.id_entreprise = o.id_entreprise
                         SET o.titre = :titre,
                             o.description = :description,
                             o.competences_requises = :competences_requises,
                             o.type_contrat = :type_contrat,
                             o.salaire = :salaire,
                             o.localisation = :localisation,
                             o.date_limite = :date_limite,
                             o.id_categorie = :id_categorie
                         WHERE o.id_offre = :id_offre
                           AND en.id_entreprise = :id_entreprise
                           AND en.id_utilisateur = :id_utilisateur'
                    );
                } else {
                    $enregistrement = $pdo->prepare(
                        'INSERT INTO offre_emploi
                            (id_entreprise, id_categorie, titre, description,
                             competences_requises, type_contrat, salaire, localisation,
                             date_limite, date_publication, est_active)
                         SELECT en.id_entreprise, :id_categorie, :titre, :description,
                                :competences_requises, :type_contrat, :salaire, :localisation,
                                :date_limite, NOW(), 1
                         FROM entreprise AS en
                         WHERE en.id_entreprise = :id_entreprise
                           AND en.id_utilisateur = :id_utilisateur
                           AND en.est_validee = 1'
                    );
                }

                $enregistrement->execute($parametres);

                if (!$modification && $enregistrement->rowCount() === 0) {
                    $messageBlocage = 'En attente de validation';
                } else {
                    header('Location: ' . $urlOffres, true, 303);
                    exit;
                }
            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $erreurs[] = 'Impossible d’enregistrer l’offre. Vérifie les champs et réessaie.';
            }
        }
    }
}

entete($titrePage);
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <div class="banniere banniere-simple"><h1><?= e($titrePage) ?></h1></div>

        <?php if ($messageBlocage !== ''): ?>
            <p class="bloc discret"><?= e($messageBlocage) ?></p>
        <?php else: ?>
            <?php if ($erreurs): ?>
                <ul class="erreur" role="alert">
                    <?php foreach ($erreurs as $erreur): ?>
                        <li><?= e($erreur) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form class="bloc" method="post">
                <input type="hidden" name="jeton" value="<?= e($_SESSION['jeton']) ?>">

                <div class="ligne">
                    <label for="titre">Titre</label>
                    <input type="text" id="titre" name="titre"
                           value="<?= e($champs['titre']) ?>" required>
                </div>

                <div class="ligne">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="5" required><?= e($champs['description']) ?></textarea>
                </div>

                <div class="ligne">
                    <label for="competences_requises">Compétences requises</label>
                    <textarea id="competences_requises" name="competences_requises" rows="3" required><?= e($champs['competences_requises']) ?></textarea>
                </div>

                <div class="ligne">
                    <label for="type_contrat">Type de contrat</label>
                    <select id="type_contrat" name="type_contrat" required>
                        <option value="">Choisir un contrat</option>
                        <?php foreach ($contrats as $contrat): ?>
                            <option value="<?= e($contrat) ?>"
                                    <?= $champs['type_contrat'] === $contrat ? 'selected' : '' ?>>
                                <?= e($contrat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="ligne">
                    <label for="salaire">Salaire (facultatif)</label>
                    <input type="text" inputmode="decimal" id="salaire" name="salaire"
                           value="<?= e($champs['salaire']) ?>">
                </div>

                <div class="ligne">
                    <label for="localisation">Localisation</label>
                    <input type="text" id="localisation" name="localisation"
                           value="<?= e($champs['localisation']) ?>" required>
                </div>

                <div class="ligne">
                    <label for="date_limite">Date limite</label>
                    <input type="date" id="date_limite" name="date_limite"
                           value="<?= e($champs['date_limite']) ?>" required>
                </div>

                <div class="ligne">
                    <label for="id_categorie">Catégorie</label>
                    <select id="id_categorie" name="id_categorie" required>
                        <option value="">Choisir une catégorie</option>
                        <?php foreach ($categories as $categorie): ?>
                            <?php $valeur = (string) $categorie['id_categorie']; ?>
                            <option value="<?= e($valeur) ?>"
                                    <?= $champs['id_categorie'] === $valeur ? 'selected' : '' ?>>
                                <?= e($categorie['libelle']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button class="bouton" type="submit">
                    <?= ico('check') ?> <?= $modification ? 'Enregistrer les modifications' : 'Publier l’offre' ?>
                </button>
            </form>
        <?php endif; ?>

        <p><a class="bouton secondaire" href="<?= e($urlOffres) ?>"><?= ico('back') ?> Retour à mes offres</a></p>
    </main>
</body>
</html>