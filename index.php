<?php
session_start();
require 'includes/app.php';

// Déjà connectée : aller directement à son espace
if (isset($_SESSION['id'])) {
    header('Location: accueil.php');
    exit;
}

entete('Accueil');
?>
<body>
    <header class="barre">
        <?php logo(); ?>
        <a class="bouton secondaire" href="register.php">Créer un compte</a>
    </header>

    <section class="hero">
        <h1>Trouvez l'emploi ou le talent qu'il vous faut</h1>
        <p><?= APP_NOM ?> réunit les candidats et les entreprises sur une même plateforme
           pour publier des offres, postuler en ligne et suivre les recrutements.</p>
        <a class="bouton" href="login.php">Se connecter</a>
    </section>

    <main class="fonctions">
        <div class="cartes">
            <div class="carte">
                <h2>Candidats</h2>
                <p>Créez votre profil, recherchez des offres, postulez et suivez vos candidatures.</p>
            </div>
            <div class="carte">
                <h2>Entreprises</h2>
                <p>Publiez vos offres, consultez les candidatures et sélectionnez les candidats.</p>
            </div>
            <div class="carte">
                <h2>Administration</h2>
                <p>Gérez les utilisateurs et les catégories, validez les entreprises et supervisez les offres.</p>
            </div>
        </div>
    </main>

    <footer><?= APP_NOM ?> - Projet académique</footer>
</body>
</html>
