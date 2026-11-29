<?php
require '../includes/auth.php';
exigerRole('candidat');
?>
<meta charset="UTF-8">
<h1>Espace candidat</h1>
<p>Bienvenue <?= htmlspecialchars($_SESSION['prenom']) ?></p>
<a href="../profil.php">Mon profil</a> |
<a href="../logout.php">Se déconnecter</a>