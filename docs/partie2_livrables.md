# Partie 2 — Serveur LAMP (MEDICONNECT)

> **Responsable :** Aymen Idrissi
> **Relecteur :** Mehdi Hainneville
> **Références RGPD :** art. 32 (chiffrement, sécurité du traitement), art. 5.1.f (intégrité et confidentialité), art. 25 (protection des données dès la conception), moindre privilège.
> **Rapport final :** section 3 « Serveur LAMP ».
> **État au 18/12/2026 :** étapes 1 à 7 faites sur `srv-lamp`, formulaire (Partie 3) déployé, tests T1 à T10 faits sur le serveur.

Pour chaque étape : la commande, ce qu'elle fait, pourquoi, et le lien RGPD, puis la capture.

---

## 0. Contexte et méthode

La plateforme reçoit des données personnelles sensibles : identité, date et lieu de naissance, adresse, numéro de sécurité sociale (NIR), téléphone, CV. La Partie 2 installe le serveur web, PHP et la base de données, puis les durcit pour que seul le trafic utile passe, et toujours chiffré.

| Élément | Valeur |
| --- | --- |
| Serveur | `srv-lamp`, Ubuntu Server 26.04.1 LTS sous VMware, accès par pont, 172.20.10.11/28 |
| Versions | Apache 2.4.66 · PHP 8.5.4 · MariaDB 11.8.6 |
| Nom du site | `mediconnect.local`, déclaré dans `/etc/hosts` des postes (pas de DNS sur le hotspot) |
| Poste d'administration | Mac, 172.20.10.12, seul poste autorisé en SSH (connexion par clé Ed25519) |
| VM de labo | `labo-mediconnect`, Ubuntu 26.04.1 sous UTM, réseau isolé du réseau du projet |

**Écart validé par l'enseignant (04/12) :** Ubuntu et VMware à la place de Debian et VirtualBox. Les commandes sont identiques.

**Méthode :** `srv-lamp` est le serveur de production de la démonstration. Chaque modification est d'abord testée sur la VM de labo, puis appliquée au serveur seulement si elle fonctionne. Un snapshot VMware de `srv-lamp` est pris avant chaque changement important (le dernier : « P2-avant-durcissement », 11/12). Chaque fichier modifié est sauvegardé sur le serveur avant modification (`*.avant-etape4`, `*.avant-etape5`).

---

## 1. Journal d'installation

Toutes les commandes sont tapées sur `srv-lamp` (`ssh aymen@172.20.10.11`), sauf mention « Mac ».

### 1.0 Remise en état du système

```bash
sudo dpkg --configure -a
sudo apt --fix-broken install -y
sudo apt update && sudo apt full-upgrade -y
```

- **Quoi :** termine une installation interrompue qui bloquait `apt`, puis applique toutes les mises à jour.
- **Pourquoi :** un serveur non à jour garde des failles connues et publiées.
- **RGPD :** l'application des correctifs de sécurité est la première mesure technique attendue par l'art. 32.

### 1.1 Installation d'Apache2, PHP et MariaDB

```bash
sudo apt install -y apache2 php libapache2-mod-php php-mysql php-mbstring mariadb-server openssl curl
sudo systemctl enable --now apache2 mariadb
apache2 -v ; php -v ; mariadb --version
```

- **Quoi :** installe la pile LAMP et démarre les services, automatiquement à chaque démarrage. `php-mysql` permet à PHP de dialoguer avec MariaDB, `php-mbstring` gère l'UTF-8.
- **Trajet d'une candidature :** navigateur du candidat → Apache → PHP → MariaDB.
- **Résultat :** Apache 2.4.66, PHP 8.5.4, MariaDB 11.8.6, services `active`.

### 1.2 HTTPS obligatoire : mini-autorité de certification OpenSSL

Let's Encrypt exige un nom de domaine public, ce que `mediconnect.local` n'est pas. Le sujet autorise un certificat auto-signé ou une mini-autorité de certification (CA) : **nous avons choisi la mini-CA**. Une fois son certificat importé sur les postes, le navigateur affiche un cadenas sans alerte. Un certificat auto-signé provoquerait une alerte, et habituerait les utilisateurs à l'ignorer.

