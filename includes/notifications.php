<?php
// Notifications dans l'application : une ligne par message, destinée à un utilisateur.
// Ces fonctions ne bloquent JAMAIS l'action principale : en cas d'erreur, elles se taisent.

function notifier(PDO $pdo, $idUtilisateur, $type, $message, $lien = null) {
    try {
        $stmt = $pdo->prepare('INSERT INTO notification (id_utilisateur, type, message, lien) VALUES (?, ?, ?, ?)');
        $stmt->execute([(int) $idUtilisateur, $type, mb_substr($message, 0, 255), $lien]);
    } catch (PDOException $ex) {
        // table absente ou erreur : on ignore pour ne pas casser la page
    }
}

function notifierAdmins(PDO $pdo, $type, $message, $lien = null) {
    try {
        $ids = $pdo->query("SELECT id_utilisateur FROM utilisateur WHERE role = 'admin'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($ids as $id) {
            notifier($pdo, $id, $type, $message, $lien);
        }
    } catch (PDOException $ex) {
    }
}

function compterNotifications(PDO $pdo, $idUtilisateur) {
    try {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM notification WHERE id_utilisateur = ? AND est_lue = 0');
        $stmt->execute([(int) $idUtilisateur]);
        return (int) $stmt->fetchColumn();
    } catch (PDOException $ex) {
        return 0;
    }
}
