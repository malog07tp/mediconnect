<?php
session_start();
if (empty($_SESSION['succes'])) {
    header('Location: index.php');
    exit;
}
unset($_SESSION['succes']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MEDICONNECT - Candidature envoyée</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main>
    <h1>Candidature envoyée</h1>
    <p>Merci, votre candidature a bien été enregistrée. Le service RH vous recontactera.</p>
    <p class="aide">Vos données sont conservées 2 ans au plus. Pour y accéder, les corriger ou les faire effacer : <a href="mailto:rgpd@mediconnect.fr">rgpd@mediconnect.fr</a>.</p>
</main>
</body>
</html>
