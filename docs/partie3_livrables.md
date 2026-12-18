# Partie 3 — Formulaire de candidature (MEDICONNECT)

> **Responsable :** Malo Gicquel
> **Relecteur :** Aymen Idrissi
> **Références RGPD :** art. 5.1.c (minimisation), art. 5.1.d (exactitude), art. 5.1.f (intégrité et confidentialité), art. 13 (information), art. 25 (protection dès la conception), art. 32 (sécurité).
> **Rapport final :** section 4 « Formulaire et sécurité applicative ».

---

## 0. Vue d'ensemble

| Élément | Choix |
|---|---|
| Fichiers | `formulaire/index.php` (page), `traitement.php` (contrôle et enregistrement), `merci.php` (confirmation), `db.php` (connexion PDO), `validation.js`, `style.css` |
| Base | `mediconnect`, tables `candidatures`, `comptes`, `journal` (`sql/schema.sql`), en `utf8mb4` |
| Compte SQL du formulaire | `mediconnect_app`, droits minimaux (`sql/utilisateur_app.sql`) |
| Mots de passe SQL | `/etc/mediconnect/config.local.php` (`mediconnect_app`) et `config.gestion.local.php` (`mediconnect_gestion`) sur le serveur, hors du site et hors de Git ; `db.php` les lit à cet endroit |
| Serveur | `srv-lamp` (172.20.10.11), `https://mediconnect.local/`, Apache 2.4 + PHP 8.5 + MariaDB 11.8 (Partie 2) |

Le trajet d'une candidature (navigateur → Apache en HTTPS → PHP → MariaDB) est décrit par le diagramme de séquence `captures/partie3/00_sequence_depot_candidature.png`.

---

## 1. Formulaire et table SQL

Le formulaire reprend les champs du cahier des charges : nom, prénom, date et lieu de naissance, diplôme, adresse postale, adresse mail, numéro de sécurité sociale, téléphone. Tous sont obligatoires, car le cahier des charges les exige pour étudier une candidature. Le CV en PDF n'est pas encore géré (voir section 5).

| Champ | Colonne SQL | Type | Contrôle |
|---|---|---|---|
| Nom, prénom | `nom`, `prenom` | `VARCHAR(100)` | non vide, 100 caractères maximum |
| Date de naissance | `date_naissance` | `DATE` | date réelle, entre 1940 et 16 ans avant aujourd'hui |
| Lieu de naissance | `lieu_naissance` | `VARCHAR(100)` | non vide, 100 caractères maximum |
| Diplôme | `diplome` | `ENUM` (7 niveaux) | valeur prise dans une liste fermée |
| Adresse | `adresse`, `code_postal`, `ville` | `VARCHAR(255)`, `CHAR(5)`, `VARCHAR(100)` | code postal à 5 chiffres |
| Adresse mail | `email` | `VARCHAR(254)` | format vérifié par `FILTER_VALIDATE_EMAIL` |
| N° de sécurité sociale | `num_secu` | `CHAR(15)` | 15 caractères, sexe 1 ou 2, Corse 2A/2B acceptée |
| Téléphone | `telephone` | `VARCHAR(20)` | numéro français, espaces, points et tirets retirés |
| CV (PDF) | `cv_chemin` | `VARCHAR(255) NULL` | chemin seulement, le fichier serait stocké hors du site |
| — | `date_depot` | `DATETIME` | posée par le serveur |

- **Quoi :** chaque colonne a le type et la taille juste nécessaires ; l'adresse est découpée en trois pour vérifier le code postal ; le diplôme est une liste fermée (`ENUM`) plutôt qu'un texte libre.
- **Pourquoi :** une base typée refuse d'elle-même les valeurs aberrantes, et une liste fermée évite qu'un champ libre serve à saisir autre chose que ce qui est demandé.
- **RGPD :** exactitude des données (art. 5.1.d) et minimisation (art. 5.1.c) : on ne stocke que ce qui est demandé, sous la forme la plus restreinte.

*Capture 01 — le formulaire affiché dans le navigateur (`captures/partie3/01_formulaire.png`).*

---

## 2. Validation des saisies

### 2.1 Côté client (HTML5 et JavaScript)

