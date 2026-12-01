<?php
require '../includes/auth.php';
exigerRole('entreprise');
require '../config/db.php';
require '../includes/app.php';

// Jeton de protection CSRF
if (empty($_SESSION['jeton'])) { $_SESSION['jeton'] = bin2hex(random_bytes(32)); }

// Libellés affichés pour chaque statut
$libelles = [
    'envoyee'            => 'envoyée',
    'en_examen'          => 'en cours d\'examen',
    'preselectionnee'    => 'présélectionnée',
    'entretien_planifie' => 'entretien planifié',
    'acceptee'           => 'acceptée',
    'refusee'            => 'refusée',
];

// L'entreprise de l'utilisateur connecté
$stmt = $pdo->prepare('SELECT id_entreprise, nom FROM entreprise WHERE id_utilisateur = ?');
$stmt->execute([$_SESSION['id']]);
$entreprise = $stmt->fetch();

$erreur = '';
$id_offre = (int)($_GET['id_offre'] ?? 0);      // filtre facultatif
$suffixe  = $id_offre ? '&id_offre=' . $id_offre : '';

// ---------- Changement de statut (formulaire POST) ----------
if ($entreprise && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['jeton'], $_POST['jeton'] ?? '')) { die('Requête non valide.'); }

    $id_cand = (int)($_POST['id_candidature'] ?? 0);
    $statut  = $_POST['statut'] ?? '';

    // La candidature doit concerner une offre de CETTE entreprise
    $stmt = $pdo->prepare(
        'SELECT c.id_candidature
         FROM candidature c
         JOIN offre_emploi o ON o.id_offre = c.id_offre
         WHERE c.id_candidature = ? AND o.id_entreprise = ?'
    );
    $stmt->execute([$id_cand, $entreprise['id_entreprise']]);

    if (!$stmt->fetch()) {
        $erreur = 'Candidature introuvable.';
    } elseif (!array_key_exists($statut, $libelles)) {
        $erreur = 'Statut non valide.';
    } else {
        $dateEntretien = null;
        if ($statut === 'entretien_planifie') {
            $saisie = trim($_POST['date_entretien'] ?? '');
            $d = DateTime::createFromFormat('Y-m-d\TH:i', $saisie);
            if (!$d || $d->format('Y-m-d\TH:i') !== $saisie) {
                $erreur = 'Veuillez choisir la date et l\'heure de l\'entretien.';
            } else {
                $dateEntretien = $d->format('Y-m-d H:i:s');
            }
        }

        if ($erreur === '') {
            $stmt = $pdo->prepare('UPDATE candidature SET statut = ?, date_entretien = ? WHERE id_candidature = ?');
            $stmt->execute([$statut, $dateEntretien, $id_cand]);
            header('Location: candidatures.php?voir=' . $id_cand . '&ok=1' . $suffixe);
            exit;
        }
    }
}

// ---------- Quelle vue afficher ? ----------
$voir = (int)($_GET['voir'] ?? $_POST['id_candidature'] ?? 0);
$detail = null;
$candidatures = [];
$offreFiltre = null;

if ($entreprise && $voir) {
    // Détail : uniquement si la candidature concerne une offre de cette entreprise
    $stmt = $pdo->prepare(
        'SELECT c.id_candidature, c.cv, c.lettre_motivation, c.date_candidature, c.statut, c.date_entretien,
                o.titre,
                u.nom, u.prenom, u.email, u.telephone,
                p.competences, p.experience, p.formation
         FROM candidature c
         JOIN offre_emploi o    ON o.id_offre = c.id_offre
         JOIN profil_candidat p ON p.id_candidat = c.id_candidat
         JOIN utilisateur u     ON u.id_utilisateur = p.id_utilisateur
         WHERE c.id_candidature = ? AND o.id_entreprise = ?'
    );
    $stmt->execute([$voir, $entreprise['id_entreprise']]);
    $detail = $stmt->fetch();
} elseif ($entreprise) {
    // Liste (avec filtre éventuel sur une offre)
    $params = [$entreprise['id_entreprise']];
    $filtreSql = '';
    if ($id_offre) {
        $stmt = $pdo->prepare('SELECT id_offre, titre FROM offre_emploi WHERE id_offre = ? AND id_entreprise = ?');
        $stmt->execute([$id_offre, $entreprise['id_entreprise']]);
        $offreFiltre = $stmt->fetch();
        if ($offreFiltre) {
            $filtreSql = ' AND o.id_offre = ?';
            $params[] = $id_offre;
        }
    }
    if ($id_offre && !$offreFiltre) {
        $erreur = 'Offre introuvable.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT c.id_candidature, c.date_candidature, c.statut, c.date_entretien,
                    o.titre, u.nom, u.prenom
             FROM candidature c
             JOIN offre_emploi o    ON o.id_offre = c.id_offre
             JOIN profil_candidat p ON p.id_candidat = c.id_candidat
             JOIN utilisateur u     ON u.id_utilisateur = p.id_utilisateur
             WHERE o.id_entreprise = ?' . $filtreSql . '
             ORDER BY c.date_candidature DESC'
        );
        $stmt->execute($params);
        $candidatures = $stmt->fetchAll();
    }
}

