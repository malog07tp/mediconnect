CREATE DATABASE IF NOT EXISTS mediconnect
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE mediconnect;

DROP TABLE IF EXISTS journal;
DROP TABLE IF EXISTS candidatures;

CREATE TABLE candidatures (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  prenom VARCHAR(100) NOT NULL,
  date_naissance DATE NOT NULL,
  lieu_naissance VARCHAR(100) NOT NULL,
  diplome ENUM('Sans diplôme','CAP/BEP','Bac','Bac+2','Bac+3','Bac+5','Doctorat') NOT NULL,
  -- adresse coupée en 3 sinon on peut pas vérifier le code postal
  adresse VARCHAR(255) NOT NULL,
  code_postal CHAR(5) NOT NULL,
  ville VARCHAR(100) NOT NULL,
  email VARCHAR(254) NOT NULL,
  -- en texte car 13 chiffres + clé de 2, et y'a 2A/2B pour la corse
  num_secu CHAR(15) NOT NULL,
  telephone VARCHAR(20) NOT NULL,
  -- juste le chemin du pdf, le fichier est stocké hors du site
  cv_chemin VARCHAR(255) NULL,
  date_depot DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
-- innodb c'est le moteur qui range les données, il gère les transactions et se répare tout seul si ça plante
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- comptes pour se connecter (candidat, rh, admin)
DROP TABLE IF EXISTS comptes;
CREATE TABLE comptes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  login VARCHAR(50) NOT NULL UNIQUE,
  -- on garde que le hash de password_hash, le sel est déjà dedans donc pas de clé à stocker
  mot_de_passe_hash VARCHAR(255) NOT NULL,
  role ENUM('candidat','rh','admin') NOT NULL,
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- journal des actions faites dans l'appli (dépôt, consultation, export, suppression, connexion)
-- l'appli peut juste ajouter des lignes, jamais les modifier ni les effacer (voir utilisateur_app.sql)
CREATE TABLE journal (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  date_action DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- null quand c'est un candidat qui dépose sans compte
  login VARCHAR(50) NULL,
  role ENUM('candidat','rh','admin') NULL,
  action ENUM('depot','consultation','export','suppression','connexion','echec_connexion','refus') NOT NULL,
  -- pas de clé étrangère : sinon on pourrait plus supprimer une candidature, ou la trace partirait avec
  candidature_id INT UNSIGNED NULL,
  -- 45 pour que ça rentre aussi en ipv6
  ip VARCHAR(45) NOT NULL,
  -- jamais de donnée du candidat ici (pas de nom, pas de n° de sécu), juste l'id
  detail VARCHAR(255) NULL,
  INDEX (date_action),
  INDEX (candidature_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
