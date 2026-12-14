# Journal de bord du serveur Linux

## 14 décembre 2026

### Installation et réseau

- Création de la VM `FutAmphi-Linux` sous Hyper-V avec 2 vCPU, 4 Go de RAM et un disque système de 40 Gio.
- Installation minimale d’AlmaLinux 9.9 sur un disque neuf. Nom d’hôte configuré en `futamphi-linux`, fuseau `Europe/Brussels` et synchronisation NTP vérifiée.
- Premier test via le `Default Switch`, puis raccordement au réseau du bar via le commutateur virtuel externe `FutAmphi-Ethernet`. Configuration d’une adresse IPv4 statique selon le plan du groupe.
- Accès à la page de test confirmé depuis le poste Windows hôte et depuis la VM d’un autre membre du groupe sur le réseau du bar. L’accès aux dépôts AlmaLinux reste à rétablir sur ce réseau.

### Serveur web

- Installation d’Apache et de PHP-FPM. Les deux services sont actifs et configurés pour démarrer automatiquement.
- Configuration du site dans `/etc/httpd/conf.d/futamphi.conf`, avec `/var/www/futamphi/public` comme racine publique et l’indexation des répertoires désactivée.
- Contrôle Apache avec `sudo httpd -t` et résultat `Syntax OK`. Une requête vers le script de test a renvoyé `PHP OK`. Le script temporaire a ensuite été supprimé.
- Apache reste le serveur en service. L’installation de Nginx a été tentée et s’est arrêtée sur un échec de résolution DNS.

### Accès et sécurité

- SELinux vérifié en mode `Enforcing`. Firewalld est actif au démarrage. HTTP et SSH sont autorisés pour les tests. La règle Cockpit a été retirée.
- Création de trois comptes Linux nominatifs pour les autres membres. Appartenance au groupe `wheel` vérifiée pour les trois comptes.
- Connexion SSH par clé testée pour le compte d’administration initial. L’installation d’une clé supplémentaire a été vérifiée par son empreinte sur le serveur. Les tests de connexion et de `sudo` des autres comptes restent à terminer avant de désactiver l’authentification SSH par mot de passe.

### Quotas disque

- Ajout d’un disque virtuel de 4 Gio, formaté en XFS et monté sous `/srv/quotas` avec `uquota`. Le calcul et l’application des quotas utilisateur sont actifs.
- Création d’un dossier privé par compte. Le rapport XFS confirme, pour les quatre comptes du groupe, une limite souple de 400 Mio et une limite dure de 500 Mio. La période de grâce affichée est de 7 jours.
- Un essai d’allocation de 501 Mio avec un compte non privilégié a renvoyé `Disk quota exceeded`.
- Montage enregistré par UUID dans `/etc/fstab`. `findmnt --verify` ne signale aucune erreur ni aucun avertissement. La persistance après redémarrage reste à vérifier.

### Sauvegarde et restauration

- Création d’une archive locale contenant les fichiers du site, les configurations Apache de `conf.d` et les zones firewalld.
- Extraction de l’archive dans un dossier temporaire et comparaison des fichiers restaurés aux originaux. Résultat obtenu `Restauration test OK`. Le site en service n’a pas été modifié.
- Prochaines étapes prévues autour de la sauvegarde et du déploiement : conserver une copie hors de la VM, intégrer la base de données au test de restauration et configurer HTTPS avant l’utilisation de vrais comptes sur le site.
