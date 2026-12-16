# Configuration de FutAmphi-Linux

Réglages relevés le 14 décembre 2026. Le [journal](journal-serveur-linux.md) reprend les essais et les écarts avec le script SW1 publié depuis.

| Élément | Configuration |
| --- | --- |
| Hyper-V | Génération 2, 2 vCPU, 4 Go de RAM, disque système de 40 Gio |
| Système | AlmaLinux 9.9 Minimal, `futamphi-linux`, Europe/Brussels, NTP actif |
| Réseau externe | `FutAmphi-Ethernet`, carte Realtek, port 1/2 non tagué, VLAN 20 lors du test |
| NetworkManager | Profil `futamphi-bar`, interface `eth0`, IPv4 statique `192.168.1.2/26` |
| Routage | Passerelle prévue `192.168.1.62` injoignable lors du test, DNS absent |
| Apache | HTTP sur TCP 80, fichier `/etc/httpd/conf.d/futamphi.conf`, racine `/var/www/futamphi/public`, indexation désactivée |
| Services au démarrage | `httpd`, `php-fpm`, `firewalld` |
| Accès | SELinux Enforcing, zone public sur eth0, HTTP et SSH autorisés, règle Cockpit retirée |
| Comptes | Trois comptes ajoutés au groupe `wheel`. Connexion par clé et sudo à confirmer pour chacun |
| Stockage | Disque de 4 Gio, XFS sous `/srv/quotas`, montage par UUID dans `/etc/fstab` avec `uquota` |
| Quotas | Quatre comptes, 400 Mio souples, 500 Mio maximum, grâce de 7 jours |

## Contrôles sur la VM après redémarrage

```bash
hostnamectl
timedatectl
nmcli -f ipv4.method,ipv4.addresses,ipv4.gateway,ipv4.dns connection show futamphi-bar
ip -br -4 addr show eth0
ip route
ping -c 3 192.168.1.1
sudo httpd -t
sudo httpd -S
systemctl is-enabled httpd php-fpm firewalld
systemctl is-active httpd php-fpm firewalld
getenforce
sudo firewall-cmd --get-active-zones
sudo firewall-cmd --zone=public --list-services
getent group wheel
curl -fsS http://localhost/
sudo findmnt --verify
findmnt --mountpoint /srv/quotas
sudo xfs_quota -x -c 'state -u' -c 'report -h -u' /srv/quotas
```

Vérifier que les trois services sont actifs, qu’Apache indique `Syntax OK` et que XFS affiche `Accounting: ON` et `Enforcement: ON` avec les quatre limites.

Depuis Windows Server, lancer `curl.exe -fsS http://192.168.1.2/`. La réponse attendue contient `Le Fut d'Amphi - serveur web OK`. Ce test vérifie la page d’accueil HTTP. Il ne valide ni PHP ni la passerelle.

## Sauvegarde locale

L’archive contient le site, les configurations Apache de `conf.d` et les zones firewalld. Pour consulter son contenu sans écraser les fichiers en service, lancer la commande suivante.

```bash
sudo tar -tzf /var/backups/futamphi/web-2026-12-14-140503.tar.gz
```

La restauration des fichiers a été testée dans un dossier temporaire. La copie hors VM et la restauration de la base restent à prévoir.
