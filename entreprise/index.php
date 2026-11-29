<?php
require '../includes/auth.php';
exigerRole('entreprise');
require '../includes/app.php';

entete('Espace entreprise');
?>
<body>
    <?php include '../includes/nav.php'; ?>
    <main>
        <div class="banniere">
            <h1>Bonjour <?= e($_SESSION['prenom']) ?></h1>
            <p>Espace entreprise</p>
        </div>
        <div class="bloc discret">Le profil de votre entreprise, vos offres et les candidatures reçues seront disponibles ici.</div>
    </main>
</body>
</html>
