<?php
// Configuration de l'application. Copier ce fichier en config.php.
// config.php contient des mots de passe : il n'est jamais mis sur Git.
return [
    // Connexion à la base de données
    'dsn'      => 'mysql:host=localhost;dbname=futamphi;charset=utf8mb4',
    'user'     => 'futamphi_app',
    'password' => 'VOTRE_MOT_DE_PASSE_MYSQL',

    // Vérification des mots de passe :
    //   'ldap' : Active Directory du Windows Server (comptes de l'AD)
    //   'bdd'  : empreinte stockée dans la base (secours, si l'AD n'est pas joignable)
    'authentification' => 'ldap',

    // Active Directory. LDAPS (port 636) : Windows Server 2025 refuse les connexions
    // simples non chiffrées sur le port 389.
    'ldap_serveur'  => 'ldaps://192.168.1.1:636',
    'ldap_domaine'  => 'futamphi.lan',          // on se connecte avec login@futamphi.lan
    'ldap_base'     => 'DC=Futamphi,DC=lan',    // où chercher les comptes
    // true = vérifier que le certificat du DC est signé par Futamphi-CA (à faire sur le serveur Linux)
    'ldap_verifier_certificat' => false,

    // Dossier partagé du Windows Server où sont rangés les documents
    //   XAMPP : 'C:/futamphi_partage'     Linux : '/mnt/partage_win'
    'dossier_documents' => 'C:/futamphi_partage',
];