Les champs portent des attributs HTML5 (`required`, `maxlength`, `pattern`, `type="email"`, `min`/`max` sur la date). Au moment de l'envoi, `validation.js` vérifie chaque champ et affiche la liste des erreurs au-dessus du bouton, en marquant les champs en défaut.

- **Pourquoi :** le candidat voit tout de suite ce qu'il doit corriger, sans aller-retour avec le serveur.
- **Limite assumée :** cette vérification se contourne facilement (outils du navigateur, `curl`). Elle sert le confort du candidat, pas la sécurité.
- Les messages sont insérés avec `textContent`, jamais `innerHTML` : aucun texte ne peut être interprété comme du code.

*Capture 02 — erreurs signalées par le navigateur avant l'envoi (`02_validation_navigateur.png`).*

### 2.2 Côté serveur (PHP) : le serveur ne fait jamais confiance au navigateur

`traitement.php` refait **tous** les contrôles : longueurs, format de la date et âge minimum, expression régulière du numéro de sécurité sociale, du code postal et du téléphone, `filter_var` pour le mail, présence du diplôme dans la liste. En cas d'erreur, le candidat revient sur le formulaire avec ses saisies et les messages ; rien n'est enregistré.

- **RGPD :** exactitude (art. 5.1.d) et sécurité (art. 32) : une donnée mal formée n'entre jamais en base, même si le navigateur a été contourné.

*Capture 03 — erreurs renvoyées par le serveur, contrôle navigateur désactivé (`03_validation_serveur.png`).*

### 2.3 UTF-8 de bout en bout

La page est déclarée en `UTF-8` (`<meta charset>`), PHP échappe en `UTF-8`, la connexion PDO précise `charset=utf8mb4` et les tables sont en `utf8mb4_unicode_ci`. Les noms accentués (« Hélène », « Noël ») sont donc stockés et réaffichés sans perte, ce qui participe à l'exactitude des données.

### 2.4 Messages d'erreur utiles, sans information technique

Le candidat ne voit que des messages en français (« Indiquez une adresse mail valide. »). Une erreur de base de données affiche « Votre candidature n'a pas pu être enregistrée. Réessayez plus tard. » ; le détail technique part dans le journal d'erreurs du serveur (`error_log`). Un attaquant n'apprend ainsi ni le nom des tables ni la version de MariaDB.

---

## 3. Sécurité applicative

| Mesure | Mise en œuvre | Attaque visée | Article |
|---|---|---|---|
| Requêtes préparées PDO | `prepare()` + `execute()` avec paramètres nommés, `ATTR_EMULATE_PREPARES => false` | injection SQL | art. 32 |
| Jeton CSRF | jeton aléatoire de 32 octets en session (`random_bytes`), comparé avec `hash_equals`, renouvelé après chaque dépôt | envoi forcé depuis un autre site, double envoi | art. 32 |
| Échappement à l'affichage | fonction `h()` = `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` sur toute valeur réaffichée | XSS | art. 32 |
| CSP d'Apache `default-src 'self'` (Partie 2) | aucun script ni style dans la page, tout est dans `validation.js` et `style.css` | XSS (deuxième barrière) | art. 25, art. 32 |
| Cookie de session `secure`, `HttpOnly`, `SameSite=Strict` (Partie 2) | `php.ini` de `srv-lamp` | vol de session, CSRF | art. 32 |
| Compte SQL minimal | `mediconnect_app` : INSERT sur `candidatures`, SELECT sur `comptes`, INSERT sur certaines colonnes de `journal` | limite les dégâts si le formulaire est compromis | art. 5.1.f, art. 32 |
| Secrets hors du site et du dépôt | `/etc/mediconnect/*.php` en `640 root:www-data`, générés sur le serveur (Partie 2, étape 7) ; fichiers `config*.local.php` ignorés par Git | fuite du mot de passe SQL | art. 32 |
| Mots de passe des comptes RH et admin | `password_hash` / `password_verify` (Partie 4) | vol de la table `comptes` | art. 32 |

**Points de détail :**
- `ATTR_EMULATE_PREPARES => false` oblige PHP à envoyer la requête et les valeurs séparément à MariaDB : une valeur ne peut jamais être lue comme du SQL.
- Les valeurs sont stockées telles quelles et **échappées à l'affichage**. L'interface RH (Partie 4) doit donc elle aussi passer chaque valeur dans `htmlspecialchars`.
- Le compte `mediconnect_app` ne peut pas relire les candidatures : même si le code du formulaire était détourné, il ne permettrait pas de lire les données déjà déposées.

