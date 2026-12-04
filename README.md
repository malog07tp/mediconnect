# Projet RGPD 3A — MEDICONNECT

Plateforme de candidatures en ligne pour MEDICONNECT (Lyon), à concevoir, déployer, sécuriser puis évaluer au regard du RGPD.
Interlocuteur : M. Grospire, responsable de traitement. Enseignant : M. Fenêtre.

Sujet : M. Fenêtre, MEDICONNECT v2 2026 (distribué en cours).

## Équipe

| Membre | Parties | Relit |
|---|---|---|
| Mehdi Hainneville | 1 (réseau, VM, UFW) + droits système de la 4 (sudoers, SSH, logrotate) | Aymen |
| Aymen Idrissi | 2 (Apache, PHP, MariaDB, HTTPS) + 5 (PIA CNIL) | Malo |
| Malo Gicquel | 3 (formulaire) + droits applicatifs de la 4 + 6 (synthèse) | Mehdi |

## Organisation du dépôt

| Dossier | Contenu |
|---|---|
| `sql/` | script de création de la base, de la table et de l'utilisateur SQL |
| `formulaire/` | code HTML/PHP du formulaire de candidature et de l'interface RH/admin |
| `config/` | fichiers de configuration du serveur (Netplan, UFW, Apache, PHP, MariaDB, logrotate, sudoers) |
| `captures/` | captures des tests pour le rapport (`partie1/`, `partie2/`…) |
| `docs/` | rapport, journal de bord, export PIA |

## Environnement

- Serveur `srv-lamp` : VM Ubuntu sous VMware (validé par l'enseignant), accès par pont sur le Wi-Fi du téléphone, IP fixe en `.201`.
- Poste admin en `.202`, poste candidat en `.203`.
- Base `mediconnect` en `utf8mb4`.

## Lancer la base en local

```bash
mysql -u root -p < sql/schema.sql
```

## Avancement

- [x] Partie 1 : adressage, schéma, matrice de flux, UFW (reste ping / nmap sur le Wi-Fi du téléphone)
- [ ] Partie 2 : LAMP + HTTPS
- [x] Partie 3 : table `candidatures` (v1)
- [ ] Partie 3 : formulaire + sécurité (PDO, CSRF, XSS) + tests d'attaque
- [ ] Partie 4 : droits et journalisation
- [ ] Partie 5 : PIA
- [ ] Partie 6 : synthèse et plan de mise en conformité