```bash
sudo mkdir -p /etc/ssl/mediconnect && cd /etc/ssl/mediconnect
# 1. Création de la CA (clé + certificat)
sudo openssl req -x509 -newkey rsa:4096 -sha256 -days 825 -nodes \
  -keyout ca.key -out ca.crt -subj "/C=FR/O=MEDICONNECT/CN=MEDICONNECT CA interne"
# 2. Clé du serveur et demande de certificat
sudo openssl req -newkey rsa:2048 -nodes -keyout server.key -out server.csr \
  -subj "/C=FR/O=MEDICONNECT/CN=mediconnect.local"
# 3. Noms valides du certificat (exigés par les navigateurs)
printf "subjectAltName=DNS:mediconnect.local,IP:172.20.10.11\nextendedKeyUsage=serverAuth\n" | sudo tee san.ext
# 4. Signature du certificat serveur par la CA
sudo openssl x509 -req -in server.csr -CA ca.crt -CAkey ca.key -CAcreateserial \
  -out server.crt -days 397 -sha256 -extfile san.ext
# 5. Protection des clés privées
sudo chmod 600 ca.key server.key && sudo chmod 644 ca.crt server.crt
```

Sur chaque poste (Mac) :

```bash
echo "172.20.10.11 mediconnect.local" | sudo tee -a /etc/hosts
scp aymen@172.20.10.11:/etc/ssl/mediconnect/ca.crt ~/Desktop/ca.crt
sudo security add-trusted-cert -d -r trustRoot -k /Library/Keychains/System.keychain ~/Desktop/ca.crt
```

| Fichier | Rôle | Protection |
| --- | --- | --- |
| `ca.key` | Clé secrète de la CA : elle signe les certificats | `600`, root seul, jamais copiée |
| `ca.crt` | Certificat public de la CA, distribué aux postes | `644` (copie dans `config/ca.crt`) |
| `server.key` | Clé secrète du serveur | `600`, root seul |
| `server.crt` | Certificat du serveur : `CN=mediconnect.local`, SAN `DNS:mediconnect.local, IP:172.20.10.11`, émis par « MEDICONNECT CA interne », valable jusqu'au 05/01/2028 | `644` (copie dans `config/server.crt`) |

- **RGPD :** le chiffrement en transit empêche toute personne connectée au même Wi-Fi de lire le NIR ou le CV d'un candidat (art. 32.1.a, chiffrement ; art. 5.1.f, confidentialité). Les clés privées sont réservées à root : celui qui volerait `server.key` pourrait se faire passer pour le serveur.

### 1.3 Redirection 80 vers 443, TLS 1.2 minimum

```bash
sudo a2enmod ssl headers rewrite
sudo mkdir -p /var/www/mediconnect
sudo nano /etc/apache2/sites-available/mediconnect.conf   # contenu : config/mediconnect.conf
sudo a2dissite 000-default default-ssl
sudo a2ensite mediconnect
echo "ServerName mediconnect.local" | sudo tee /etc/apache2/conf-available/servername.conf
sudo a2enconf servername
sudo apache2ctl configtest && sudo systemctl reload apache2
```

Principales directives du vhost (fichier complet, identique à celui du serveur : `config/mediconnect.conf`) :

