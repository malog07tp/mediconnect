// vérif côté navigateur juste pour aider le candidat, le serveur revérifie tout de toute façon
document.getElementById('formCandidature').addEventListener('submit', function (e) {
    const messages = {
        nom: 'Indiquez votre nom.',
        prenom: 'Indiquez votre prénom.',
        date_naissance: 'Indiquez une date de naissance valide (16 ans minimum).',
        lieu_naissance: 'Indiquez votre lieu de naissance.',
        num_secu: 'Le numéro de sécurité sociale fait 15 caractères (sans espaces).',
        adresse: 'Indiquez votre adresse.',
        code_postal: 'Le code postal fait 5 chiffres.',
        ville: 'Indiquez votre ville.',
        email: 'Indiquez une adresse mail valide.',
        telephone: 'Indiquez un numéro de téléphone valide (ex. 06 12 34 56 78).',
        diplome: 'Choisissez votre niveau de diplôme.'
    };

    const erreurs = [];
    for (const champ of this.querySelectorAll('input:not([type=hidden]), select')) {
        champ.classList.remove('invalide');
        if (!champ.checkValidity()) {
            champ.classList.add('invalide');
            erreurs.push(messages[champ.name]);
        }
    }

    const zone = document.getElementById('erreurs');
    zone.textContent = '';
    if (erreurs.length > 0) {
        e.preventDefault();
        // textContent et pas innerHTML, comme ça rien ne peut s'exécuter
        for (const msg of erreurs) {
            const ligne = document.createElement('div');
            ligne.textContent = msg;
            zone.appendChild(ligne);
        }
        this.querySelector('.invalide').focus();
    }
});
