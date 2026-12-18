-- =====================================================================
--  Compte MySQL utilisé par le PHP : seulement les droits nécessaires
--  (pas de DROP, pas de CREATE, pas d'accès aux autres bases).
--  Sur le serveur Linux, changer le mot de passe ici ET dans config/config.php.
-- =====================================================================
DROP USER IF EXISTS 'futamphi_app'@'localhost';
CREATE USER 'futamphi_app'@'localhost' IDENTIFIED BY 'MOT_DE_PASSE_MYSQL_A_REMPLACER';
GRANT SELECT, INSERT, UPDATE, DELETE ON futamphi.* TO 'futamphi_app'@'localhost';
FLUSH PRIVILEGES;
