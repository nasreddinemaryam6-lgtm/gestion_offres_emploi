CREATE TABLE IF NOT EXISTS candidature (
    id_candidature    INT AUTO_INCREMENT PRIMARY KEY,
    id_candidat       INT NOT NULL,
    id_offre          INT NOT NULL,
    cv                VARCHAR(255) NOT NULL,
    lettre_motivation TEXT NOT NULL,
    date_candidature  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut            ENUM('envoyee','en_examen','preselectionnee','entretien_planifie','acceptee','refusee') NOT NULL DEFAULT 'envoyee',
    date_entretien    DATETIME NULL,
    UNIQUE (id_candidat, id_offre),
    FOREIGN KEY (id_candidat) REFERENCES profil_candidat(id_candidat) ON DELETE CASCADE,
    FOREIGN KEY (id_offre) REFERENCES offre_emploi(id_offre) ON DELETE CASCADE
);