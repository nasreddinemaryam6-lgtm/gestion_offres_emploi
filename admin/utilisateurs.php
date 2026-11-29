<?php
require '../includes/auth.php';
exigerRole('admin');
require '../config/db.php';

// Jeton de sécurité contre les requêtes forgées (CSRF)
if (empty($_SESSION['jeton'])) {
    $_SESSION['jeton'] = bin2hex(random_bytes(32));
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['jeton'], $_POST['jeton'] ?? '')) {
        die('Requête non valide.');
    }
    $id = (int) ($_POST['id'] ?? 0);

    if ($id === (int) $_SESSION['id']) {
        $message = 'Vous ne pouvez pas supprimer votre propre compte.';
    } else {
        $suppression = $pdo->prepare('DELETE FROM utilisateur WHERE id_utilisateur = ?');
        $suppression->execute([$id]);
        $message = $suppression->rowCount() ? 'Utilisateur supprimé.' : 'Utilisateur introuvable.';
    }
}

// Liste avec recherche
$recherche = trim($_GET['q'] ?? '');
$motif = "%$recherche%";
$requete = $pdo->prepare('SELECT * FROM utilisateur
    WHERE nom LIKE ? OR prenom LIKE ? OR email LIKE ?
    ORDER BY nom, prenom');
$requete->execute([$motif, $motif, $motif]);
$utilisateurs = $requete->fetchAll();

function e($texte) {
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Utilisateurs</title>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { border: 1px solid #ccc; padding: 8px; }
        td form { margin: 0; padding: 0; background: none; box-shadow: none; }
    </style>
</head>
<body>
    <h1>Gestion des utilisateurs</h1>
    <p><?= e($message) ?></p>

    <form method="get">
        <input type="text" name="q" placeholder="Nom, prénom ou e-mail" value="<?= e($recherche) ?>">
        <button type="submit">Rechercher</button>
    </form>

    <table>
        <tr><th>Nom</th><th>Prénom</th><th>E-mail</th><th>Rôle</th><th>Action</th></tr>
        <?php foreach ($utilisateurs as $u): ?>
        <tr>
            <td><?= e($u['nom']) ?></td>
            <td><?= e($u['prenom']) ?></td>
            <td><?= e($u['email']) ?></td>
            <td><?= e($u['role']) ?></td>
            <td>
                <?php if ((int) $u['id_utilisateur'] !== (int) $_SESSION['id']): ?>
                <form method="post" onsubmit="return confirm('Supprimer ce compte ?');">
                    <input type="hidden" name="jeton" value="<?= e($_SESSION['jeton']) ?>">
                    <input type="hidden" name="id" value="<?= (int) $u['id_utilisateur'] ?>">
                    <button type="submit">Supprimer</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>

    <p><a href="index.php">Retour</a></p>
</body>
</html>