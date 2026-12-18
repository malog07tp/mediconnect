-- 2 comptes sql, chacun avec juste ce qu'il lui faut (moindre privilège)
-- remplacer les CHANGER_MOI par de vrais mots de passe sur le serveur, jamais dans le git
-- à lancer en root après schema.sql : sudo mariadb < utilisateur_app.sql

-- formulaire public + page de connexion
CREATE USER IF NOT EXISTS 'mediconnect_app'@'localhost' IDENTIFIED BY 'CHANGER_MOI_APP';
GRANT INSERT ON mediconnect.candidatures TO 'mediconnect_app'@'localhost';
-- pour vérifier le login et le hash du mot de passe à la connexion
GRANT SELECT ON mediconnect.comptes TO 'mediconnect_app'@'localhost';
-- pas le droit d'écrire id ni date_action : c'est le serveur qui met la date, on peut pas antidater une trace
GRANT INSERT (login, role, action, candidature_id, ip, detail) ON mediconnect.journal TO 'mediconnect_app'@'localhost';

-- pages rh et admin : la différence entre rh et admin se fait dans l'appli (rôle en session)
CREATE USER IF NOT EXISTS 'mediconnect_gestion'@'localhost' IDENTIFIED BY 'CHANGER_MOI_GESTION';
GRANT SELECT, DELETE ON mediconnect.candidatures TO 'mediconnect_gestion'@'localhost';
-- SELECT pour que l'admin puisse consulter et exporter le journal
GRANT SELECT, INSERT (login, role, action, candidature_id, ip, detail) ON mediconnect.journal TO 'mediconnect_gestion'@'localhost';

-- aucun des 2 comptes a UPDATE ou DELETE sur journal : la trace peut pas être effacée par l'appli
FLUSH PRIVILEGES;