---

## 4. Tests d'attaque

### 4.1 En local (04/12/2026)

| N° | Test | Saisie | Résultat attendu | Résultat obtenu | Capture |
|---|---|---|---|---|---|
| L1 | Validation navigateur | champs vides ou mal formés | envoi bloqué, erreurs listées | conforme | 02 |
| L2 | Validation serveur | contrôle navigateur désactivé | retour au formulaire, rien en base | conforme | 03 |
| L3 | CSRF | `curl -i -X POST -d "nom=Martin&prenom=Camille" .../traitement.php` sans jeton | `403 Forbidden`, rien en base | `403`, « Requête refusée » | 04 |
| L4 | Injection SQL | nom = `' OR 1=1 --` | enregistré comme simple texte | candidature acceptée, valeur stockée telle quelle (ligne 4) | 05, 07 |
| L5 | XSS | nom = `<script>alert(1)</script>` | réaffiché comme texte, aucun script exécuté | texte réaffiché dans le champ, pas d'alerte ; stocké tel quel (ligne 5) | 06, 07 |

Le test L4 montre que l'apostrophe ne casse pas la requête : la valeur est un paramètre, pas un morceau de SQL. Le test L5 montre que le `<script>` est stocké comme du texte et réaffiché échappé.

### 4.2 Sur `srv-lamp` (18/12/2026), depuis le poste candidat

Tests passés depuis le poste candidat (`172.20.10.13`), sans accès SSH : le serveur est vu comme un candidat le verrait. Les dépôts S2 et S4 récupèrent d'abord la page du formulaire pour obtenir un jeton CSRF valide, comme un navigateur.

| N° | Test | Commande ou action | Résultat attendu | Résultat obtenu | Capture |
|---|---|---|---|---|---|
| S1 | Formulaire servi en HTTPS | `https://mediconnect.local/` depuis le poste candidat (.13) | page affichée, cadenas, aucune erreur CSP dans la console | page « Déposer une candidature » servie en HTTPS, certificat de la CA interne accepté | 10 (P2 : 19 depuis le poste admin) |
| S2 | Dépôt valide | candidature complète | page « Candidature envoyée », ligne en base | envoi avec le jeton CSRF de la session : `302` vers `merci.php`, candidature enregistrée | 12 |
| S3 | CSRF | `curl -i --cacert config/ca.crt -X POST -d "nom=Martin" https://mediconnect.local/traitement.php` | `403 Forbidden` | `403`, « Requête refusée. Rechargez la page du formulaire et réessayez. » | 11 |
| S4 | Injection SQL et XSS | nom = `' OR 1=1 --` puis `<script>alert(1)</script>` | stockés comme texte, pas d'alerte | les deux dépôts sont acceptés (`302` vers `merci.php`) : l'apostrophe ne casse pas la requête préparée. Avec un mail invalide, le serveur renvoie le nom échappé, `value="&lt;script&gt;alert(1)&lt;/script&gt;"` : aucun script exécuté | 12 |
| S5 | Moindre privilège SQL | `mariadb -u mediconnect_app -p -e "SELECT * FROM mediconnect.candidatures"` | `ERROR 1142 … SELECT command denied` | `ERROR 1142 (42000) SELECT command denied` ; de même `DELETE`, `UPDATE`, `DROP`, `CREATE` refusés | P2 : 17 |
| S6 | Fichier de configuration hors du site | `curl -s -o /dev/null -w "%{http_code}" --cacert config/ca.crt https://mediconnect.local/config.local.php` | `404` | `404` : le fichier n'existe pas dans le site, les mots de passe sont dans `/etc/mediconnect` | 14 |

---

## 5. Déploiement sur `srv-lamp`

