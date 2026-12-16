# Serveur Linux du Fût d’Amphi

Groupe 12 – Noah S. – 16 décembre 2026

## Les sites du bar

J’ai testé les deux espaces depuis mon PC en HTTPS. L’intranet affiche « Intranet du Fût d’Amphi » et l’extranet affiche « Espace des cercles ». Les deux arrivent sur `/index.php?action=connexion`. Le navigateur utilise le même serveur pour les deux sites. C’est le nom demandé qui permet à Apache de choisir le bon dossier.

| Adresse | Dossier servi par Apache |
| --- | --- |
| https://intranet.futamphi.lan/ | `/var/www/futamphi-app/public/intranet` |
| https://extranet.futamphi.lan/ | `/var/www/futamphi-app/public/extranet` |

J’ai gardé la page « Le Fut d'Amphi - serveur web OK » sur `www`. Elle sert à vérifier rapidement qu’Apache répond. On la retrouve aussi sur le port 80. Pour accéder à l’application, on utilise les deux adresses du tableau en HTTPS.

Les deux espaces sont définis dans `/etc/httpd/conf.d/futamphi-sites.conf`. Le fichier `futamphi-https.conf` gère `www`. J’ai vérifié la configuration d’Apache et de PHP-FPM, puis chargé les pages de connexion, la feuille de style et le JavaScript. Tous ces fichiers ont répondu avec le code 200.

Mon PC accepte les certificats des trois sites. Celui de `www` expire le 15 mars 2027 et celui des deux espaces le 16 mars 2027.

## Réseau et heure

La VM `futamphi-linux` tourne sous AlmaLinux 9.9 sur Hyper-V. Le profil `futamphi-bar` donne à `eth0` l’adresse fixe `192.168.1.2/26`. La passerelle `192.168.1.62` répond au ping depuis la VM. Le serveur DNS Windows `192.168.1.1` renvoie `192.168.1.2` pour les trois noms.

L’horloge de la VM retardait d’un peu plus de trois minutes. Les quatre serveurs de temps externes ne répondaient plus. Pour que la VM garde l’heure sur le réseau du bar même sans Internet, j’ai ajouté cette ligne dans `/etc/chrony.conf` en gardant les sources AlmaLinux existantes.

```conf
refclock PHC /dev/ptp_hyperv refid HYPR poll 2 dpoll -2 stratum 3 prefer
```

Après le redémarrage de Chrony, `chronyc -n sources` affichait `#* HYPR`. La VM suit donc l’horloge du PC qui l’héberge. Chrony a corrigé un retard de 185,49 secondes. J’ai comparé l’heure renvoyée par les trois sites avec celle du PC. Elles correspondaient à la seconde près.

Après le redémarrage de Chrony, j’ai retrouvé une requête du switch dans `chronyc -n clients` et aucun rejet. Windows reste sa source préférée d’après le [journal](journal-serveur-linux.md). Au moment du test, Windows répondait aux requêtes NTP mais se déclarait non synchronisé. Je n’ai pas provoqué de basculement sur le switch.

## Services et accès

Apache, PHP-FPM, MariaDB, SSH, firewalld, Chrony et cron sont actifs et démarrent avec la VM. Aucune unité systemd n’était en échec au moment du contrôle.

J’ai vérifié les quatre erreurs du 16 décembre dans le journal système.

- À 9 h 14 et à 14 h 39, `dnf makecache` n’a pas pu actualiser le dépôt AppStream. La VM n’arrivait pas à résoudre `mirrors.almalinux.org` et, au second essai, `ftp.belnet.be`. Les noms internes du bar fonctionnent. Il faudra retester les dépôts avec un accès Internet.
- À 16 h 20, une demande `sudo` interrompue a généré deux messages pour le même processus. Les commandes suivantes avec `sudo` ont fonctionné.

SELinux est en mode `Enforcing`. La carte `eth0` est dans la zone `public` de firewalld. Elle autorise SSH, HTTP, HTTPS et le client DHCPv6. Pour NTP, une règle séparée autorise uniquement le switch (`192.168.1.62`) sur le port UDP 123. Chrony applique la même restriction. Le test depuis mon PC expire donc comme prévu.

Les quatre comptes du groupe sont dans `wheel`. J’ai retrouvé le fichier `authorized_keys` pour Noah, Moufid, Zachari et Vincenzo.

## Disques et quotas

La VM voit deux processeurs virtuels et 3 Gio de mémoire. Sur le disque système de 40 Gio, la partition racine est utilisée à 7 %. Le deuxième disque de 4 Gio est monté sur `/srv/quotas` en XFS.

J’ai vérifié que XFS comptabilise les écritures et applique les limites aux quatre comptes. Chacun peut dépasser 400 Mio pendant sept jours, sans aller au-delà de 500 Mio. Ces limites concernent uniquement les fichiers placés sur `/srv/quotas`.

## Base de données et sauvegardes

MariaDB 10.5.29 écoute sur `127.0.0.1:3306`. PHP dispose de `mysqli`, `pdo_mysql` et du module LDAP.

Le script installé sauvegarde `futamphi` (21 tables et vues au total). L’autre base, `fut_amphi`, est vide. J’ai compté 16 instructions `CREATE TABLE` dans l’export. Le projet prévoit 16 tables et 5 vues. Il reste à contrôler les vues après restauration.

La tâche cron de root lance `/usr/local/sbin/backup.sh` chaque jour à 2 h. J’ai contrôlé la dernière sauvegarde disponible dans `/var/backups/futamphi`, celle du 16 décembre à 13 h 56. Le fichier SQL compressé passe le test gzip et l’archive web contient bien les deux fichiers `index.php` de l’intranet et de l’extranet.

Le 14 décembre, j’avais restauré les fichiers du site et les configurations Apache et firewalld dans un dossier temporaire. Il reste à tester la restauration de la base et à vérifier qu’une copie existe en dehors de la VM.

## Commandes utilisées sur la VM

```bash
ip -br -4 addr
ip route
getent hosts www.futamphi.lan intranet.futamphi.lan extranet.futamphi.lan
chronyc -n sources
chronyc tracking
sudo chronyc -n clients
sudo journalctl -b -p err --no-pager
sudo journalctl -b -u dnf-makecache.service --no-pager
systemctl --failed
systemctl is-active httpd php-fpm mariadb sshd firewalld chronyd crond
sudo httpd -t
sudo httpd -S
sudo php-fpm -t
sudo firewall-cmd --zone=public --list-all
sudo sshd -T | grep -E '^(passwordauthentication|permitrootlogin|pubkeyauthentication) '
findmnt /srv/quotas
sudo xfs_quota -x -c 'state -u' -c 'report -h -u' /srv/quotas
sudo crontab -l
```