| Directive | Effet | Justification |
| --- | --- | --- |
| `Redirect permanent / https://mediconnect.local/` (port 80) | Toute requête HTTP est redirigée (301) | Aucune donnée ne transite en clair, même si l'utilisateur tape `http://` |
| `SSLProtocol -all +TLSv1.2 +TLSv1.3` | SSL, TLS 1.0 et 1.1 refusés | Ces protocoles ont des failles connues (exigence du sujet) |
| `SSLSessionTickets off` | Pas de tickets de session | Préserve la confidentialité persistante des échanges |
| `Strict-Transport-Security` (HSTS) | Le navigateur impose HTTPS pendant un an | Empêche le retour en HTTP (exigence du sujet) |
| `X-Content-Type-Options: nosniff` | Le navigateur ne devine pas le type des fichiers | Un faux PDF n'est pas exécuté (exigence du sujet) |
| `X-Frame-Options: DENY` | Le site ne peut pas être affiché dans un cadre | Protection contre le *clickjacking* (exigence du sujet) |
| `Referrer-Policy: no-referrer` | L'adresse de la page n'est pas transmise aux autres sites | Évite les fuites d'information (ajout) |
| `Content-Security-Policy: default-src 'self'` | Seuls les scripts et styles du site s'exécutent | Limite l'impact d'une faille XSS (ajout) |
| `Options -Indexes -FollowSymLinks` | Pas de listing des dossiers du site | Les fichiers ne sont pas énumérables |

`ServerName` global : supprime l'avertissement `AH00558` au démarrage d'Apache.

![Redirection HTTP vers HTTPS et en-têtes, vus depuis le poste admin](../captures/partie2/02_verification_mac_redirection_https.png)
*Capture 02 — Depuis le poste admin : redirection `301` vers `https://`, puis `200 OK` avec le certificat accepté et les cinq en-têtes de sécurité (avant le masquage de la version, étape 1.4).*

### 1.4 Durcissement d'Apache (version masquée, pas de listing, modules inutiles retirés)

Validé sur la VM de labo le 11/12, appliqué sur `srv-lamp` le 18/12.

```bash
sudo cp /etc/apache2/conf-available/security.conf /etc/apache2/conf-available/security.conf.avant-etape4
sudo cp /etc/apache2/apache2.conf /etc/apache2/apache2.conf.avant-etape4
sudo sed -i 's/^ServerTokens .*/ServerTokens Prod/; s/^ServerSignature .*/ServerSignature Off/; s/^TraceEnable .*/TraceEnable Off/' /etc/apache2/conf-available/security.conf
sudo sed -i 's/Options Indexes FollowSymLinks/Options -Indexes/' /etc/apache2/apache2.conf
sudo a2dismod -f autoindex status userdir cgi
sudo apache2ctl configtest && sudo systemctl restart apache2
```

| Réglage | Avant | Après | Justification |
| --- | --- | --- | --- |
| `ServerTokens Prod`, `ServerSignature Off` | `Server: Apache/2.4.66 (Ubuntu)` | `Server: Apache` | Un attaquant qui connaît la version exacte cherche directement ses failles connues |
| `Options -Indexes` (global) | Dossier sans index : `HTTP 200`, liste des fichiers | `HTTP 404` | Un dossier (par exemple celui des CV) n'affiche plus la liste de ses fichiers |
| Modules `autoindex`, `status` | Chargés | Retirés | `autoindex` génère le listing ; `status` expose l'activité du serveur (IP des clients, URL). Moins de code actif = moins de surface d'attaque |
| Modules `userdir`, `cgi` | Déjà désactivés | Désactivés | Inutiles pour l'application |
| `TraceEnable Off` | `405 Method Not Allowed` | `405` | La méthode TRACE permet de voler des cookies de session (attaque XST). Déjà fermée par défaut sur Ubuntu 26.04, conservée explicitement |

- **RGPD :** réduction de la surface d'attaque et moindre privilège, mesures techniques de l'art. 32.
- Lignes modifiées : `config/apache_durcissement_etape4.md`.

![VM de labo, Apache avant durcissement](../captures/partie2/04_labo_apache_avant_durcissement.png)
*Capture 04 — VM de labo, avant : version visible, `ServerTokens OS`, `ServerSignature On`, listing d'un dossier (`HTTP 200`), modules `autoindex` et `status` chargés.*

![VM de labo, Apache après durcissement](../captures/partie2/05_labo_apache_apres_durcissement.png)
*Capture 05 — VM de labo, après : `Server: Apache`, plus de listing (`HTTP 404`), modules retirés.*

![srv-lamp, Apache avant durcissement](../captures/partie2/06_srv_lamp_apache_avant_durcissement.png)
*Capture 06 — `srv-lamp`, avant : même état que la VM de labo.*

