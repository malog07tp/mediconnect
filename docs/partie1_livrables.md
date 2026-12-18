# Partie 1 — Architecture réseau (MEDICONNECT)

> **Responsable :** Mehdi Hainneville
> **Relecteur :** Malo Gicquel
> **Références RGPD :** art. 5.1.f (intégrité et confidentialité), art. 32 (sécurité du traitement), principe du moindre privilège.
> **Rapport final :** section 2 « Architecture réseau ».

---

## 1. Principes d'architecture et choix techniques

Les trois machines du groupe sont reliées au point d'accès Wi-Fi d'un iPhone (partage de connexion), qui sert de passerelle vers Internet. Le serveur est une VM ; les postes admin/RH et candidat sont deux Mac.

- **Ubuntu et VMware Workstation** à la place de Debian et VirtualBox : choix accepté par l'enseignant le 4 décembre. Les commandes (`apt`, Netplan, UFW, Apache) restent celles de la famille Debian.
- **Accès par pont (*Bridged*)** : dans le *Virtual Network Editor* de VMware, le réseau `VMnet0` est relié à la carte Wi-Fi du PC hôte (Realtek 8821CE), et la VM `srv-lamp` est branchée sur `VMnet0`. La VM apparaît ainsi comme une machine à part entière du réseau Wi-Fi, avec sa propre adresse MAC, joignable par les deux Mac.
- **Adressage statique, sans DHCP** : chaque adresse est saisie à la main (Netplan `dhcp4: false` sur le serveur, emplacement réseau « MEDICONNECT » en configuration manuelle sur les Mac).
  - *Justification technique* : les règles du pare-feu et le filtrage IP de l'interface d'administration (Partie 4) reposent sur des adresses fixes ; une adresse qui change casserait ou contournerait ces règles.
  - *Justification RGPD (art. 32)* : on maîtrise la liste des machines autorisées, et les journaux associent chaque action à une adresse stable (traçabilité).
- **Réseau du hotspot en /28** : l'iPhone distribue le réseau `172.20.10.0/28` (masque `255.255.255.240`), soit 16 adresses dont 14 utilisables (`.1` à `.14`, `.15` = diffusion). La passerelle est `.1`. Les adresses `.11`, `.12` et `.13` ont été choisies en haut de plage pour rester à l'écart des adresses distribuées automatiquement aux autres appareils.
- **Démarche de test** : la configuration Netplan et UFW a d'abord été validée sur un réseau NAT de VMware (`192.168.178.201/24`, captures 01 et 02), puis rejouée sur le réseau réel. Depuis le 4 décembre, à la demande de l'enseignant, `srv-lamp` est le serveur de production : chaque changement est d'abord testé sur une VM de labo, et un snapshot VMware est pris avant chaque changement important.

---

## 2. Tableau d'adressage

| Machine | Rôle | Support / OS | Adresse IP | Masque | Passerelle | DNS |
|---|---|---|---|---|---|---|
| iPhone (partage de connexion) | Point d'accès Wi-Fi, passerelle | iOS | `172.20.10.1` | `255.255.255.240` (`/28`) | — | — |
| **Serveur LAMP** (`srv-lamp`) | Apache2, PHP, MariaDB, SSH | VM Ubuntu, VMware, accès par pont | `172.20.10.11` | `255.255.255.240` (`/28`) | `172.20.10.1` | `172.20.10.1`, `1.1.1.1` |
| **Poste admin / RH** | Administration SSH, interface RH/admin | Mac 1 (macOS) | `172.20.10.12` | `255.255.255.240` (`/28`) | `172.20.10.1` | `172.20.10.1` |
| **Poste candidat** | Dépôt de candidature (navigateur) | Mac 2 (macOS) | `172.20.10.13` | `255.255.255.240` (`/28`) | `172.20.10.1` | `172.20.10.1` |

Configuration Netplan du serveur (`/etc/netplan/00-installer-config.yaml`, droits `600`) :

```yaml
network:
  version: 2
  renderer: networkd
  ethernets:
    ens33:
      dhcp4: false
      addresses:
        - 172.20.10.11/28
      routes:
        - to: default
          via: 172.20.10.1
      nameservers:
        addresses:
          - 172.20.10.1
          - 1.1.1.1
```

Appliquée avec `sudo netplan try` (retour arrière automatique si la connexion est perdue), puis validée. Le fichier est en `chmod 600` car Netplan refuse un fichier lisible par tous.

---

## 3. Schéma réseau

