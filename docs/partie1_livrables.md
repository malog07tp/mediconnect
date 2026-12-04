# Partie 1 — Architecture réseau (MEDICONNECT)

> **Responsable :** Mehdi Hainneville  
> **Relecteur :** Malo Gicquel  
> **Références RGPD :** Art. 5.1.f (intégrité et confidentialité), Art. 32 (sécurité du traitement), principe du moindre privilège.

---

## 1. Principes d'architecture et choix techniques

L'infrastructure repose sur un réseau local Wi-Fi fourni par le partage de connexion d'un téléphone (qui sert uniquement de passerelle vers Internet).

- **Mode d'accès VMware (Accès par pont / *Bridged*)** : la VM du serveur LAMP (`srv-lamp`) est connectée en accès par pont sur la carte Wi-Fi du PC hôte afin d'apparaître comme une machine à part entière sur le réseau local, joignable par le poste admin/RH et le poste candidat.
- **Adressage statique sans DHCP** : toutes les adresses IP sont configurées manuellement (via Netplan sur Ubuntu, `dhcp4: false`) et choisies **en fin de plage** (`.201`, `.202`, `.203`).
  - *Justification technique* : éviter toute collision avec d'éventuels baux DHCP d'autres appareils et garantir la stabilité des règles de pare-feu et de filtrage IP d'administration.
  - *Justification RGPD (Art. 32)* : maîtrise complète des équipements autorisés sur le réseau et traçabilité fiable dans les journaux (nom d'hôte explicite `srv-lamp`).
- *(Note de suivi : la configuration Netplan et UFW a été validée en amont en environnement NAT VMware sur `192.168.178.201/24` avant bascule sur le réseau du téléphone).*

---

## 2. Tableau d'adressage

> *(Remplacer `192.168.X` par le sous-réseau réel du partage de connexion le jour de la séance).*

| Machine | Rôle | Support / OS | Adresse IP | Masque | Passerelle | DNS |
|---|---|---|---|---|---|---|
| **Serveur LAMP** (`srv-lamp`) | Apache2, PHP, MariaDB | VM Ubuntu (accès par pont) | `192.168.X.201` | `255.255.255.0` (`/24`) | `192.168.X.1` | `192.168.X.1` / `1.1.1.1` |
| **Poste admin / RH** | Administration SSH + interface admin/RH | PC portable ou VM | `192.168.X.202` | `255.255.255.0` (`/24`) | `192.168.X.1` | `192.168.X.1` |
| **Poste candidat** | Dépôt de candidature (navigateur) | PC portable ou VM | `192.168.X.203` | `255.255.255.0` (`/24`) | `192.168.X.1` | `192.168.X.1` |

---

## 3. Schéma réseau

> *(Pour le rapport PDF final : exporter le schéma ci-dessous en PNG/PDF via **draw.io** dans `captures/partie1/00_schema_reseau.png` en y faisant figurer le téléphone, les 3 machines, leurs IP/masques, le pare-feu UFW et les ports des flux).*

```mermaid
flowchart TB
    Tel["Téléphone (Point d'accès Wi-Fi)<br/>Passerelle : 192.168.X.1/24<br/>Accès Internet"]

    Cand["Poste Candidat<br/>IP : 192.168.X.203/24<br/>Navigateur Web"]
    Admin["Poste Admin / RH<br/>IP : 192.168.X.202/24<br/>Client SSH + Navigateur"]

    subgraph Server["VM Serveur LAMP (srv-lamp) — IP : 192.168.X.201/24"]
        UFW["Pare-feu local UFW<br/>(Politique : deny incoming)"]
        LAMP["Apache2 + PHP + MariaDB (127.0.0.1)<br/>OpenSSH"]
        UFW --> LAMP
    end

    Tel --- Cand
    Tel --- Admin
    Tel --- Server

    Cand -->|"TCP 80 (redir. HTTPS) & TCP 443 (HTTPS)"| UFW
    Admin -->|"TCP 22 (SSH) & TCP 443 (HTTPS Admin)"| UFW
```

---

## 4. Matrice de flux et règles du pare-feu

### 4.1 Matrice de flux justifiée

| Source | Destination | Protocole & Port | Autorisé | Justification (technique & RGPD) |
|---|---|---|---|---|
| Poste candidat | Serveur LAMP | TCP 443 | **Oui** | Dépôt des candidatures chiffré en transit (HTTPS, Art. 32 RGPD) |
| Poste candidat | Serveur LAMP | TCP 80 | **Oui** | Redirection automatique HTTP → HTTPS uniquement |
| Poste admin / RH | Serveur LAMP | TCP 22 | **Oui** | Administration système à distance en SSH, restreinte à l'IP admin |
| Poste admin / RH | Serveur LAMP | TCP 443 | **Oui** | Accès à l'interface RH/Admin en HTTPS (filtrage IP applicatif en Partie 4) |
| Serveur LAMP | Internet (via passerelle) | TCP 80/443, UDP/TCP 53 | **Oui (sortant)** | Mises à jour de sécurité système (`apt`) et résolution DNS |
| **Tout autre source / port** | **Serveur LAMP** | **Tout** | **Non** | **Moindre privilège** : blocage par défaut (`ufw default deny incoming`), ex. port 3306 (MariaDB) fermé |

### 4.2 Règles appliquées sur le serveur (`ufw`)

```bash
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow from 192.168.X.202 to any port 22 proto tcp comment 'SSH admin uniquement'
sudo ufw allow 80/tcp comment 'HTTP redirection HTTPS'
sudo ufw allow 443/tcp comment 'HTTPS candidatures et admin'
sudo ufw enable
sudo ufw status verbose
```

- **Preuve archivée :** `captures/partie1/02_ufw_status_srv_lamp.png`

---

## 5. Tests de validation et interprétations

### 5.1 Vérification de l'adressage statique (`ip a` et `ip route`)
- **Preuve :** `captures/partie1/01_ip_a_et_ip_route_srv_lamp.png`
- **Interprétation :** La commande `ip a` confirme l'attribution statique de l'adresse IP sur l'interface `ens33` sans mention `dynamic` (DHCP désactivé). `ip route` valide la route par défaut (`proto static`) vers la passerelle. Cela garantit la stabilité des règles de filtrage IP (Art. 32 RGPD).

### 5.2 Vérification des règles du pare-feu (`sudo ufw status verbose`)
- **Preuve :** `captures/partie1/02_ufw_status_srv_lamp.png`
- **Interprétation :** UFW est actif avec une politique par défaut `deny (incoming)`. Seul le poste administrateur est autorisé sur le port `22/tcp` (SSH), et les ports `80/tcp` et `443/tcp` sont ouverts pour le service web. Tout autre port (dont MariaDB `3306`) est bloqué conformément au principe du moindre privilège.

### 5.3 Tests de connectivité (`ping`) — *[À compléter vendredi sur le réseau du téléphone]*
- **Preuve attendue :** `captures/partie1/03_ping_inter_machines.png`
- **Interprétation :** *(À compléter après exécution : `ping` réussis entre `srv-lamp`, poste admin, poste candidat et passerelle/Internet `1.1.1.1`)*.

### 5.4 Scan `nmap` depuis le poste candidat — *[À compléter vendredi]*
- **Commande :** `nmap -Pn 192.168.X.201`
- **Preuve attendue :** `captures/partie1/04_nmap_depuis_candidat.png`
- **Interprétation :** *(À compléter après exécution : le port `22/tcp` doit apparaître `filtered`, prouvant qu'un candidat ne peut pas joindre le service d'administration SSH).*

### 5.5 Scan `nmap` depuis le poste admin — *[À compléter vendredi]*
- **Commande :** `nmap -Pn 192.168.X.201`
- **Preuve attendue :** `captures/partie1/05_nmap_depuis_admin.png`
- **Interprétation :** *(À compléter après exécution : le port `22/tcp` doit apparaître `open`, prouvant que seul le poste administrateur autorisé accède au service SSH).*
