<?php
// $compte = 'app' pour le formulaire et la connexion, 'gestion' pour les pages rh / admin
function connexion(string $compte = 'app'): PDO
{
    $nom = $compte === 'gestion' ? 'config.gestion.local.php' : 'config.local.php';
    // sur srv-lamp les mots de passe sont dans /etc/mediconnect, hors du site
    // en local on garde le fichier à côté (ignoré par git)
    $fichier = is_readable('/etc/mediconnect/' . $nom) ? '/etc/mediconnect/' . $nom : __DIR__ . '/' . $nom;
    $conf = require $fichier;

    return new PDO($conf['dsn'], $conf['user'], $conf['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        // vraies requêtes préparées côté mysql, pas simulées par php
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}
