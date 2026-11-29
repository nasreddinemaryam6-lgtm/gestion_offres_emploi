CREATE TABLE IF NOT EXISTS entreprise (
    id_entreprise    INT AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur   INT NOT NULL UNIQUE,
    nom              VARCHAR(100) NOT NULL,
    logo             VARCHAR(255),
    description      TEXT,
    adresse          VARCHAR(255),
    site_web         VARCHAR(255),
    secteur_activite VARCHAR(100),
    est_validee      TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
);