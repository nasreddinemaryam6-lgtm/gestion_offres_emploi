<?php
require '../includes/auth.php';
exigerRole('candidat');
require '../includes/app.php';

entete('Espace candidat');
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <div class="banniere">
            <h1>Bonjour <?= e($_SESSION['prenom']) ?></h1>
            <p>Espace candidat</p>
        </div>
        <div class="bloc discret">Votre profil professionnel, la recherche d'offres et vos candidatures seront disponibles ici.</div>
    </main>
</body>
</html>
