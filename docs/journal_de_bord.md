# Journal de bord — Projet RGPD 3A (MEDICONNECT)

---

## Séance du 2026-12-02 — Préparation technique Partie 1 (Mehdi)

### Travail fait
- **Gestion des VM (VMware Workstation Pro 17)** :
  - Démarrage en mode *headless* (`vmrun -T ws start ... nogui`) et identification des VM actives.
  - Arrêt des VM non nécessaires pour le socle de base (`Ubuntu_Base` et `VM-BDD`), conservation de **`VM-Web`** comme serveur LAMP unique.
  - Connexion en SSH à `VM-Web` (`medzou@192.168.178.131`).
- **Configuration réseau sans DHCP (Partie 1)** :
  - Renommage du serveur en **`srv-lamp`** (`sudo hostnamectl set-hostname srv-lamp`) pour une traçabilité claire dans les journaux.
  - Configuration d'une **IP fixe sans DHCP** dans `/etc/netplan/00-installer-config.yaml` (`192.168.178.201/24` sur `ens33`, passerelle `192.168.178.2`, DNS `192.168.178.2` et `1.1.1.1`), avec restriction des permissions du fichier (`chmod 600`).
  - Vérification par `ip a` et `ip route` (`proto static`).
- **Pare-feu local UFW (Partie 1)** :
  - Politique par défaut : `deny (incoming)`, `allow (outgoing)`.
  - Ouverture du port **SSH (`22/tcp`) uniquement depuis l'IP du poste admin** (`192.168.178.1` en environnement NAT local).
  - Ouverture des ports **`80/tcp`** (redirection HTTP → HTTPS) et **`443/tcp`** (HTTPS candidatures & admin).
  - Activation (`sudo ufw enable`) et vérification (`sudo ufw status verbose`).
- **Preuves archivées** :
  - `captures/partie1/01_ip_a_et_ip_route_srv_lamp.png`
  - `captures/partie1/02_ufw_status_srv_lamp.png`

### Décisions prises & justifications RGPD
- **Oracle Cloud abandonné** : les VM restent en local sous VMware, comme le prévoit le sujet (réseau Wi-Fi du téléphone).
- **Socle obligatoire prioritaire** : abandon temporaire de la séparation `VM-BDD` (bonus) pour livrer d'abord une architecture LAMP mono-serveur conforme au socle du cahier des charges.
- **IP fixe + UFW (Art. 32 RGPD — Sécurité du traitement & moindre privilège)** : garantir une adresse stable et n'autoriser que les flux strictement nécessaires (SSH réservé à l'IP admin, 80/443 pour le service web).

### Problèmes rencontrés & solutions retenues
- **Wi-Fi UPHF (`10.8.0.0/16`)** : impossible d'y fixer des IP ou d'exécuter `nmap` (isolation client / réseau partagé). **Solution** : travail préparatoire en réseau NAT VMware (`192.168.178.0/24`), puis bascule en **Bridged** sur le partage Wi-Fi du téléphone lors de la séance de groupe du vendredi.
- **`vmrun getGuestIPAddress` en erreur** : `open-vm-tools` absent sur les VM. **Solution** : récupération des IP via `C:\ProgramData\VMware\vmnetdhcp.leases` et scan du port 22.
- **Écriture Netplan bloquée** : `chmod 600` appliqué avant édition et indentation devant `EOF`. **Solution** : édition directe avec `sudo nano` et suppression de l'ancien `match.macaddress` hérité du clone `Ubuntu_Base`.

### Reste à faire (prochaine étape)
- Vendredi en séance : passer en **Bridged** sur le Wi-Fi du téléphone, adapter l'IP fixe dans Netplan et l'IP admin dans `ufw`, puis réaliser les tests `ping` et `nmap` depuis le poste candidat et le poste admin (avec captures).
- Rédiger la **matrice de flux**, le **tableau d'adressage** et le **schéma réseau**.
- **Partie 4 (droits système Linux)** : mettre en place l'authentification SSH par clé, désactiver la connexion directe en `root`, configurer `sudoers`.
