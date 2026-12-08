<?php
require '../includes/auth.php';
exigerRole('entreprise');
require '../config/db.php';
require '../includes/app.php';
require '../includes/notifications.php';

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
        'SELECT c.id_candidature, c.statut AS ancien_statut, o.titre, p.id_utilisateur AS id_candidat_user
         FROM candidature c
         JOIN offre_emploi o    ON o.id_offre = c.id_offre
         JOIN profil_candidat p ON p.id_candidat = c.id_candidat
         WHERE c.id_candidature = ? AND o.id_entreprise = ?'
    );
    $stmt->execute([$id_cand, $entreprise['id_entreprise']]);
    $cand = $stmt->fetch();

    if (!$cand) {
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

            // Notification pour le candidat (si le statut a changé ou si un entretien est planifié)
            if ($statut !== $cand['ancien_statut'] || $statut === 'entretien_planifie') {
                $msg = 'Votre candidature pour « ' . $cand['titre'] . ' » est maintenant : ' . $libelles[$statut] . '.';
                if ($dateEntretien) {
                    $msg = 'Entretien planifié pour « ' . $cand['titre'] . ' » le ' . date('d/m/Y à H:i', strtotime($dateEntretien)) . '.';
                }
                notifier($pdo, $cand['id_candidat_user'], 'candidature_statut', $msg, 'candidat/candidatures.php');
            }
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
        <div class="banniere banniere-simple"><h1>Candidatures reçues</h1></div>

        <?php if (!$entreprise): ?>
            <p class="erreur">Aucune entreprise n'est associée à votre compte.</p>

        <?php elseif ($voir): ?>
            <!-- ========== VUE DÉTAIL ========== -->
            <a class="retour-lien" href="candidatures.php<?= $id_offre ? '?id_offre=' . $id_offre : '' ?>"><?= ico('back') ?> Retour à la liste</a>

            <?php if (!$detail): ?>
                <p class="erreur">Candidature introuvable.</p>
            <?php else: ?>
                <?php if (isset($_GET['ok'])): ?><p class="succes">Le statut a bien été mis à jour.</p><?php endif; ?>
                <?php if ($erreur): ?><p class="erreur"><?= e($erreur) ?></p><?php endif; ?>

                <div class="bloc">
                    <div class="offre-entete">
                        <?= avatar($detail['prenom'], $detail['nom'], 'grand') ?>
                        <div style="flex:1;min-width:200px">
                            <h2 style="margin:0"><?= e($detail['prenom'] . ' ' . $detail['nom']) ?></h2>
                            <p class="discret" style="margin:0">Candidature pour : <?= e($detail['titre']) ?> · reçue le <?= e(date('d/m/Y', strtotime($detail['date_candidature']))) ?></p>
                        </div>
                        <?= badge_statut($detail['statut'], $libelles[$detail['statut']] ?? $detail['statut']) ?>
                    </div>
                    <div style="margin-top:24px"><?= suivi($detail['statut'], $detail['date_entretien']) ?></div>
                    <?php if ($detail['statut'] === 'entretien_planifie' && $detail['date_entretien']): ?>
                        <p class="entretien-note" style="margin:18px 0 0"><?= ico('calendar') ?> Entretien le <?= e(date('d/m/Y à H:i', strtotime($detail['date_entretien']))) ?></p>
                    <?php endif; ?>
                </div>

                <div class="deux">
                    <div>
                        <div class="bloc">
                            <h2><?= ico('user') ?> Profil du candidat</h2>
                            <div class="liste-info">
                                <div><strong class="lbl">E-mail</strong><span class="val"><?= e($detail['email']) ?></span></div>
                                <div><strong class="lbl">Téléphone</strong><span class="val"><?= e($detail['telephone'] ?: 'Non renseigné') ?></span></div>
                                <div><strong class="lbl">Compétences</strong><span class="val"><?= nl2br(e($detail['competences'] ?: 'Non renseignées')) ?></span></div>
                                <div><strong class="lbl">Expérience</strong><span class="val"><?= nl2br(e($detail['experience'] ?: 'Non renseignée')) ?></span></div>
                                <div><strong class="lbl">Formation</strong><span class="val"><?= nl2br(e($detail['formation'] ?: 'Non renseignée')) ?></span></div>
                            </div>
                            <p style="margin:18px 0 0"><a class="bouton secondaire" href="<?= APP_BASE . e($detail['cv']) ?>" target="_blank" rel="noopener"><?= ico('file') ?> Ouvrir le CV</a></p>
                        </div>

                        <div class="bloc">
                            <h2><?= ico('mail') ?> Lettre de motivation</h2>
                            <p class="texte-riche"><?= nl2br(e($detail['lettre_motivation'])) ?></p>
                        </div>
                    </div>

                    <div class="bloc bloc-statut lateral-sticky">
                        <h2><?= ico('check') ?> Changer le statut</h2>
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

                            <button type="submit" class="bouton" style="margin-top:10px"><?= ico('check') ?> Enregistrer</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <!-- ========== VUE LISTE ========== -->
            <?php if ($erreur): ?><p class="erreur"><?= e($erreur) ?></p><?php endif; ?>

            <?php if ($offreFiltre): ?>
                <p class="bloc discret" style="padding:14px 20px"><?= ico('briefcase') ?> Offre : <strong><?= e($offreFiltre['titre']) ?></strong>
                    · <a href="candidatures.php">Voir toutes les candidatures</a></p>
            <?php endif; ?>

            <?php if (!$candidatures && !$erreur): ?>
                <?= vide('Aucune candidature reçue', 'Les candidatures apparaîtront ici dès que des candidats postuleront à vos offres.') ?>
            <?php elseif ($candidatures): ?>
                <?php $presents = array_unique(array_column($candidatures, 'statut')); ?>
                <div class="puces-filtre" data-cible="#tableau-cand">
                    <button type="button" class="actif" data-valeur="">Toutes (<?= count($candidatures) ?>)</button>
                    <?php foreach (STATUTS_ORDRE as $cle): if (in_array($cle, $presents, true)): ?>
                        <button type="button" data-valeur="<?= e($cle) ?>"><?= e(STATUTS_TITRE[$cle] ?? $cle) ?></button>
                    <?php endif; endforeach; if (in_array('refusee', $presents, true)): ?>
                        <button type="button" data-valeur="refusee"><?= e(STATUTS_TITRE['refusee']) ?></button>
                    <?php endif; ?>
                </div>
                <div class="tableau">
                    <table id="tableau-cand">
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
                                <tr data-ligne data-statut="<?= e($c['statut']) ?>">
                                    <td><div class="cellule-user"><?= avatar($c['prenom'], $c['nom']) ?><?= e($c['prenom'] . ' ' . $c['nom']) ?></div></td>
                                    <td><?= e($c['titre']) ?></td>
                                    <td><?= e(date('d/m/Y', strtotime($c['date_candidature']))) ?></td>
                                    <td><?= badge_statut($c['statut'], $libelles[$c['statut']] ?? $c['statut']) ?></td>
                                    <td>
                                        <?php if ($c['statut'] === 'entretien_planifie' && $c['date_entretien']): ?>
                                            <?= e(date('d/m/Y à H:i', strtotime($c['date_entretien']))) ?>
                                        <?php else: ?>
                                            <span class="discret">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><a class="bouton secondaire petit" href="candidatures.php?voir=<?= (int)$c['id_candidature'] . $suffixe ?>"><?= ico('eye') ?> Voir</a></td>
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
