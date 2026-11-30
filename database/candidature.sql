USE gestion_emploi;

CREATE TABLE IF NOT EXISTS candidature (
    id_candidature INT AUTO_INCREMENT PRIMARY KEY,
    id_offre INT NOT NULL,
    id_candidat INT NOT NULL,
    message TEXT,
    statut ENUM('en_attente', 'acceptee', 'refusee')
        NOT NULL DEFAULT 'en_attente',
    date_candidature DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_candidature_offre_candidat (id_offre, id_candidat),

    FOREIGN KEY (id_offre)
        REFERENCES offre_emploi(id_offre) ON DELETE CASCADE,
    FOREIGN KEY (id_candidat)
        REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;