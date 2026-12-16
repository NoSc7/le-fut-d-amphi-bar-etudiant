# Journal de bord — Serveur Linux du Fût d’Amphi

**Groupe 12 · Noah S.**

## 16 décembre 2026

J’ai testé l’intranet et l’extranet depuis mon PC. Les deux adresses utilisent la même IP, mais chacune ouvre la bonne page de connexion en HTTPS. J’ai aussi vérifié le chargement du CSS et du JavaScript.

La VM avait un peu plus de trois minutes de retard. Les serveurs NTP externes ne répondaient plus. J’ai ajouté l’horloge de l’hôte Hyper-V dans Chrony, puis redémarré le service. Linux a rattrapé 185 secondes. J’ai ensuite retrouvé une requête du switch dans la liste des clients NTP.

J’ai vérifié les quotas et la sauvegarde de 13 h 56. Le script sauvegarde bien la base `futamphi`. Celle avec le tiret bas, `fut_amphi`, est vide. J’ai contrôlé les archives, il me reste à restaurer la base pour vérifier les données et les vues.

J’ai repris les commandes et le détail des quatre erreurs du journal système dans la [configuration Linux](configuration-linux.md).

## 15 décembre 2026

### Documentation du serveur

J’ai regroupé le journal et la [configuration Linux](configuration-linux.md) dans le dossier `docs serveur linux` de la branche `Serveur-Linux`. J’ai ajouté les commandes pour contrôler le réseau, Apache, PHP-FPM, le pare-feu et les quotas après un redémarrage. Ces contrôles restent à refaire sur la VM.

### Vérification du plan de câblage

J’ai comparé le câblage testé la veille avec le script du switch publié sur GitHub.

Le script SW1 intégré à `main` par la PR #52 affecte le VLAN 20 aux invités et le VLAN 5 aux serveurs. Il garde Linux sur 1/2, place Windows sur 1/1 et désactive 1/3. Vérifier le câblage et les VLAN actifs avant de refaire les tests de la [fiche de configuration Linux](configuration-linux.md).

J’ai aussi relevé qu’il fallait remettre en place la synchronisation de l’heure (NTP) sur le switch. La synchronisation appliquée, le switch se synchronise sur le Serveur Windows en "prefer" et en cas de secours sur le serveur Linux grâce a Chrony.

## 14 décembre 2026

Mon objectif était de préparer la VM qui hébergera l’application du bar, puis de montrer qu’un autre poste pouvait joindre le serveur et que je pouvais restaurer les fichiers du site.

### Installer la VM et la mettre sur le réseau du bar

J’ai installé AlmaLinux 9.9 Minimal sur une nouvelle VM Hyper-V de génération 2, avec 2 processeurs virtuels, 4 Go de RAM et un disque système de 40 Gio. J’ai monté l’ISO sur le lecteur DVD virtuel, puis je l’ai retirée après l’installation pour démarrer sur le disque. La connexion avec mon compte Linux a réussi. Le nom d’hôte est `futamphi-linux` et le fuseau horaire `Europe/Brussels`. La synchronisation de l’heure est active.

J’ai d’abord installé les paquets via le `Default Switch`, puis raccordé la VM au réseau du projet via `FutAmphi-Ethernet`, le commutateur Hyper-V externe lié à la carte Ethernet Realtek. Le profil NetworkManager `futamphi-bar` configure `eth0` en **192.168.1.2/26**, avec **192.168.1.62** comme passerelle prévue. Le serveur est sur le **VLAN 20 Serveurs**, sur un port d’accès du switch.

```bash
ip -br -4 addr show eth0
ip route
curl -fsS http://localhost/
```

**Résultat.** La page a répondu depuis mon PC Windows en `192.168.1.10/26` et depuis la VM de Moufid. Le test depuis sa VM a validé l’accès au serveur par le switch physique. Lors du contrôle réseau, la VM n’avait aucun DNS configuré et le ping vers la passerelle renvoyait `Destination Host Unreachable`. Ce problème n’a pas empêché l’accès HTTP dans le même VLAN. L’accès aux dépôts AlmaLinux sur le réseau du bar reste à vérifier.

Le 14 décembre, Linux sur 1/2 a reçu trois réponses sur trois de Windows Server (`192.168.1.1`, port 1/3). Le switch avait appris les adresses MAC sur les deux ports du VLAN 20. Ce test confirme la communication locale entre serveurs.

