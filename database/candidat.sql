CREATE TABLE IF NOT EXISTS profil_candidat (
    id_candidat    INT AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur INT NOT NULL UNIQUE,
    photo          VARCHAR(255),
    cv             VARCHAR(255),
    competences    TEXT,
    experience     TEXT,
    formation      TEXT,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
);