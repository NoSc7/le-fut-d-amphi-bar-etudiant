<?php
declare(strict_types=1);

namespace App\Service;

use App\Config;
use Exception;

// Connexion à l'Active Directory du Windows Server (protocole LDAP).
// L'AD vérifie le mot de passe, puis on lit la fiche du compte : nom, groupes, OU, cercle.
class ActiveDirectory
{
    // Groupes globaux (OU=Groups) qui donnent accès à l'intranet, et le département qu'ils donnent
    private const GROUPES_DEPARTEMENT = [
        'GG_Comptoir'     => 'COMPTOIR',
        'GG_Reserve'      => 'RESERVE',
        'GG_Coordination' => 'COORDINATION',
    ];

    // Groupe qui donne accès à l'extranet
    private const GROUPE_REPRESENTANTS = 'GG_Representants';

    // La fonction d'un employé se lit dans son OU : OU=Responsables,OU=Comptoir,OU=Utilisateurs,...
    private const FONCTIONS = [
        'Responsables' => 'Responsable',
        'Referents'    => 'Référent de permanence',
        'Membres'      => 'Membre du service',
        'Permanents'   => 'Permanent',
    ];

    // Vérifie le login et le mot de passe dans l'AD.
    // Renvoie la fiche du compte, ou null si le mot de passe est faux (ou le compte désactivé).
    public static function connecter(string $login, string $motDePasse): ?array
    {
        // Un mot de passe vide ferait une connexion « anonyme » que LDAP accepte : on la refuse
        if ($motDePasse === '') {
            return null;
        }

        if (!Config::get('ldap_verifier_certificat')) {
            // Test en classe : on accepte le certificat du DC sans vérifier l'autorité qui l'a signé
            ldap_set_option(null, LDAP_OPT_X_TLS_REQUIRE_CERT, LDAP_OPT_X_TLS_NEVER);
        }
        $ldap = ldap_connect(Config::get('ldap_serveur'));   // ex. ldaps://192.168.1.1:636
        ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ldap, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($ldap, LDAP_OPT_NETWORK_TIMEOUT, 5);   // ne pas attendre une minute si le serveur est éteint

        // « bind » = s'authentifier. L'AD accepte login@futamphi.lan + le mot de passe du compte.
        if (!@ldap_bind($ldap, $login . '@' . Config::get('ldap_domaine'), $motDePasse)) {
            $code = ldap_errno($ldap);
            ldap_unbind($ldap);
            if ($code === 49) {   // 49 = identifiants refusés (mauvais mot de passe, compte désactivé...)
                return null;
            }
            throw new Exception("Impossible de joindre l'Active Directory : " . ldap_err2str($code));
        }

        // Lecture de la fiche du compte. ldap_escape() empêche l'injection LDAP dans le filtre.
        $filtre = '(sAMAccountName=' . ldap_escape($login, '', LDAP_ESCAPE_FILTER) . ')';
        $attributs = ['givenName', 'sn', 'company', 'memberOf'];
        $recherche = ldap_search($ldap, Config::get('ldap_base'), $filtre, $attributs);
        $resultats = ldap_get_entries($ldap, $recherche);   // les noms d'attributs arrivent en minuscules
        ldap_unbind($ldap);

        if ($resultats['count'] !== 1) {
            return null;
        }
        $fiche = $resultats[0];

        // memberOf contient les DN des groupes : CN=GG_Comptoir,OU=Groups,DC=Futamphi,DC=lan
        $groupes = [];
        for ($i = 0; $i < ($fiche['memberof']['count'] ?? 0); $i++) {
            $groupes[] = self::premierNom($fiche['memberof'][$i]);
        }

        return [
            'prenom'  => $fiche['givenname'][0] ?? '',
            'nom'     => $fiche['sn'][0] ?? '',
            'cercle'  => $fiche['company'][0] ?? '',   // représentants : le cercle est dans « Société »
            'groupes' => $groupes,
            'dn'      => $fiche['dn'],
        ];
    }

    // Département d'un employé d'après ses groupes, ou null s'il n'est dans aucun groupe du bar
    public static function departement(array $fiche): ?string
    {
        foreach (self::GROUPES_DEPARTEMENT as $groupe => $departement) {
            if (in_array($groupe, $fiche['groupes'])) {
                return $departement;
            }
        }
        return null;
    }

    // Fonction d'un employé d'après la première OU de son DN
    public static function fonction(array $fiche): string
    {
        $ou = self::premierNom(substr($fiche['dn'], strpos($fiche['dn'], ',') + 1));   // OU=Responsables,... -> Responsables
        return self::FONCTIONS[$ou] ?? 'Membre du service';
    }

    public static function estRepresentant(array $fiche): bool
    {
        return in_array(self::GROUPE_REPRESENTANTS, $fiche['groupes']);
    }

    // 'CN=GG_Comptoir,OU=Groups,DC=...' -> 'GG_Comptoir'
    private static function premierNom(string $dn): string
    {
        $premier = explode(',', $dn)[0];             // 'CN=GG_Comptoir'
        return substr($premier, strpos($premier, '=') + 1);
    }
}