### Installer Apache et valider PHP

J’ai installé Apache et PHP-FPM sur AlmaLinux. Apache reçoit les requêtes HTTP et transmet les scripts PHP à PHP-FPM. J’ai mis la configuration du site dans `/etc/httpd/conf.d/futamphi.conf`. Le dossier exposé par Apache est `/var/www/futamphi/public`, avec l’affichage du contenu des répertoires désactivé. Les fichiers de configuration de l’application pourront être stockés en dehors de ce dossier.

```bash
sudo httpd -t
systemctl is-enabled httpd php-fpm firewalld
systemctl is-active httpd php-fpm firewalld
curl -fsS http://localhost/
```

**Résultat.** Apache retourne `Syntax OK`, les trois services sont actifs et démarrent automatiquement. Le premier test PHP a affiché le code brut. Après activation de PHP-FPM et redémarrage d’Apache, le même test a renvoyé `PHP OK`. J’ai supprimé le script de test et gardé la page d’accueil **Le Fut d'Amphi - serveur web OK** pour les essais entre postes. Apache est toujours en service.

### Sécuriser l’accès au serveur

J’ai vérifié que **SELinux est en mode `Enforcing`**. L’interface `eth0` est dans la zone `public` de firewalld. J’ai autorisé HTTP pour la démo et supprimé la règle Cockpit, dont on ne se servait pas. SSH reste accessible pour l’administration.

```bash
getenforce
sudo firewall-cmd --zone=public --list-services
sudo ss -lntp
```

J’ai testé ma connexion SSH avec ma clé depuis Windows. J’ai créé un compte Linux nominatif pour chacun des trois autres membres et vérifié qu’ils appartiennent au groupe `wheel`. Pour Moufid, le fichier `authorized_keys` était absent au premier essai. Après l’ajout de sa clé, j’ai vérifié son empreinte sur le serveur. Il reste à confirmer sa connexion par clé et son accès à `sudo`, ainsi que les tests des deux autres comptes, avant de désactiver les mots de passe dans SSH.

### Limiter l’espace disque par compte

J’ai ajouté un deuxième disque virtuel de **4 Gio** pour isoler les espaces de travail. Une fois le disque neuf identifié comme `/dev/sdb`, je l’ai formaté en XFS et monté sous `/srv/quotas` avec `uquota`. Chaque compte possède son dossier privé. Les quotas s’appliquent aux fichiers de ces comptes sur ce volume.

| Réglage | Valeur |
| --- | --- |
| Limite souple par compte | 400 Mio |
| Limite dure par compte | 500 Mio |
| Période de grâce | 7 jours |

**Preuve.** XFS affiche `Accounting: ON` et `Enforcement: ON`. Le rapport confirme les quatre quotas. Un essai d’allocation de **501 Mio**, exécuté sans `sudo` avec mon compte, a renvoyé `Disk quota exceeded`. J’ai enregistré le montage dans `/etc/fstab` par UUID. `findmnt --verify` indique zéro erreur et zéro avertissement. La persistance après redémarrage reste à vérifier.

```bash
findmnt --mountpoint /srv/quotas
sudo xfs_quota -x -c 'state -u' -c 'report -h -u' /srv/quotas
```

### Sauvegarder et vérifier la restauration des fichiers

J’ai créé l’archive locale `/var/backups/futamphi/web-2026-12-14-140503.tar.gz`. Elle contient les fichiers du site, les configurations Apache de `conf.d` et les zones firewalld. Je l’ai extraite dans un dossier temporaire, puis j’ai comparé le contenu des trois dossiers restaurés aux originaux.

**Résultat.** La commande a renvoyé `Restauration test OK`. Le test a validé la récupération des fichiers. La remise en service sur une autre VM reste à tester.

## À terminer

- Vérifier le retour du montage XFS, des quotas et du site après redémarrage.
- Vérifier le DNS et la passerelle du VLAN Serveurs, puis l’accès aux dépôts pour les mises à jour.
- Faire tester SSH par clé et `sudo` aux membres, puis durcir les accès SSH.
- Configurer HTTPS avant l’utilisation de vrais comptes sur le site.
- Conserver une copie de la sauvegarde hors de la VM et intégrer la base de données au test de restauration.
