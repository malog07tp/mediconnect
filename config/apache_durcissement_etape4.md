# Durcissement Apache (étape 4) : lignes modifiées

Validé sur la VM de labo le 11/12/2026 (captures `captures/partie2/04` et `05`). À appliquer sur srv-lamp (état « avant » : capture `06`).

## /etc/apache2/conf-available/security.conf

| Directive | Avant (défaut Ubuntu 26.04) | Après |
| --- | --- | --- |
| `ServerTokens` | `OS` | `Prod` |
| `ServerSignature` | `On` | `Off` |
| `TraceEnable` | `Off` | `Off` (déjà le cas, conservé explicitement) |

## /etc/apache2/apache2.conf (bloc `<Directory /var/www/>`)

| Avant | Après |
| --- | --- |
| `Options Indexes FollowSymLinks` | `Options -Indexes` |

## /etc/apache2/conf-available/servername.conf (étape 3)

```apache
ServerName mediconnect.local
```

## Modules désactivés

`a2dismod -f autoindex status userdir cgi` (`userdir` et `cgi` étaient déjà désactivés).

## Commandes

```bash
sudo cp /etc/apache2/conf-available/security.conf /etc/apache2/conf-available/security.conf.avant-etape4
sudo cp /etc/apache2/apache2.conf /etc/apache2/apache2.conf.avant-etape4
sudo sed -i 's/^ServerTokens .*/ServerTokens Prod/; s/^ServerSignature .*/ServerSignature Off/; s/^TraceEnable .*/TraceEnable Off/' /etc/apache2/conf-available/security.conf
sudo sed -i 's/Options Indexes FollowSymLinks/Options -Indexes/' /etc/apache2/apache2.conf
sudo a2dismod -f autoindex status userdir cgi
sudo apache2ctl configtest && sudo systemctl restart apache2
```
