<?php
require '../includes/auth.php';
exigerRole('admin');
?>
<meta charset="UTF-8">
<h1>Espace administrateur</h1>
<p>Bienvenue <?= htmlspecialchars($_SESSION['prenom']) ?></p>
<a href="../profil.php">Mon profil</a> |
<a href="../logout.php">Se déconnecter</a>