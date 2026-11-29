<?php
require '../includes/auth.php';
exigerRole('admin');
?>
<meta charset="UTF-8">
<h1>Espace administrateur</h1>
<p>Bienvenue <?= htmlspecialchars($_SESSION['prenom']) ?></p>
<a href="utilisateurs.php">Gérer les utilisateurs</a> |
<a href="entreprises.php">Valider les entreprises</a> |
<a href="categories.php">Gérer les catégories</a> |
<a href="offres.php">Superviser les offres</a> |
<a href="../profil.php">Mon profil</a> |
<a href="../logout.php">Se déconnecter</a>