![srv-lamp, Apache après durcissement](../captures/partie2/07_srv_lamp_apache_apres_durcissement.png)
*Capture 07 — `srv-lamp`, après : version masquée, `Options -Indexes`, TRACE refusé, modules `autoindex` et `status` retirés.*

### 1.5 Durcissement de PHP (version masquée, erreurs non affichées)

Validé sur la VM de labo, appliqué sur `srv-lamp` le 18/12. Fichier : `/etc/php/8.5/apache2/php.ini`.

```bash
sudo cp /etc/php/8.5/apache2/php.ini /etc/php/8.5/apache2/php.ini.avant-etape5
sudo sed -i 's/^;\?session.cookie_httponly *=.*/session.cookie_httponly = 1/; s/^;\?session.cookie_secure *=.*/session.cookie_secure = 1/; s/^;\?session.cookie_samesite *=.*/session.cookie_samesite = Strict/; s/^;\?session.use_strict_mode *=.*/session.use_strict_mode = 1/' /etc/php/8.5/apache2/php.ini
sudo apache2ctl configtest && sudo systemctl restart apache2
```

| Directive | Défaut Ubuntu 26.04 | Valeur retenue | Justification |
| --- | --- | --- | --- |
| `expose_php` | `Off` | `Off` | Pas d'en-tête `X-Powered-By: PHP/8.5.4` : version masquée (exigence du sujet) |
| `display_errors`, `display_startup_errors` | `Off` | `Off` | Un message d'erreur peut révéler des chemins, des requêtes SQL ou des identifiants (exigence du sujet) |
| `log_errors` | `On` | `On` | Les erreurs vont dans le journal, lisible par l'administrateur seulement |
| `session.cookie_httponly` | vide | `1` | Le cookie de session n'est pas lisible par JavaScript : protection contre le vol par XSS |
| `session.cookie_secure` | commenté | `1` | Le cookie n'est envoyé qu'en HTTPS |
| `session.cookie_samesite` | vide | `Strict` | Le cookie n'est pas envoyé depuis un autre site : protection contre le CSRF |
| `session.use_strict_mode` | `0` | `1` | PHP refuse un identifiant de session imposé : protection contre la fixation de session |

**Constat :** sur Ubuntu 26.04, la version et les erreurs PHP sont déjà masquées par défaut ; nous les avons vérifiées et documentées. Le changement réel porte sur les cookies de session, qui protégeront les comptes RH et administrateur (Partie 4). Mesure : le cookie passe de `PHPSESSID=…; path=/` à `PHPSESSID=…; path=/; secure; HttpOnly; SameSite=Strict`.

- **RGPD :** confidentialité des sessions d'accès aux candidatures (art. 32, art. 5.1.f). Détail : `config/php_ini_etape5.md`.

![VM de labo, PHP avant durcissement](../captures/partie2/08_labo_php_avant_durcissement.png)
*Capture 08 — VM de labo, avant : cookie de session sans protection (`path=/` seulement).*

![VM de labo, PHP après durcissement](../captures/partie2/09_labo_php_apres_durcissement.png)
*Capture 09 — VM de labo, après : cookie `secure; HttpOnly; SameSite=Strict`, pas de `X-Powered-By`, aucune erreur affichée.*

![srv-lamp, PHP et MariaDB avant](../captures/partie2/12_srv_lamp_php_mariadb_avant.png)
*Capture 12 — `srv-lamp`, avant : réglages de session par défaut ; MariaDB déjà sur 127.0.0.1.*

![srv-lamp, PHP après durcissement](../captures/partie2/13_srv_lamp_php_apres_durcissement.png)
*Capture 13 — `srv-lamp`, après : cookies de session sécurisés.*

### 1.6 Durcissement de MariaDB (`mysql_secure_installation`, écoute sur 127.0.0.1, root sans accès distant)

Validé sur la VM de labo, appliqué sur `srv-lamp` le 18/12.

```bash
sudo mariadb-secure-installation        # équivalent MariaDB de mysql_secure_installation
grep -rn '^bind-address' /etc/mysql/mariadb.conf.d/
sudo ss -tlnp | grep 3306
sudo mariadb -e "SELECT user, host FROM mysql.user;"
```

