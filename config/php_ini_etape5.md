# Durcissement PHP (étape 5) : /etc/php/8.5/apache2/php.ini

Validé sur la VM de labo le 18/12/2026 (captures `captures/partie2/08` et `09`). État « avant » de srv-lamp : capture `12`.

| Directive | Défaut Ubuntu 26.04 (PHP 8.5.4) | Valeur retenue |
| --- | --- | --- |
| `expose_php` | `Off` | `Off` |
| `display_errors` | `Off` | `Off` |
| `display_startup_errors` | `Off` | `Off` |
| `log_errors` | `On` | `On` |
| `session.use_strict_mode` | `0` | `1` |
| `session.cookie_secure` | (commenté) | `1` |
| `session.cookie_httponly` | (vide) | `1` |
| `session.cookie_samesite` | (vide) | `Strict` |

Effet mesuré : le cookie de session passe de `PHPSESSID=…; path=/` à `PHPSESSID=…; path=/; secure; HttpOnly; SameSite=Strict`.

```bash
sudo cp /etc/php/8.5/apache2/php.ini /etc/php/8.5/apache2/php.ini.avant-etape5
sudo sed -i 's/^;\?session.cookie_httponly *=.*/session.cookie_httponly = 1/; s/^;\?session.cookie_secure *=.*/session.cookie_secure = 1/; s/^;\?session.cookie_samesite *=.*/session.cookie_samesite = Strict/; s/^;\?session.use_strict_mode *=.*/session.use_strict_mode = 1/' /etc/php/8.5/apache2/php.ini
sudo apache2ctl configtest && sudo systemctl restart apache2
```