![Schéma réseau MEDICONNECT](../captures/partie1/00_schema_reseau.png)

Source modifiable : `captures/partie1/00_schema_reseau.drawio`. Le schéma montre l'iPhone (passerelle `.1`), les trois machines avec leur adresse et leur masque, le pare-feu UFW du serveur et les flux autorisés (vert) ou bloqués (rouge).

---

## 4. Matrice de flux et règles du pare-feu

### 4.1 Matrice de flux justifiée

| Source | Destination | Protocole et port | Autorisé | Justification (technique et RGPD) |
|---|---|---|---|---|
| Poste candidat (`.13`) | `srv-lamp` (`.11`) | TCP 443 | **Oui** | Dépôt des candidatures chiffré en transit (HTTPS, art. 32 et 5.1.f) |
| Poste candidat (`.13`) | `srv-lamp` (`.11`) | TCP 80 | **Oui** | Uniquement pour être redirigé vers HTTPS (Partie 2) |
| Poste admin (`.12`) | `srv-lamp` (`.11`) | TCP 22 | **Oui** | Administration du serveur en SSH, réservée à l'adresse du poste admin |
| Poste candidat (`.13`) | `srv-lamp` (`.11`) | TCP 22 | **Non** | Un candidat n'a pas à administrer le serveur (moindre privilège) |
| Poste admin (`.12`) | `srv-lamp` (`.11`) | TCP 443 | **Oui** | Interface RH/admin en HTTPS ; filtrage par adresse IP côté Apache en Partie 4 |
| Toutes machines | Toutes machines | ICMP | **Oui** | Tests de connectivité (`ping`) |
| `srv-lamp` (`.11`) | Internet via `.1` | TCP 80/443, UDP 53 | **Oui (sortant)** | Mises à jour de sécurité (`apt`) et résolution DNS |
| **Tout le reste** | **`srv-lamp`** | **Tout** | **Non** | Moindre privilège : refus par défaut, dont MariaDB 3306 (écoute sur `127.0.0.1`) |

### 4.2 Règles appliquées sur le serveur (UFW)

```bash
sudo ufw default deny incoming     # tout ce qui entre est refusé sauf exception
sudo ufw default allow outgoing    # le serveur peut sortir (mises à jour, DNS)
sudo ufw allow from 172.20.10.12 to any port 22 proto tcp comment 'SSH admin uniquement'
sudo ufw allow 80/tcp comment 'HTTP, redirection vers HTTPS'
sudo ufw allow 443/tcp comment 'HTTPS candidatures et admin'
sudo ufw enable
sudo ufw status numbered
```

UFW est un pare-feu à états : les réponses aux connexions sortantes du serveur sont acceptées automatiquement, sans règle entrante supplémentaire. Les règles 80 et 443 existent aussi en IPv6 ; la règle SSH, liée à une adresse IPv4, n'existe qu'en IPv4.

Pendant la bascule, une règle SSH temporaire autorisait le PC hôte (`172.20.10.2`) ; elle a été supprimée une fois les tests faits (`sudo ufw delete <numéro>`, du plus grand numéro au plus petit pour ne pas décaler la liste). Depuis, même le PC hôte n'a plus accès au SSH : l'administration se fait depuis le poste admin ou la console VMware.

État final (`ufw status numbered`) :

| N° | Port | Action | Source |
|---|---|---|---|
| 1 | 80/tcp | ALLOW IN | Anywhere |
| 2 | 443/tcp | ALLOW IN | Anywhere |
| 3 | 22/tcp | ALLOW IN | 172.20.10.12 (SSH admin uniquement) |
| 4 | 80/tcp (v6) | ALLOW IN | Anywhere (v6) |
| 5 | 443/tcp (v6) | ALLOW IN | Anywhere (v6) |

---

## 5. Tests de validation et interprétation

### 5.1 Pont VMware sur le Wi-Fi
- **Preuve :** `captures/partie1/03_vmnet0_bridged_wifi.png`
- **Interprétation :** `VMnet0` est en mode *Bridged* sur la carte Wi-Fi Realtek. La VM partage donc le réseau du hotspot au lieu d'être cachée derrière le NAT du PC.

### 5.2 Adressage statique et route (`ip a`, `ip route`)
- **Preuves :** `captures/partie1/04_ip_fixe_pont_srv_lamp.png` (réseau réel) ; `01_ip_a_et_ip_route_srv_lamp.png` (premier test sur le réseau NAT de labo).
- **Interprétation :** `ens33` porte `172.20.10.11/28` sans la mention `dynamic`, ce qui prouve qu'aucun bail DHCP n'est utilisé. `ip route` montre la route par défaut via `172.20.10.1` avec `proto static` : elle vient de notre configuration et non d'un serveur DHCP.