Le déploiement se fait par SSH depuis le poste admin (Mac d'Aymen, .12), seul poste autorisé en SSH par UFW (Partie 1). Il a d'abord été rejoué sur une VM de labo, puis appliqué sur `srv-lamp` le 18/12/2026 par Aymen (Partie 2, section du déploiement, captures 18 et 19). La procédure ci-dessous est celle qui a été suivie.

**Prérequis :** base et comptes SQL créés (`sql/schema.sql` puis `sql/utilisateur_app.sql`, étape 7 de la Partie 2), vhost HTTPS actif.

**Étape 1 — état avant (sur le serveur)**
```bash
ls -la /var/www/mediconnect
```
Si un `index.html` de test est présent, il est mis de côté (`sudo mv /var/www/mediconnect/index.html ~/index.html.test`), sinon Apache le servirait à la place d'`index.php`.

**Étape 2 — copie des fichiers (sur le poste admin)**
```bash
cd mediconnect && git pull
ssh aymen@172.20.10.11 'mkdir -p /tmp/formulaire'
scp formulaire/{index.php,traitement.php,merci.php,db.php,validation.js,style.css} aymen@172.20.10.11:/tmp/formulaire/
```
Les fichiers sont listés un par un : un éventuel `config.local.php` du poste n'est jamais envoyé.

**Étape 3 — installation avec les bons droits (sur le serveur)**
```bash
sudo install -o root -g www-data -m 640 /tmp/formulaire/* /var/www/mediconnect/
sudo chown root:www-data /var/www/mediconnect && sudo chmod 750 /var/www/mediconnect
rm -r /tmp/formulaire
```
- **Quoi :** les fichiers appartiennent à `root`, Apache (`www-data`) peut les lire mais pas les modifier, les autres utilisateurs n'y ont aucun accès.
- **RGPD :** intégrité (art. 5.1.f) et moindre privilège : une faille dans PHP ne permet pas de réécrire le site.

**Étape 4 — fichiers de configuration (sur le serveur)**
Rien à créer : Aymen a généré les mots de passe à l'étape 7 et les a écrits dans `/etc/mediconnect/config.local.php` et `/etc/mediconnect/config.gestion.local.php`, en `640 root:www-data`, hors du dossier servi par Apache. `db.php` lit ces fichiers en priorité. Vérification :
```bash
sudo ls -la /etc/mediconnect
```
Aucun fichier de configuration n'est donc présent dans `/var/www/mediconnect` : même si PHP tombait en panne et qu'Apache servait les sources en texte, le mot de passe ne serait pas exposé.

**Étape 5 — vérification**
```bash
ls -la /var/www/mediconnect
sudo tail -n 5 /var/log/apache2/mediconnect_error.log
```
*Capture 18 de la Partie 2 — fichiers en `640 root:www-data`, site en `200`, fichier de configuration non servi.* Puis les tests S1 à S6 de la section 4.2.

**Retour arrière :** restauration du snapshot VMware pris avant l'étape 1.

---

## 6. Bonus : dépôt sécurisé du CV

Non réalisé à ce jour. La colonne `cv_chemin` est prévue. Principe retenu : contrôle du type réel du fichier (`finfo`, `application/pdf`), taille limitée, nom aléatoire, stockage dans un dossier hors de `/var/www` (règle `uploads/` déjà dans `.gitignore`), lecture uniquement par l'interface RH.

---

## 7. Bilan RGPD

| Principe | Ce que fait le formulaire |
|---|---|
| Minimisation (art. 5.1.c) | seuls les champs du cahier des charges, types et tailles restreints, liste fermée pour le diplôme |
| Exactitude (art. 5.1.d) | double validation navigateur et serveur, UTF-8 de bout en bout |
| Intégrité et confidentialité (art. 5.1.f, art. 32) | HTTPS, requêtes préparées, CSRF, échappement, CSP, compte SQL minimal, fichiers en lecture seule pour Apache |
| Information (art. 13) | encadré « Vos données » : responsable de traitement, finalité, destinataire (RH), durée de conservation (2 ans), adresse pour exercer ses droits |
| Protection dès la conception (art. 25) | la sécurité est dans le code et dans les droits dès la première version, pas ajoutée après |

**Point à discuter avec le responsable de traitement (repris en Partie 6) :** le numéro de sécurité sociale et le lieu de naissance ne sont pas nécessaires pour **étudier** une candidature ; ils ne le deviennent qu'à l'embauche. Leur collecte dès le dépôt est imposée par le cahier des charges, mais elle va contre la minimisation, et elle aggrave les conséquences d'une fuite. Recommandation : ne les demander qu'au candidat retenu.