Réponses : mot de passe root actuel vide (Entrée) ; garder l'authentification de root par socket Unix (`n` à la bascule et au changement de mot de passe) ; `Y` pour supprimer les comptes anonymes, interdire root à distance, supprimer la base `test` et recharger les privilèges.

| Point de contrôle | Résultat sur `srv-lamp` |
| --- | --- |
| `bind-address` (`50-server.cnf`) | `127.0.0.1` (réglage par défaut d'Ubuntu, conservé) |
| Écoute réseau | `127.0.0.1:3306` uniquement |
| Comptes | `root`, `mysql`, `mariadb.sys`, tous sur `localhost` : aucun compte anonyme, aucun root distant |
| Bases | `information_schema`, `mysql`, `performance_schema`, `sys` : pas de base `test` |
| Accès depuis le poste admin | Port 3306 `filtered` (test T7) |

**Constat :** Ubuntu 26.04 livre déjà MariaDB sans compte anonyme ni base `test`, et à l'écoute sur la boucle locale. `mariadb-secure-installation` le confirme et garantit cet état. Root s'authentifie par le socket Unix : seul l'administrateur système (`sudo mariadb`) peut l'utiliser, sans mot de passe stocké.

- **RGPD :** la base contient le NIR et les CV ; seul PHP, en local, s'y connecte. Défense en profondeur : même si le pare-feu était désactivé, la base resterait injoignable depuis le réseau (art. 32, art. 5.1.f). Extrait de configuration : `config/mariadb_50-server.cnf.extrait`.

![VM de labo, MariaDB avant](../captures/partie2/10_labo_mariadb_avant_durcissement.png)
*Capture 10 — VM de labo, état par défaut : écoute sur 127.0.0.1, comptes locaux seulement, pas de base `test`.*

![VM de labo, MariaDB après](../captures/partie2/11_labo_mariadb_apres_secure_installation.png)
*Capture 11 — VM de labo, après `mariadb-secure-installation`.*

![srv-lamp, MariaDB après](../captures/partie2/14_srv_lamp_mariadb_apres_secure_installation.png)
*Capture 14 — `srv-lamp` : `mariadb-secure-installation` exécuté, comptes et bases vérifiés, écoute sur 127.0.0.1:3306.*

### 1.7 Utilisateur SQL de l'application (localhost, droits minimaux)

Validé sur la VM de labo, appliqué sur `srv-lamp` le 18/12. Modèle décidé avec Malo (Partie 3) : **deux comptes applicatifs** et **une table `journal` en insertion seule**.

Scripts du dépôt (écrits par Malo) :

- `sql/schema.sql` : base `mediconnect` (`utf8mb4`), tables `candidatures`, `comptes` (mots de passe stockés en hash `password_hash`) et `journal` (qui, quoi, quelle candidature, depuis quelle IP ; date posée par le serveur).
- `sql/utilisateur_app.sql` : comptes `mediconnect_app@localhost` et `mediconnect_gestion@localhost`, limités à `localhost`. Les mots de passe y sont remplacés par `CHANGER_MOI_…`.

```bash
sudo mariadb < sql/schema.sql
# mots de passe générés sur le serveur, jamais affichés ni versionnés
PAPP=$(openssl rand -base64 24 | tr -d '/+=' | cut -c1-24)
PGES=$(openssl rand -base64 24 | tr -d '/+=' | cut -c1-24)
sed "s/CHANGER_MOI_APP/$PAPP/; s/CHANGER_MOI_GESTION/$PGES/" sql/utilisateur_app.sql | sudo mariadb
# puis écriture de /etc/mediconnect/config.local.php et config.gestion.local.php (root:www-data, 640)
```

**Gestion des secrets :** les deux mots de passe sont générés aléatoirement sur le serveur et écrits uniquement dans `/etc/mediconnect/config.local.php` et `/etc/mediconnect/config.gestion.local.php`, en `640 root:www-data` (lisibles par root et par Apache seulement), hors du dossier du site et hors de Git.

| Action | `mediconnect_app` (formulaire + connexion) | `mediconnect_gestion` (pages RH et admin) | `root` (local, socket Unix) |
| --- | --- | --- | --- |
| Déposer une candidature (`INSERT candidatures`) | ✅ | ❌ | ✅ |
| Consulter / exporter les candidatures (`SELECT`) | ❌ | ✅ | ✅ |
| Modifier une candidature (`UPDATE`) | ❌ | ❌ | ✅ |
| Supprimer une candidature (`DELETE`) | ❌ | ✅ (admin, contrôlé par le rôle dans l'application) | ✅ |
| Lire les comptes (vérifier le login et le hash) | ✅ | ❌ | ✅ |
| Écrire dans le journal (colonnes choisies, sans la date) | ✅ | ✅ | ✅ |
| Lire le journal | ❌ | ✅ | ✅ |
| Modifier / effacer le journal (`UPDATE`, `DELETE`) | ❌ | ❌ | ✅ |
| Créer / supprimer / modifier des tables (`CREATE`, `DROP`, `ALTER`) | ❌ | ❌ | ✅ |
| Connexion depuis le réseau | ❌ | ❌ | ❌ |

La distinction entre RH (consulter, exporter) et administrateur (supprimer) au sein de `mediconnect_gestion` est faite par l'application, selon le rôle stocké en session (Partie 4).

- **RGPD :** moindre privilège (art. 25 et 32). Le formulaire public, le plus exposé, ne peut qu'ajouter une candidature : une injection SQL ne permettrait ni de lire, ni de modifier, ni d'effacer les candidatures existantes. Aucun compte de l'application ne peut modifier ou effacer le journal : les traces restent fiables (traçabilité, art. 5.2). Cela limite les risques « accès illégitime », « modification non désirée » et « disparition des données » étudiés dans le PIA (Partie 5).

![srv-lamp, comptes SQL et tests T8 à T10](../captures/partie2/17_srv_lamp_comptes_sql_tests_T8_T9_T10.png)
*Capture 17 — `srv-lamp` : base et tables créées, fichiers de configuration en `640 root:www-data`, droits des deux comptes, refus `ERROR 1142` de toute création, suppression ou modification non prévue.*

### 1.8 Déploiement du formulaire (Partie 3) sur le serveur

Testé en labo (une candidature de test soumise par le formulaire, avec le jeton CSRF, enregistrée dans MariaDB, puis redirection vers `merci.php`), déployé sur `srv-lamp` le 18/12.

```bash
# depuis le poste admin : copie des fichiers de formulaire/ vers /tmp/formulaire sur le serveur, puis sur srv-lamp :
sudo cp /tmp/formulaire/*.php /tmp/formulaire/*.css /tmp/formulaire/*.js /var/www/mediconnect/
sudo rm -f /var/www/mediconnect/config.exemple.php
sudo chown -R root:www-data /var/www/mediconnect
sudo find /var/www/mediconnect -type f -exec chmod 640 {} \;
sudo chmod 750 /var/www/mediconnect
```

- **Droits :** les fichiers du site appartiennent à root et sont seulement lisibles par Apache (`640 root:www-data`) : une faille dans l'application ne permettrait pas de modifier le code du site.
- **Secrets :** `db.php` lit les identifiants de la base dans `/etc/mediconnect/`, hors du dossier servi. Une requête vers `https://mediconnect.local/config.local.php` renvoie `404`.
- **Compatibilité :** le formulaire n'utilise ni script ni style écrits dans les pages, il respecte donc la CSP `default-src 'self'`.

![srv-lamp, déploiement du formulaire et test T6](../captures/partie2/18_srv_lamp_deploiement_formulaire_T6.png)
*Capture 18 — Fichiers du site en `640 root:www-data`, site en `200`, dossier sans index en `404` (T6), fichier de configuration non servi.*

![Formulaire en HTTPS dans Safari](../captures/partie2/19_safari_formulaire_https.png)
*Capture 19 — Le formulaire servi en HTTPS depuis le poste admin, sans avertissement de certificat (CA interne importée), avec sa feuille de style chargée malgré la CSP.*

---

## 2. Fichiers de configuration

| Fichier du dépôt | Contenu |
| --- | --- |
| `config/mediconnect.conf` | Vhost Apache complet (HTTP → HTTPS, TLS, en-têtes), identique au fichier du serveur (vérifié le 18/12) |
| `config/servername.conf` | `ServerName` global |
| `config/apache_durcissement_etape4.md` | Lignes modifiées de `security.conf` et `apache2.conf`, modules retirés |
| `config/php_ini_etape5.md` | Réglages de `php.ini` |
| `config/mariadb_50-server.cnf.extrait` | `bind-address = 127.0.0.1` |
| `config/ca.crt`, `config/server.crt` | Certificats publics de la CA et du serveur (les clés privées ne quittent jamais le serveur) |

## 3. Script SQL

`sql/schema.sql` (base et tables `candidatures`, `comptes`, `journal`) et `sql/utilisateur_app.sql` (comptes `mediconnect_app` et `mediconnect_gestion` et leurs droits), sans aucun mot de passe réel : les mots de passe sont générés sur le serveur (section 1.7).

## 4. Tests

| # | Test | Commande | Résultat obtenu | Capture |
| --- | --- | --- | --- | --- |
| T1 | HTTP redirigé vers HTTPS | `curl -I http://mediconnect.local` (Mac) | `301`, `Location: https://mediconnect.local/` | 16 |
| T2 | Certificat valide | `openssl s_client -connect 172.20.10.11:443 -servername mediconnect.local -CAfile config/ca.crt` | `Verify return code: 0 (ok)`, émis par « MEDICONNECT CA interne », TLS 1.3 | 15 |
| T3 | TLS 1.1 refusé | même commande avec `-tls1_1` | Le serveur répond `tlsv1 alert protocol version`, aucune session | 15 |
| T4 | TLS 1.2 et 1.3 acceptés | `-tls1_2`, `-tls1_3` | `ECDHE-RSA-AES256-GCM-SHA384` (1.2), `TLS_AES_256_GCM_SHA384` (1.3) | 15 |
| T5 | En-têtes et version masquée | `curl -I https://mediconnect.local` | `Server: Apache` sans version, pas de `X-Powered-By`, HSTS, nosniff, X-Frame-Options, Referrer-Policy, CSP | 16 |
| T6 | Pas de listing | `curl` sur un dossier sans index contenant un fichier | `200` avant, `404` après (VM de labo) ; `404` sur `srv-lamp` | 04, 05, 18 |
| T7 | MariaDB injoignable depuis le réseau | `nc -zv 172.20.10.11 3306` et `nmap -Pn -p 80,443,3306` (Mac) | Connexion refusée par délai ; `3306/tcp filtered` ; 80 et 443 `open` | 16 |
| T8 | L'appli ne peut pas créer de table | `CREATE TABLE t(x INT);` avec `mediconnect_app` | `ERROR 1142 CREATE command denied` | 17 |
| T9 | L'appli ne peut pas supprimer de table | `DROP TABLE candidatures;` | `ERROR 1142 DROP command denied` | 17 |
| T10 | L'appli ne peut pas supprimer de candidature | `DELETE FROM candidatures;` | `ERROR 1142 DELETE command denied` (de même `UPDATE` et `SELECT`) | 17 |
| T10b | Le journal ne peut pas être modifié | `DELETE`, `UPDATE`, `DROP` sur `journal` avec `mediconnect_gestion` | `ERROR 1142` pour les trois ; `SELECT` sur les candidatures accepté | 17 |

Les tests T2 à T4 utilisent OpenSSL 4.1 sur le poste admin. Pour T3, le client est autorisé à proposer TLS 1.1 (`-cipher DEFAULT@SECLEVEL=0`) : le refus vient donc bien du serveur.

![Tests T2, T3, T4](../captures/partie2/15_tests_T2_T3_T4_tls.png)
*Capture 15 — Certificat vérifié par la CA interne, TLS 1.1 refusé par le serveur, TLS 1.2 et 1.3 acceptés avec des suites de chiffrement fortes.*

![Tests T1, T5, T7](../captures/partie2/16_tests_T1_T5_T7_redirection_entetes_3306.png)
*Capture 16 — Redirection 301, en-têtes de sécurité et version masquée, port 3306 fermé depuis le réseau.*

## 5. Bilan RGPD

| Mesure | Composant | Article |
| --- | --- | --- |
| Chiffrement en transit TLS 1.2+, certificat de la CA interne | `mediconnect.conf`, `/etc/ssl/mediconnect` | Art. 32.1.a, art. 5.1.f |
| Redirection systématique vers HTTPS, HSTS | `mediconnect.conf` | Art. 32 |
| En-têtes de sécurité (nosniff, X-Frame-Options, CSP, Referrer-Policy) | `mediconnect.conf` | Art. 32, art. 25 |
| Clés privées réservées à root | Droits `600` | Art. 32 |
| Version masquée, pas de listing, modules inutiles retirés | `security.conf`, `apache2.conf` | Art. 32 (surface d'attaque) |
| Erreurs PHP non affichées, journalisées | `php.ini` | Art. 32 |
| Cookies de session sécurisés | `php.ini` | Art. 32, art. 5.1.f |
| Base de données non exposée au réseau, root local uniquement | `50-server.cnf`, `mariadb-secure-installation` | Art. 32, art. 5.1.f |
| Comptes SQL de l'application aux droits minimaux | `mediconnect_app`, `mediconnect_gestion` | Art. 25, art. 32 (moindre privilège) |
| Journal non modifiable par l'application | Table `journal`, droits `INSERT` seuls | Art. 5.2 (responsabilité), art. 32 |
| Mots de passe SQL générés sur le serveur, hors du site et hors Git | `/etc/mediconnect/*.php` en `640 root:www-data` | Art. 32 |
| Aucun mot de passe dans le dépôt | `config.local.php` hors Git | Art. 32 |
| Tests avant production sur une VM isolée, snapshots, sauvegardes des fichiers | VM de labo, snapshots VMware | Art. 32.1.d (tester l'efficacité des mesures) |

**Au-delà du minimum demandé :** mini-CA au lieu d'un certificat auto-signé, CSP, Referrer-Policy, `SSLSessionTickets off`, `ServerName` global, cookies de session sécurisés, VM de labo pour tester avant la production.

### Problèmes rencontrés et solutions

| Date | Problème | Solution |
| --- | --- | --- |
| 04/12 | `apt` bloqué : « dpkg a été interrompu » (mise à jour coupée par l'arrêt de la VM) | `dpkg --configure -a`, `apt --fix-broken install`, puis mise à jour complète. À retenir : ne pas éteindre la VM pendant une mise à jour |
| 04/12 | Signature du certificat refusée : `bad ip address` (adresse d'exemple du guide restée dans `san.ext`) | `san.ext` réécrit avec l'IP réelle 172.20.10.11, puis nouvelle signature, en conservant la CA |
| 04/12 | Avertissement Apache `AH00558` | `ServerName mediconnect.local` global (`servername.conf`) |
| 11/12 | `mediconnect.local` non résolu depuis le Mac | Ajout de la ligne dans `/etc/hosts` (pas de DNS sur le hotspot) |
| 11/12 | Création de la VM de labo : disque du poste plein, puis VM sans écran virtuel | Espace libéré ; écran `virtio-gpu` ajouté dans UTM ; installation d'Ubuntu relancée |
| 18/12 | Premier lancement du script des étapes 4 et 5 : commandes `sed` coupées par un problème de guillemets | Aucune modification appliquée (vérifié par comparaison avec les sauvegardes) ; script copié sur le serveur puis exécuté tel quel |

### Reste à faire

1. Bonus : analyse `testssl.sh` du serveur.
2. Avec Malo (Partie 4) : journalisation des dépôts dans la table `journal`, et gestion des comptes RH/admin (aujourd'hui, aucun compte de l'application ne peut écrire dans `comptes`).
