CREATE DATABASE IF NOT EXISTS mediconnect
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE mediconnect;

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
