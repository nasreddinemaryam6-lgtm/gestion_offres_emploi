CREATE TABLE IF NOT EXISTS offre_emploi (
    id_offre             INT AUTO_INCREMENT PRIMARY KEY,
    id_entreprise        INT NOT NULL,
    id_categorie         INT NOT NULL,
    titre                VARCHAR(150) NOT NULL,
    description          TEXT NOT NULL,
    competences_requises TEXT,
    type_contrat         ENUM('CDI','CDD','Stage','Freelance','Temps partiel') NOT NULL,
    salaire              DECIMAL(10,2),
    localisation         VARCHAR(100) NOT NULL,
    date_limite          DATE NOT NULL,
    date_publication     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    est_active           TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (id_entreprise)
        REFERENCES entreprise(id_entreprise) ON DELETE CASCADE,
    FOREIGN KEY (id_categorie)
        REFERENCES categorie(id_categorie)
);