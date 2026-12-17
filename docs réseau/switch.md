# SW1 · Réseau du Fût d’Amphi

Groupe 12 · Alcatel-Lucent OmniSwitch 6450-P48L · AOS 6

## Documents réseau

- [Plan d’adressage IP](Plan-adressage-IP.ods)
- [Topologie V5](Schéma-topologique.V5.png) et [version précédente V4](archives/Schéma-topologique.V4.png)
- [Configuration de SW1](SW1_OS6450_script.txt)
- [Complément demandé par le client](config_switch_demandeclient.txt) pour NTP et DHCP snooping. Ce fichier désigne le port 1/1 comme port de confiance pour DHCP. Vérifier que le serveur Windows y est raccordé.

## Câblage prévu par le script du 15 décembre

Le [script SW1](SW1_OS6450_script.txt) place les deux serveurs dans le VLAN 5. **Avant de l’appliquer, vérifier le port de Windows Server.** Lors des essais du 14 décembre, il était sur 1/3. Le script désactive ce port et prévoit Windows sur 1/1.

| VLAN | Réseau | Ports et équipements | Adresse de SW1 |
| --- | --- | --- | --- |
| 5 · Serveurs | 192.168.1.0/26 | 1/1 Windows Server (.1), 1/2 Linux (.2) | 192.168.1.62 |
| 10 · Employés | 192.168.1.64/26 | 1/10 PC1 (.65) | 192.168.1.126 |
| 20 · Invités | 192.168.1.128/26 | 1/20 PC2 (.129) | 192.168.1.190 |
| 99 · Management | 192.168.1.192/30 | 1/5 PC3 (.193) | 192.168.1.194 |
| 999 · Inutilisés | Aucun | 1/3–4, 1/6–9, 1/11–19 et 1/21–48 désactivés | Aucune |

Les ports d’accès transportent les trames sans étiquette VLAN. Dans Hyper-V, relier chaque commutateur virtuel externe à la carte Ethernet qui dessert le bon port physique. Laisser l’identification VLAN désactivée sur la carte de la VM pour ce montage.

## Services et règles prévus

- **DHCP** — SW1 relaie les demandes vers Windows Server (`192.168.1.1`). Les plages prévues vont de .65 à .125 pour les employés et de .129 à .189 pour les invités. Si PC1 et PC2 gardent une adresse fixe, réserver ou exclure ces adresses des plages.
- **Administration** — PC3 accède à SW1 en SSH sur `192.168.1.194`. Le script désactive Telnet, FTP, HTTP, HTTPS et SNMP sur le switch. Définir le mot de passe administrateur en console et conserver le secret hors du dépôt.
- **Ports** — Le script prévoit au maximum deux adresses MAC par port serveur, quatre sur PC3 et cinq sur PC1 et PC2. Il prévoit la fermeture du port en cas de dépassement.
- **Filtrage** — Les règles prévoient de bloquer les connexions vers le réseau de gestion, avec des exceptions pour le trafic interne de gestion et certaines réponses TCP et ICMP. Les invités peuvent joindre Linux en HTTP et Windows Server. La règle vers Windows ne précise aucun port. Vérifier avec le groupe si cet accès doit être limité.

## Journal des essais

### 15 décembre 2026 · Synchronisation de l’heure

Le [journal Linux](../docs%20serveur%20linux/journal-serveur-linux.md) indique que SW1 utilise Windows Server (`192.168.1.1`) comme source NTP préférée et Linux (`192.168.1.2`, Chrony) en secours. Le script publié ne contient pas ces réglages. Après une restauration, contrôler la source sélectionnée et vérifier séparément le basculement.

### 14 décembre 2026 · Premier montage

Les ports 1/2 et 1/3 étaient dans le VLAN 20 Serveurs. Le port 1/1 était affecté aux employés (VLAN 10), le 1/4 aux clients (VLAN 30) et le VLAN 40 était réservé au management.

Au premier essai, Linux signalait `Destination Host Unreachable` et la résolution ARP échouait. Lors du test réussi, les deux ports étaient en état `forwarding` et le switch avait appris les adresses MAC des deux côtés. Linux a reçu trois réponses sur trois de Windows Server. Le ping inverse a également réussi. Ces essais valident les échanges dans le même VLAN. Le routage entre VLAN reste à tester.

La sauvegarde dans `/flash/working/boot.cfg` puis la copie vers `certified` ont été effectuées pour ce montage. Le contrôle final indiquait `SYNCHRONIZED`.

## Contrôles sur place

Depuis la console de SW1, relever les ports actifs et les adresses apprises avant de modifier le câblage. Comparer les VLAN 5 et 20 pour identifier le montage en service.

```text
show vlan
show interfaces port
show vlan 5 port
show vlan 20 port
show mac-address-table 5
show mac-address-table 20
show ip interface
show running-directory
```

Les résultats ci-dessous sont attendus pour le plan du 15 décembre. Ils restent à relever sur le matériel.

| Poste | Test | Résultat attendu |
| --- | --- | --- |
| Linux | `ping -c 3 192.168.1.1` | Windows répond sur le VLAN 5 |
| PC1 et PC2 | `ipconfig /all` en DHCP | Adresse et passerelle du VLAN correspondant |
| PC1 | Ping vers .126, .1 puis .194 | Passerelle et Windows joignables, gestion inaccessible |
| PC2 | `curl.exe http://192.168.1.2/` puis ping vers .65 | Page du bar accessible, poste employé inaccessible |
| PC3 | `ssh admin@192.168.1.194` | Connexion SSH au switch |

Pour interpréter un échec de ping, vérifier aussi le pare-feu du poste cible. Conserver les sorties et la date du test avant de remplacer la configuration certifiée.
