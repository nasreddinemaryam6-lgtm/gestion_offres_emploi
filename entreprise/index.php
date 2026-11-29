<?php
require '../includes/auth.php';
exigerRole('entreprise');
?>
<meta charset="UTF-8">
<h1>Espace entreprise</h1>
<p>Bienvenue <?= htmlspecialchars($_SESSION['prenom']) ?></p>
<a href="../profil.php">Mon profil</a> |
<a href="../logout.php">Se déconnecter</a>