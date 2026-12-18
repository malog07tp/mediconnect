<?php
session_start();
require __DIR__ . '/db.php';

const DIPLOMES = ['Sans diplôme', 'CAP/BEP', 'Bac', 'Bac+2', 'Bac+3', 'Bac+5', 'Doctorat'];

function retour(array $erreurs, array $valeurs): void
{
    $_SESSION['erreurs'] = $erreurs;
    $_SESSION['valeurs'] = $valeurs;
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// csrf : si le jeton manque ou est faux on refuse direct
if (empty($_POST['csrf']) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
    http_response_code(403);
    exit('Requête refusée. Rechargez la page du formulaire et réessayez.');
}

$champs = ['nom', 'prenom', 'date_naissance', 'lieu_naissance', 'num_secu', 'adresse',
           'code_postal', 'ville', 'email', 'telephone', 'diplome'];
$v = [];
foreach ($champs as $c) {
    $v[$c] = trim((string)($_POST[$c] ?? ''));
}
// on enlève les espaces / points / tirets du tel et du n° de sécu avant de vérifier
$v['telephone'] = preg_replace('/[ .\-]/', '', $v['telephone']);
$v['num_secu'] = strtoupper(str_replace(' ', '', $v['num_secu']));

$e = [];

// on revérifie TOUT, le navigateur peut avoir été contourné
foreach (['nom' => 'le nom', 'prenom' => 'le prénom', 'lieu_naissance' => 'le lieu de naissance', 'ville' => 'la ville'] as $c => $lib) {
    if ($v[$c] === '' || mb_strlen($v[$c]) > 100) {
        $e[] = "Indiquez $lib (100 caractères maximum).";
    }
}
if ($v['adresse'] === '' || mb_strlen($v['adresse']) > 255) {
    $e[] = 'Indiquez votre adresse (255 caractères maximum).';
}

$d = DateTime::createFromFormat('!Y-m-d', $v['date_naissance']);
if (!$d || $d->format('Y-m-d') !== $v['date_naissance'] || $d > new DateTime('-16 years') || $d < new DateTime('1940-01-01')) {
    $e[] = 'Indiquez une date de naissance valide (16 ans minimum).';
}

if (!preg_match('/^[12][0-9]{4}(2[AB]|[0-9]{2})[0-9]{8}$/', $v['num_secu'])) {
    $e[] = 'Le numéro de sécurité sociale doit faire 15 caractères.';
}
if (!preg_match('/^[0-9]{5}$/', $v['code_postal'])) {
    $e[] = 'Le code postal doit faire 5 chiffres.';
}
if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 254) {
    $e[] = 'Indiquez une adresse mail valide.';
}
if (!preg_match('/^(\+33|0)[1-9][0-9]{8}$/', $v['telephone'])) {
    $e[] = 'Indiquez un numéro de téléphone valide.';
}
if (!in_array($v['diplome'], DIPLOMES, true)) {
    $e[] = 'Choisissez un niveau de diplôme dans la liste.';
}

if ($e) {
    retour($e, $v);
}

try {
    // requête préparée : les valeurs partent à part, elles peuvent jamais être lues comme du sql
    $sql = 'INSERT INTO candidatures (nom, prenom, date_naissance, lieu_naissance, diplome, adresse,
                                      code_postal, ville, email, num_secu, telephone)
            VALUES (:nom, :prenom, :date_naissance, :lieu_naissance, :diplome, :adresse,
                    :code_postal, :ville, :email, :num_secu, :telephone)';
    $req = connexion()->prepare($sql);
    $req->execute($v);
} catch (PDOException $ex) {
    // le détail technique va dans le journal du serveur, pas à l'écran
    error_log('candidature : ' . $ex->getMessage());
    retour(['Votre candidature n\'a pas pu être enregistrée. Réessayez plus tard.'], $v);
}

// nouveau jeton pour pas pouvoir renvoyer deux fois le même formulaire
$_SESSION['csrf'] = bin2hex(random_bytes(32));
$_SESSION['succes'] = true;
header('Location: merci.php');
exit;
