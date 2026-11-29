<?php
// Réglages communs : changez le nom de l'application ici
const APP_NOM  = 'EmploiConnect';
const APP_BASE = '/gestion_offres_emploi/';

function e($texte) {
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}

function entete($titre) {
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . e($titre) . ' - ' . APP_NOM . '</title>'
       . '<link rel="icon" href="' . APP_BASE . 'assets/logo.svg">'
       . '<link rel="stylesheet" href="' . APP_BASE . 'assets/style.css"></head>';
}

function logo() {
    echo '<a class="logo" href="' . APP_BASE . 'index.php">'
       . '<img src="' . APP_BASE . 'assets/logo.svg" alt="" width="40" height="40">'
       . '<span>' . APP_NOM . '</span></a>';
}
