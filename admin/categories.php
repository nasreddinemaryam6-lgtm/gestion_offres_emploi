<?php
require '../includes/auth.php';
exigerRole('admin');
require '../config/db.php';
require '../includes/app.php';

if (empty($_SESSION['jeton'])) {
    $_SESSION['jeton'] = bin2hex(random_bytes(32));
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['jeton'], $_POST['jeton'] ?? '')) {
        die('Requête non valide.');
    }
    $action  = $_POST['action'] ?? '';
    $id      = (int) ($_POST['id'] ?? 0);
    $libelle = trim($_POST['libelle'] ?? '');

    try {
        if ($action === 'supprimer') {
            $r = $pdo->prepare('DELETE FROM categorie WHERE id_categorie = ?');
            $r->execute([$id]);
            $message = 'Catégorie supprimée.';
        } elseif ($libelle === '') {
            $message = 'Le nom est obligatoire.';
        } elseif ($action === 'ajouter') {
            $r = $pdo->prepare('INSERT INTO categorie (libelle) VALUES (?)');
            $r->execute([$libelle]);
            $message = 'Catégorie ajoutée.';
        } elseif ($action === 'modifier') {
            $r = $pdo->prepare('UPDATE categorie SET libelle = ? WHERE id_categorie = ?');
            $r->execute([$libelle, $id]);
            $message = 'Catégorie modifiée.';
        }
    } catch (PDOException $ex) {
        if ($ex->getCode() !== '23000') throw $ex;
        $message = $action === 'supprimer'
            ? 'Impossible : cette catégorie est utilisée par des offres.'
            : 'Cette catégorie existe déjà.';
    }
}

$categories = $pdo->query('SELECT * FROM categorie ORDER BY libelle')->fetchAll();

entete('Catégories');
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <h1>Catégories d'emploi</h1>
        <?php if ($message): ?><p class="bloc"><?= e($message) ?></p><?php endif; ?>

        <form method="post" class="bloc ligne">
            <input type="hidden" name="jeton" value="<?= e($_SESSION['jeton']) ?>">
            <input type="text" name="libelle" placeholder="Nouvelle catégorie" maxlength="80" required>
            <button type="submit" name="action" value="ajouter">Ajouter</button>
        </form>

        <?php foreach ($categories as $c): ?>
        <form method="post" class="bloc ligne">
            <input type="hidden" name="jeton" value="<?= e($_SESSION['jeton']) ?>">
            <input type="hidden" name="id" value="<?= (int) $c['id_categorie'] ?>">
            <input type="text" name="libelle" value="<?= e($c['libelle']) ?>" maxlength="80" required>
            <button type="submit" name="action" value="modifier" class="secondaire">Modifier</button>
            <button type="submit" name="action" value="supprimer" class="danger"
                    onclick="return confirm('Supprimer cette catégorie ?');">Supprimer</button>
        </form>
        <?php endforeach; ?>
    </main>
</body>
</html>
