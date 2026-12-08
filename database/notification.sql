CREATE TABLE IF NOT EXISTS notification (
    id_notification INT AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur  INT NOT NULL,
    type            VARCHAR(40)  NOT NULL,
    message         VARCHAR(255) NOT NULL,
    lien            VARCHAR(255) NULL,
    est_lue         TINYINT(1)   NOT NULL DEFAULT 0,
    date_creation   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notif_user (id_utilisateur, est_lue),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
);
