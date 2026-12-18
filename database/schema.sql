CREATE DATABASE IF NOT EXISTS parrainage CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE parrainage;

CREATE TABLE annees_academiques (
 id_annee BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 libelle VARCHAR(9) NOT NULL UNIQUE,
 est_active TINYINT(1) NOT NULL DEFAULT 0,
 actif_unique TINYINT GENERATED ALWAYS AS (IF(est_active=1,1,NULL)) STORED,
 UNIQUE KEY uq_annee_active(actif_unique), CHECK(est_active IN(0,1))
) ENGINE=InnoDB;
CREATE TABLE filieres (
 id_filiere BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 code VARCHAR(20) NOT NULL UNIQUE, libelle VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB;
CREATE TABLE centres_interet (
 id_centre BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 libelle VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;
CREATE TABLE etudiants (
 id_etudiant BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_permanent VARCHAR(50) NOT NULL,
 id_annee BIGINT UNSIGNED NOT NULL,
 id_filiere BIGINT UNSIGNED NOT NULL,
 nom VARCHAR(100) NOT NULL, prenom VARCHAR(120) NOT NULL,
 email VARCHAR(190) NULL, telephone VARCHAR(30) NULL,
 niveau ENUM('L1','L2') NOT NULL,
 mot_de_passe_hash VARCHAR(255) NULL,
 statut_activation ENUM('non_requis','a_verifier','en_attente_code','actif','bloque') NOT NULL DEFAULT 'non_requis',
 code_activation_hash VARCHAR(255) NULL, code_expiration DATETIME NULL,
 activation_demande_at DATETIME NULL, activation_validateur_id BIGINT UNSIGNED NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_etudiant_campagne(id_permanent,id_annee),
 KEY idx_etudiant_perimetre(id_annee,id_filiere,niveau),
 CONSTRAINT fk_etudiant_annee FOREIGN KEY(id_annee) REFERENCES annees_academiques(id_annee),
 CONSTRAINT fk_etudiant_filiere FOREIGN KEY(id_filiere) REFERENCES filieres(id_filiere)
) ENGINE=InnoDB;
CREATE TABLE etudiant_centres_interet (
 id_etudiant BIGINT UNSIGNED NOT NULL,
 id_centre BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(id_etudiant,id_centre),
 CONSTRAINT fk_eci_etudiant FOREIGN KEY(id_etudiant) REFERENCES etudiants(id_etudiant) ON DELETE CASCADE,
 CONSTRAINT fk_eci_centre FOREIGN KEY(id_centre) REFERENCES centres_interet(id_centre) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE administrateurs (
 id_admin BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 email VARCHAR(190) NOT NULL UNIQUE, nom VARCHAR(100) NOT NULL, prenom VARCHAR(120) NOT NULL,
 role ENUM('super_admin','organisateur') NOT NULL,
 id_filiere BIGINT UNSIGNED NULL, mot_de_passe_hash VARCHAR(255) NOT NULL,
 actif TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_admin_filiere FOREIGN KEY(id_filiere) REFERENCES filieres(id_filiere),
 CHECK((role='super_admin' AND id_filiere IS NULL) OR (role='organisateur' AND id_filiere IS NOT NULL)), CHECK(actif IN(0,1))
) ENGINE=InnoDB;
ALTER TABLE etudiants ADD CONSTRAINT fk_etudiant_validateur FOREIGN KEY(activation_validateur_id) REFERENCES administrateurs(id_admin) ON DELETE SET NULL;
CREATE TABLE parrainages (
 id_parrainage BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_annee BIGINT UNSIGNED NOT NULL, id_parrain BIGINT UNSIGNED NOT NULL, id_filleul BIGINT UNSIGNED NOT NULL,
 source_attribution ENUM('auto','manuel') NOT NULL DEFAULT 'auto', est_repli TINYINT(1) NOT NULL DEFAULT 0,
 date_attribution TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_filleul_annee(id_filleul,id_annee), KEY idx_parrain_charge(id_parrain,id_annee),
 CONSTRAINT fk_parrainage_annee FOREIGN KEY(id_annee) REFERENCES annees_academiques(id_annee),
 CONSTRAINT fk_parrain FOREIGN KEY(id_parrain) REFERENCES etudiants(id_etudiant),
 CONSTRAINT fk_filleul FOREIGN KEY(id_filleul) REFERENCES etudiants(id_etudiant),
 CHECK(id_parrain<>id_filleul), CHECK(est_repli IN(0,1))
) ENGINE=InnoDB;
CREATE TABLE journal_evenements (
 id_evenement BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nom_evenement VARCHAR(80) NOT NULL,
 id_annee BIGINT UNSIGNED NULL, acteur_type ENUM('public','super_admin','organisateur','system') NOT NULL,
 acteur_id BIGINT UNSIGNED NULL, meta_json JSON NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_journal_date(created_at), KEY idx_journal_nom(nom_evenement),
 CONSTRAINT fk_journal_annee FOREIGN KEY(id_annee) REFERENCES annees_academiques(id_annee) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE tentatives_limitation (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, cle_hash CHAR(64) NOT NULL, action VARCHAR(40) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY idx_rate_limit(cle_hash,action,created_at)
) ENGINE=InnoDB;
CREATE TABLE parametres_systeme(cle VARCHAR(80) PRIMARY KEY,valeur TEXT NULL) ENGINE=InnoDB;
INSERT INTO parametres_systeme(cle,valeur) VALUES('setup_done','0');
INSERT INTO centres_interet(libelle) VALUES('Informatique'),('Entrepreneuriat'),('Lecture'),('Sport'),('Musique'),('Culture'),('Sciences'),('Autre');
DELIMITER $$
CREATE TRIGGER trg_parrainage_bi BEFORE INSERT ON parrainages FOR EACH ROW
BEGIN
 DECLARE pn VARCHAR(2); DECLARE fn VARCHAR(2); DECLARE pa BIGINT UNSIGNED; DECLARE fa BIGINT UNSIGNED; DECLARE pf BIGINT UNSIGNED; DECLARE ff BIGINT UNSIGNED;
 SELECT niveau,id_annee,id_filiere INTO pn,pa,pf FROM etudiants WHERE id_etudiant=NEW.id_parrain;
 SELECT niveau,id_annee,id_filiere INTO fn,fa,ff FROM etudiants WHERE id_etudiant=NEW.id_filleul;
 IF pn<>'L2' OR fn<>'L1' OR pa<>NEW.id_annee OR fa<>NEW.id_annee OR ((pf<>ff) AND NEW.est_repli<>1) OR ((pf=ff) AND NEW.est_repli<>0) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Parrainage invalide : L2/L1, campagne et repli requis'; END IF;
END$$
CREATE TRIGGER trg_parrainage_bu BEFORE UPDATE ON parrainages FOR EACH ROW
BEGIN
 DECLARE pn VARCHAR(2); DECLARE fn VARCHAR(2); DECLARE pa BIGINT UNSIGNED; DECLARE fa BIGINT UNSIGNED; DECLARE pf BIGINT UNSIGNED; DECLARE ff BIGINT UNSIGNED;
 SELECT niveau,id_annee,id_filiere INTO pn,pa,pf FROM etudiants WHERE id_etudiant=NEW.id_parrain;
 SELECT niveau,id_annee,id_filiere INTO fn,fa,ff FROM etudiants WHERE id_etudiant=NEW.id_filleul;
 IF pn<>'L2' OR fn<>'L1' OR pa<>NEW.id_annee OR fa<>NEW.id_annee OR ((pf<>ff) AND NEW.est_repli<>1) OR ((pf=ff) AND NEW.est_repli<>0) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Parrainage invalide : L2/L1, campagne et repli requis'; END IF;
END$$
DELIMITER ;
