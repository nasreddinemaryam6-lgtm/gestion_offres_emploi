<?php
require '../includes/auth.php';
exigerRole('entreprise');
require '../config/db.php';
require '../includes/app.php';

$idUtilisateur = (int) $_SESSION['id'];
$urlOffres = APP_BASE . 'entreprise/offres.php';
$urlFormulaire = APP_BASE . 'entreprise/offre_form.php';
$erreur = '';

if (empty($_SESSION['jeton'])) {
    $_SESSION['jeton'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jeton = $_POST['jeton'] ?? '';

    if (!is_string($jeton) || !hash_equals($_SESSION['jeton'], $jeton)) {
        http_response_code(403);
        exit('Requête non valide.');
    }

    $idOffre = filter_input(
        INPUT_POST,
        'id_offre',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if (($_POST['action'] ?? '') !== 'supprimer' || !$idOffre) {
        http_response_code(400);
        $erreur = 'La demande de suppression est invalide.';
    } else {
        try {
            $suppression = $pdo->prepare(
                'DELETE o
                 FROM offre_emploi AS o
                 INNER JOIN entreprise AS en ON en.id_entreprise = o.id_entreprise
                 WHERE o.id_offre = :id_offre
                   AND en.id_utilisateur = :id_utilisateur'
            );
            $suppression->execute([
                'id_offre' => $idOffre,
                'id_utilisateur' => $idUtilisateur,
            ]);

            if ($suppression->rowCount() === 1) {
                $_SESSION['offre_supprimee'] = true;
                header('Location: ' . $urlOffres, true, 303);
                exit;
            }

            http_response_code(404);
            $erreur = 'Offre introuvable.';
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $erreur = 'Impossible de supprimer cette offre.';
        }
    }
}

$requete = $pdo->prepare(
    'SELECT id_entreprise, est_validee
     FROM entreprise
     WHERE id_utilisateur = :id_utilisateur'
);
$requete->execute(['id_utilisateur' => $idUtilisateur]);
$entreprise = $requete->fetch();

$offres = [];
$entrepriseValidee = $entreprise !== false && (int) $entreprise['est_validee'] === 1;

if ($entreprise !== false) {
    $requete = $pdo->prepare(
        'SELECT id_offre, titre, type_contrat, localisation, date_limite, est_active,
                CASE WHEN date_limite < CURDATE() THEN 1 ELSE 0 END AS est_expiree
         FROM offre_emploi
         WHERE id_entreprise = :id_entreprise
         ORDER BY date_publication DESC, id_offre DESC'
    );
    $requete->execute(['id_entreprise' => $entreprise['id_entreprise']]);
    $offres = $requete->fetchAll();
}

$offreSupprimee = !empty($_SESSION['offre_supprimee']);
unset($_SESSION['offre_supprimee']);

entete('Mes offres');
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <div class="banniere banniere-simple">
            <div class="ligne-b">
                <h1>Mes offres</h1>
                <?php if ($entreprise !== false && $entrepriseValidee): ?>
                    <a class="bouton" href="<?= e($urlFormulaire) ?>"><?= ico('plus') ?> Nouvelle offre</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($offreSupprimee): ?>
            <p class="succes" role="status">Offre supprimée.</p>
        <?php endif; ?>

        <?php if ($erreur !== ''): ?>
            <p class="erreur" role="alert"><?= e($erreur) ?></p>
        <?php endif; ?>

        <?php if ($entreprise === false): ?>
            <div class="bloc">
                <p>Complète le profil de ton entreprise pour accéder aux offres.</p>
                <a class="bouton" href="<?= e(APP_BASE . 'entreprise/profil.php') ?>">
                    Compléter le profil
                </a>
            </div>
        <?php elseif (!$entrepriseValidee): ?>
            <p class="bloc discret"><?= ico('clock') ?> En attente de validation</p>
        <?php endif; ?>

        <?php if ($entreprise !== false && !$offres): ?>
            <?= vide('Aucune offre pour le moment', 'Tu n’as encore aucune offre.', $entrepriseValidee ? $urlFormulaire : null, 'Publier ma première offre') ?>
        <?php elseif ($offres): ?>
            <div class="tableau">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Titre</th>
                            <th scope="col">Contrat</th>
                            <th scope="col">Localisation</th>
                            <th scope="col">Date limite</th>
                            <th scope="col">Statut</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($offres as $offre): ?>
                            <?php
                            $statut = 'Publiée';
                            $classeStatut = 'ok';

                            if ((int) $offre['est_active'] !== 1) {
                                $statut = 'Masquée';
                                $classeStatut = 'neutre';
                            } elseif ((int) $offre['est_expiree'] === 1) {
                                $statut = 'Expirée';
                                $classeStatut = 'alerte';
                            } elseif (!$entrepriseValidee) {
                                $statut = 'En attente de validation';
                                $classeStatut = 'attente';
                            }

                            $idOffre = (int) $offre['id_offre'];
                            ?>
                            <tr>
                                <td><strong><?= e($offre['titre']) ?></strong></td>
                                <td><?= badge_contrat($offre['type_contrat']) ?></td>
                                <td><?= e($offre['localisation']) ?></td>
                                <td><?= e($offre['date_limite']) ?></td>
                                <td><span class="badge <?= $classeStatut ?>"><i></i><?= e($statut) ?></span></td>
                                <td>
                                    <div class="actions">
                                    <a class="bouton secondaire petit"
                                       href="<?= e($urlFormulaire . '?id=' . $idOffre) ?>">
                                        <?= ico('edit') ?> Modifier
                                    </a>
                                    <a class="bouton secondaire petit"
                                       href="<?= e(APP_BASE . 'entreprise/candidatures.php?id_offre=' . $idOffre) ?>">
                                        <?= ico('users') ?> Candidatures
                                    </a>
                                    <form method="post" action="<?= e($urlOffres) ?>"
                                          onsubmit="return confirm('Supprimer cette offre ?');">
                                        <input type="hidden" name="jeton" value="<?= e($_SESSION['jeton']) ?>">
                                        <input type="hidden" name="action" value="supprimer">
                                        <input type="hidden" name="id_offre" value="<?= e((string) $idOffre) ?>">
                                        <button class="bouton danger petit" type="submit"><?= ico('trash') ?> Supprimer</button>
                                    </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