entete('Candidatures reçues');
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <h1>Candidatures reçues</h1>

        <?php if (!$entreprise): ?>
            <p class="erreur">Aucune entreprise n'est associée à votre compte.</p>

        <?php elseif ($voir): ?>
            <!-- ========== VUE DÉTAIL ========== -->
            <p><a href="candidatures.php<?= $id_offre ? '?id_offre=' . $id_offre : '' ?>">&larr; Retour à la liste</a></p>

            <?php if (!$detail): ?>
                <p class="erreur">Candidature introuvable.</p>
            <?php else: ?>
                <?php if (isset($_GET['ok'])): ?><p class="succes">Le statut a bien été mis à jour.</p><?php endif; ?>
                <?php if ($erreur): ?><p class="erreur"><?= e($erreur) ?></p><?php endif; ?>

                <div class="bloc">
                    <h2><?= e($detail['prenom'] . ' ' . $detail['nom']) ?></h2>
                    <p class="discret">Candidature pour : <?= e($detail['titre']) ?> · reçue le <?= e(date('d/m/Y', strtotime($detail['date_candidature']))) ?></p>
                    <p>Statut actuel : <span class="etiquette"><?= e($libelles[$detail['statut']] ?? $detail['statut']) ?></span>
                        <?php if ($detail['statut'] === 'entretien_planifie' && $detail['date_entretien']): ?>
                            · entretien le <?= e(date('d/m/Y à H:i', strtotime($detail['date_entretien']))) ?>
                        <?php endif; ?>
                    </p>
                </div>

                <div class="bloc">
                    <h2>Profil du candidat</h2>
                    <p><strong>E-mail :</strong> <?= e($detail['email']) ?></p>
                    <p><strong>Téléphone :</strong> <?= e($detail['telephone'] ?: 'Non renseigné') ?></p>
                    <p><strong>Compétences :</strong><br><?= nl2br(e($detail['competences'] ?: 'Non renseignées')) ?></p>
                    <p><strong>Expérience :</strong><br><?= nl2br(e($detail['experience'] ?: 'Non renseignée')) ?></p>
                    <p><strong>Formation :</strong><br><?= nl2br(e($detail['formation'] ?: 'Non renseignée')) ?></p>
                    <p><a class="bouton secondaire" href="<?= APP_BASE . e($detail['cv']) ?>" target="_blank" rel="noopener">Ouvrir le CV</a></p>
                </div>

                <div class="bloc">
                    <h2>Lettre de motivation</h2>
                    <p><?= nl2br(e($detail['lettre_motivation'])) ?></p>
                </div>

                <div class="bloc">
                    <h2>Changer le statut</h2>
                    <form method="post" action="candidatures.php?voir=<?= (int)$detail['id_candidature'] . $suffixe ?>">
                        <input type="hidden" name="jeton" value="<?= e($_SESSION['jeton']) ?>">
                        <input type="hidden" name="id_candidature" value="<?= (int)$detail['id_candidature'] ?>">

                        <label for="statut">Nouveau statut</label>
                        <select id="statut" name="statut">
                            <?php foreach ($libelles as $cle => $libelle): ?>
                                <option value="<?= e($cle) ?>" <?= $cle === $detail['statut'] ? 'selected' : '' ?>><?= e($libelle) ?></option>
                            <?php endforeach; ?>
                        </select>

                        <label for="date_entretien">Date et heure de l'entretien (obligatoire si « entretien planifié »)</label>
                        <input type="datetime-local" id="date_entretien" name="date_entretien"
                               value="<?= $detail['date_entretien'] ? e(date('Y-m-d\TH:i', strtotime($detail['date_entretien']))) : '' ?>">

                        <button type="submit" class="bouton">Enregistrer</button>
                    </form>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <!-- ========== VUE LISTE ========== -->
            <?php if ($erreur): ?><p class="erreur"><?= e($erreur) ?></p><?php endif; ?>

            <?php if ($offreFiltre): ?>
                <p class="discret">Offre : <strong><?= e($offreFiltre['titre']) ?></strong>
                    · <a href="candidatures.php">Voir toutes les candidatures</a></p>
            <?php endif; ?>

            <?php if (!$candidatures && !$erreur): ?>
                <div class="bloc"><p>Aucune candidature reçue pour le moment.</p></div>
            <?php elseif ($candidatures): ?>
                <div class="tableau">
                    <table>
                        <thead>
                            <tr>
                                <th>Candidat</th>
                                <th>Offre</th>
                                <th>Date</th>
                                <th>Statut</th>
                                <th>Entretien</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($candidatures as $c): ?>
                                <tr>
                                    <td><?= e($c['prenom'] . ' ' . $c['nom']) ?></td>
                                    <td><?= e($c['titre']) ?></td>
                                    <td><?= e(date('d/m/Y', strtotime($c['date_candidature']))) ?></td>
                                    <td><span class="etiquette"><?= e($libelles[$c['statut']] ?? $c['statut']) ?></span></td>
                                    <td>
                                        <?php if ($c['statut'] === 'entretien_planifie' && $c['date_entretien']): ?>
                                            <?= e(date('d/m/Y à H:i', strtotime($c['date_entretien']))) ?>
                                        <?php else: ?>
                                            <span class="discret">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><a class="bouton secondaire" href="candidatures.php?voir=<?= (int)$c['id_candidature'] . $suffixe ?>">Voir</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>