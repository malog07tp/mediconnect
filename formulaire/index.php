<?php
session_start();

// jeton csrf : un nombre au hasard gardé en session, on le revérifie dans traitement.php
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// il faut avoir au moins 16 ans pour postuler
$dateMax = date('Y-m-d', strtotime('-16 years'));

// erreurs et valeurs renvoyées par traitement.php (une seule fois)
$erreurs = $_SESSION['erreurs'] ?? [];
$valeurs = $_SESSION['valeurs'] ?? [];
unset($_SESSION['erreurs'], $_SESSION['valeurs']);

// htmlspecialchars partout à l'affichage, sinon un <script> tapé par le candidat s'exécuterait (xss)
function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
function val(array $valeurs, string $c): string
{
    return h($valeurs[$c] ?? '');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MEDICONNECT - Déposer une candidature</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main>
    <h1>Déposer une candidature</h1>
    <p class="aide">Les champs marqués d'une <span class="obl">*</span> sont obligatoires.</p>

    <form action="traitement.php" method="post" id="formCandidature" novalidate>
        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">

        <fieldset>
            <legend>Identité</legend>

            <label for="nom">Nom <span class="obl">*</span></label>
            <input type="text" id="nom" name="nom" value="<?= val($valeurs, 'nom') ?>" required maxlength="100" autocomplete="family-name">

            <label for="prenom">Prénom <span class="obl">*</span></label>
            <input type="text" id="prenom" name="prenom" value="<?= val($valeurs, 'prenom') ?>" required maxlength="100" autocomplete="given-name">

            <label for="date_naissance">Date de naissance <span class="obl">*</span></label>
            <input type="date" id="date_naissance" name="date_naissance" value="<?= val($valeurs, 'date_naissance') ?>" required min="1940-01-01" max="<?= $dateMax ?>">

            <label for="lieu_naissance">Lieu de naissance <span class="obl">*</span></label>
            <input type="text" id="lieu_naissance" name="lieu_naissance" value="<?= val($valeurs, 'lieu_naissance') ?>" required maxlength="100">

            <label for="num_secu">Numéro de sécurité sociale <span class="obl">*</span></label>
            <input type="text" id="num_secu" name="num_secu" value="<?= val($valeurs, 'num_secu') ?>" required maxlength="15"
                   pattern="[12][0-9]{4}(2[ABab]|[0-9]{2})[0-9]{8}" placeholder="15 caractères, sans espaces">
        </fieldset>

        <fieldset>
            <legend>Coordonnées</legend>

            <label for="adresse">Adresse <span class="obl">*</span></label>
            <input type="text" id="adresse" name="adresse" value="<?= val($valeurs, 'adresse') ?>" required maxlength="255" autocomplete="street-address">

            <label for="code_postal">Code postal <span class="obl">*</span></label>
            <input type="text" id="code_postal" name="code_postal" value="<?= val($valeurs, 'code_postal') ?>" required pattern="[0-9]{5}" maxlength="5" inputmode="numeric">

            <label for="ville">Ville <span class="obl">*</span></label>
            <input type="text" id="ville" name="ville" value="<?= val($valeurs, 'ville') ?>" required maxlength="100">

            <label for="email">Adresse mail <span class="obl">*</span></label>
            <input type="email" id="email" name="email" value="<?= val($valeurs, 'email') ?>" required maxlength="254" autocomplete="email">

            <label for="telephone">Téléphone <span class="obl">*</span></label>
            <input type="tel" id="telephone" name="telephone" value="<?= val($valeurs, 'telephone') ?>" required maxlength="20"
                   pattern="(\+33|0)[1-9]([ .\-]?[0-9]{2}){4}" placeholder="06 12 34 56 78">
        </fieldset>

        <fieldset>
            <legend>Parcours</legend>

            <label for="diplome">Niveau de diplôme <span class="obl">*</span></label>
            <select id="diplome" name="diplome" required>
                <option value="">-- Choisir --</option>
                <option<?= ($valeurs['diplome'] ?? '') === 'Sans diplôme' ? ' selected' : '' ?>>Sans diplôme</option>
                <option<?= ($valeurs['diplome'] ?? '') === 'CAP/BEP' ? ' selected' : '' ?>>CAP/BEP</option>
                <option<?= ($valeurs['diplome'] ?? '') === 'Bac' ? ' selected' : '' ?>>Bac</option>
                <option<?= ($valeurs['diplome'] ?? '') === 'Bac+2' ? ' selected' : '' ?>>Bac+2</option>
                <option<?= ($valeurs['diplome'] ?? '') === 'Bac+3' ? ' selected' : '' ?>>Bac+3</option>
                <option<?= ($valeurs['diplome'] ?? '') === 'Bac+5' ? ' selected' : '' ?>>Bac+5</option>
                <option<?= ($valeurs['diplome'] ?? '') === 'Doctorat' ? ' selected' : '' ?>>Doctorat</option>
            </select>
        </fieldset>

        <section class="info-rgpd">
            <h2>Vos données</h2>
            <p>MEDICONNECT (responsable de traitement : M. Grospire) utilise ces informations uniquement pour étudier votre candidature.
               Elles sont accessibles au service RH et conservées 2 ans au plus après le dernier contact, puis supprimées.
               Vous pouvez y accéder, les faire corriger ou les faire effacer en écrivant à <a href="mailto:rgpd@mediconnect.fr">rgpd@mediconnect.fr</a>.</p>
        </section>

        <div id="erreurs" class="erreurs" role="alert">
            <?php foreach ($erreurs as $msg): ?>
                <div><?= h($msg) ?></div>
            <?php endforeach; ?>
        </div>

        <button type="submit">Envoyer ma candidature</button>
    </form>
</main>
<script src="validation.js"></script>
</body>
</html>
