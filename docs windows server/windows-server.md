# 📓 Journal de bord : Windows Server

> Projet interdisciplinaire BAC2 « Le Fût d'Amphi ». Configuration du contrôleur de domaine de l'infrastructure.
> **Auteur : Moufid Achacha**, du lundi 14 au mardi 15 décembre 2026.

![Windows Server 2025](https://img.shields.io/badge/Windows%20Server-2025-0078D4?logo=windows&logoColor=white)
![Hyper-V](https://img.shields.io/badge/VM-Hyper--V-5E5E5E)
![Domaine](https://img.shields.io/badge/Domaine-Futamphi.lan-2E7D32)

## 📅 Chronologie

| Date | Réalisé |
|---|---|
| **Lun. 14/12** | Installation de Windows Server 2025 sur Hyper-V. AD DS + DNS (domaine `Futamphi.lan`), OU et comptes du personnel, groupes AGDLP, DHCP (4 VLAN) |
| **Mar. 15/12, matin** | Dossier partagé avec NTFS et quotas FSRM, clichés VSS, corbeille AD, jonction d'un poste Windows 11, GPO (raccourci du partage, fond d'écran) |
| **Mar. 15/12, après-midi** | Pré-création des 33 postes et GPO de restriction de connexion, AD CS (`Futamphi-CA`), sauvegarde WSB, serveur d'impression (7 imprimantes), OU des représentants externes, tests des droits |

## 1. Serveur

| | |
|---|---|
| Système | Windows Server 2025 Standard, VM Hyper-V |
| Nom / IP | `SERVEUR` · `192.168.1.1/26` (fixe), passerelle `.62` |
| Disques | `C:` système + données · disque 2 dédié aux sauvegardes |
| Rôles | AD DS, DNS, DHCP, AD CS, Fichiers + FSRM, Impression, Windows Server Backup |

## 2. Active Directory

Le domaine et la forêt sont **`Futamphi.lan`**, au niveau fonctionnel 2025. La **corbeille AD est activée**.

```text
Futamphi.lan
├── Utilisateurs        → Comptoir (14) · Reserve (11) · Coordination (10)
│                          └── Responsables / Referents / Membres / Permanents
├── Externes
│   └── Representants   → 7 représentants de cercles
├── Ordinateurs         → <Dept> → Individuels / Partages (33 postes pré-créés)
└── Groups              → groupes GG_ / GL_ (+ Acces_Postes)
```

- **Comptes** : le login vaut initiale du prénom + nom (`lmasson`). Les représentants sont en `rep.xxx`, avec leur cercle dans `Company`. Un départ = compte **désactivé**, pas supprimé.
- **OU Externes** : les représentants utilisent le même annuaire, mais restent séparés du personnel. Ils n'ont aucun groupe de département, aucun poste et aucun dossier métier. Leur seul droit est l'extranet, via `GG_Representants`.
- **AGDLP** : on met les comptes dans `GG_<Dept>` (global), qui va dans `GL_<Dept>_R` ou `GL_<Dept>_RW` (domaine local), qui reçoit les permissions NTFS. Les droits ne sont jamais donnés directement à un utilisateur.
- **Postes** : un poste individuel n'accepte que son titulaire (`GG_Poste_<PC>` → `GL_Poste_<PC>`). Un poste partagé accepte tout son département.

## 3. DNS et DHCP

**DNS** : les zones directe et inverse sont intégrées à l'AD, avec des mises à jour **sécurisées uniquement**. Le redirecteur est `8.8.8.8`.

| Nom | IP | Usage |
|---|---|---|
| `intranet.futamphi.lan` | 192.168.1.2 | Appli du personnel |
| `extranet.futamphi.lan` | 192.168.1.2 | Appli des représentants |
| `www.futamphi.lan` | 192.168.1.2 | Site public |

**DHCP** : le serveur est autorisé dans l'AD, et les VLAN l'atteignent grâce au relais du switch. Les options 3, 6 et 15 sont définies sur chaque étendue, avec un bail de 8 jours.

| VLAN | Étendue | Plage | Passerelle |
|---|---|---|---|
| 5 · Serveurs / imprimantes | 192.168.1.0/26 | .3 → .61 (imprimantes réservées .10 → .16) | .62 |
| 10 · Employés | 192.168.1.64/26 | .65 → .125 | .126 |
| 20 · Visiteurs | 192.168.1.128/26 | .129 → .189 | .190 |
| 99 · Administration | 192.168.1.192/30 | .193 → .194 | .194 |

## 4. Partage de fichiers

Le dossier `C:\Partage` est partagé en `\\SERVEUR\Partage`. L'application web y dépose ses documents.

| Dossier | Comptoir | Réserve | Coordination |
|---|---|---|---|
| `Comptoir\Bons_Retrait` | ✏️ Modification | 👁️ Lecture | 👁️ Lecture |
| `Reserve\Documents_Retours` | ⛔ | ✏️ Modification | 👁️ Lecture |
| `Coordination\Documents_Gestion` | ⛔ | ⛔ | ✏️ Modification |

- L'**héritage est coupé** sur chaque dossier de département, et les droits s'appliquent aussi en accès direct.
- Un **quota FSRM strict de 2 Go** est posé sur chaque département, avec des alertes à 85, 95 et 100 %.
- Les droits ont été **vérifiés** par une connexion SMB réelle (script `Tester-Droits-Partage.ps1`). `lmasson` (Comptoir) n'accède ni à Réserve ni à Coordination. `abertrand` (Coordination) lit Comptoir et Réserve, et n'écrit que dans Coordination.

## 5. Impression et GPO

Les **7 imprimantes** réseau sont partagées, publiées dans l'AD et réservées à leur département. Elles sont installées automatiquement par `GPO_Imprimantes_<Dept>`.

| GPO | Effet |
|---|---|
| `Dossier partage` | Raccourci vers le partage sur le bureau |
| `Wallpaper_GPO` | Fond d'écran de l'entreprise |
| `GPO_Imprimantes_<Dept>` | Déploiement des imprimantes du département |
| `GPO_Connexion_*` | Restriction de l'ouverture de session par poste |

## 6. Sauvegarde et restauration

| Quoi | Outil | Quand | Où |
|---|---|---|---|
| État du système (AD, DNS, SYSVOL) + `C:\Partage` | Windows Server Backup | Tous les jours à **06:00** | Disque dédié, sans lettre |
| Versions précédentes des fichiers | Clichés VSS | Du lundi au vendredi, à 07:00 et 12:00 | `C:` (10 % max) |
| Objets AD supprimés | Corbeille AD | En continu | Base AD |

La première sauvegarde a réussi le **15/12**.

```powershell
wbadmin get versions                                    # lister les sauvegardes
wbadmin start recovery -version:<id> -itemType:File -items:C:\Partage `
  -recoveryTarget:C:\Restauration_Test -recursive       # restaurer sur une cible de test
Get-ADObject -Filter 'isDeleted -eq $true -and Name -like "*Masson*"' `
  -IncludeDeletedObjects | Restore-ADObject             # récupérer un compte supprimé
```

Côté utilisateur, un fichier se récupère avec clic droit → **Versions précédentes**. Pour restaurer l'AD complet : démarrage en mode DSRM, puis `wbadmin start systemstaterecovery`.

## 7. Sécurité

- SMBv1 désactivé, signature SMB obligatoire, pare-feu actif sur les 3 profils, RDP désactivé sur le DC.
- Seuls les administrateurs peuvent ouvrir une session sur le DC. Les employés y ont seulement un accès réseau.
- Autorité de certification d'entreprise `Futamphi-CA`, qui sert à sécuriser LDAPS.
- Audit des connexions, des comptes, des groupes, de Kerberos et de l'annuaire (journal Sécurité de 128 Mo).

## 8. Scripts

| Script | Rôle |
|---|---|
| [`Creer-OU-PC-et-Restrictions.ps1`](scripts/Creer-OU-PC-et-Restrictions.ps1) | OU des postes, comptes ordinateurs et GPO de connexion |
| [`Creer-Imprimantes.ps1`](scripts/Creer-Imprimantes.ps1) | Imprimantes, réservations DHCP et GPO de déploiement |
| [`Audit-WindowsServer.ps1`](scripts/Audit-WindowsServer.ps1) | Audit complet, en lecture seule |
| [`Tester-Droits-Partage.ps1`](scripts/Tester-Droits-Partage.ps1) | Test réel des droits du partage |
