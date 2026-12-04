-- compte utilisé par le formulaire : il peut juste ajouter une candidature, rien d'autre
-- remplacer CHANGER_MOI par un vrai mot de passe (pas dans le git)

CREATE USER IF NOT EXISTS 'mediconnect_app'@'localhost' IDENTIFIED BY 'CHANGER_MOI';
GRANT INSERT ON mediconnect.candidatures TO 'mediconnect_app'@'localhost';
FLUSH PRIVILEGES;