### 5.3 Connectivité (`ping`, `ip neigh`)
- **Preuve :** `captures/partie1/05_ping_srv_vers_postes.png`
- **Interprétation :** depuis `srv-lamp`, les `ping` vers la passerelle `.1`, le poste admin `.12` et le poste candidat `.13` répondent sans perte (0 %). `ip neigh` (équivalent de `arp -a`) montre une adresse MAC différente pour chaque machine : ce sont bien trois appareils distincts sur le même réseau.

### 5.4 Pare-feu actif (`ufw status`)
- **Preuves :** `captures/partie1/06_ufw_ssh_admin_seul.png` (réseau réel) ; `02_ufw_status_srv_lamp.png` (labo NAT).
- **Interprétation :** politique par défaut `deny (incoming)`, SSH ouvert uniquement depuis `172.20.10.12`, 80 et 443 ouverts à tous. Aucun autre port n'est accessible, en particulier MariaDB (3306).

### 5.5 Scan `nmap` depuis le poste admin (`.12`)
- **Commande :** `nmap -Pn -p 22,80,443,3306 172.20.10.11`
- **Preuve :** `captures/partie1/07_nmap_poste_admin.png`
- **Interprétation :** le port 22 est `open` : le poste admin, seul autorisé, atteint le service SSH. Le port 3306 reste `filtered` : la base n'est pas joignable depuis le réseau, même par l'admin.

### 5.6 Scan `nmap` depuis le poste candidat (`.13`)
- **Commande :** `nmap -Pn -p 22,80,443,3306 172.20.10.11`
- **Preuve :** `captures/partie1/08_nmap_poste_candidat.png`
- **Interprétation :** les ports 22 et 3306 sont `filtered` : UFW jette les paquets sans répondre, le candidat ne peut ni administrer le serveur ni interroger la base. Les ports 80 et 443 sont `closed` et non `filtered` : le pare-feu les laisse passer, mais aucun service n'écoutait encore au moment du test (Apache installé ensuite en Partie 2). La différence entre `filtered` (bloqué par le pare-feu) et `closed` (autorisé mais sans service) prouve que le filtrage dépend bien de la source.

### 5.7 Version du système du serveur
- **Commande :** `lsb_release -a`
- **Preuve :** `captures/partie1/09_version_ubuntu_srv_lamp.png`
- **Interprétation :** `srv-lamp` tourne sous Ubuntu 26.04.1 LTS. Une version LTS (support à long terme) reçoit des correctifs de sécurité pendant plusieurs années, ce qui permet de garder le serveur à jour dans la durée (art. 32). Les VM de labo sont créées dans la même version pour que les tests reflètent la production.

### 5.8 Point de restauration
- **Commande (PC hôte) :** `vmrun listSnapshots VM-Web\VM-Web.vmx` (`VM-Web` est le nom de `srv-lamp` dans VMware)
- **Preuve :** `captures/partie1/10_snapshot_srv_lamp.png`
- **Interprétation :** snapshots VMware `P1-reseau-UFW-OK-2026-12-04` (réseau et pare-feu validés), `P2-avant-durcissement-P4-2026-12-11` (avant le durcissement d'Apache et les droits système) et `P2-Apache-PHP-OK-2026-12-18` (Apache et PHP durcis). Ils permettent de rétablir rapidement le serveur en cas d'erreur (art. 32.1.c : capacité à rétablir la disponibilité).

---

## 6. Bilan RGPD de la Partie 1

| Mesure | Ce qu'elle protège | Lien RGPD |
|---|---|---|
| Refus par défaut des connexions entrantes | Limite la surface d'attaque aux seuls services utiles | Art. 32, moindre privilège |
| SSH limité au poste admin | Seul l'administrateur peut agir sur le système | Art. 32, art. 5.1.f |
| MariaDB injoignable depuis le réseau | Les candidatures ne sont lisibles qu'à travers l'application | Art. 5.1.f (confidentialité) |
| HTTPS pour le dépôt (préparé ici, mis en place en Partie 2) | Chiffrement des données en transit | Art. 32.1.a |
| Adresses fixes | Règles stables et journaux exploitables | Traçabilité, art. 5.2 (responsabilité) |
| Snapshots avant changement | Retour rapide à un état sain | Art. 32.1.c (disponibilité, résilience) |
