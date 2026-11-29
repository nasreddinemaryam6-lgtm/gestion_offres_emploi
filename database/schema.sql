CREATE DATABASE IF NOT EXISTS gestion_emploi CHARACTER SET utf8mb4;
USE gestion_emploi;

CREATE TABLE IF NOT EXISTS utilisateur (
    id_utilisateur INT AUTO_INCREMENT PRIMARY KEY,
    nom            VARCHAR(50)  NOT NULL,
    prenom         VARCHAR(50)  NOT NULL,
    email          VARCHAR(100) NOT NULL UNIQUE,
    mot_de_passe   VARCHAR(255) NOT NULL,
    telephone      VARCHAR(20),
    role           ENUM('admin','candidat','entreprise') NOT NULL
);