<?php
// Test de la connexion à l'Active Directory, en ligne de commande (pas depuis le navigateur) :
//   C:\xampp\php\php.exe outils\test_ad.php lmasson Futamphi2026
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Config;
use App\Service\ActiveDirectory;

if (PHP_SAPI !== 'cli' || $argc !== 3) {
    exit("Usage : php outils/test_ad.php <login> <mot de passe>\n");
}
if (!function_exists('ldap_connect')) {
    exit("L'extension PHP ldap n'est pas activée : dans php.ini, enlever le ; devant extension=ldap\n");
}

echo 'Serveur : ' . Config::get('ldap_serveur') . "\n";
try {
    $fiche = ActiveDirectory::connecter($argv[1], $argv[2]);
} catch (Exception $e) {
    exit($e->getMessage() . "\n");
}
if ($fiche === null) {
    exit("Refusé : mauvais mot de passe, compte désactivé ou introuvable.\n");
}
echo "Connexion OK : {$fiche['prenom']} {$fiche['nom']}\n";
echo "DN          : {$fiche['dn']}\n";
echo 'Groupes     : ' . implode(', ', $fiche['groupes']) . "\n";
echo 'Intranet    : ' . (ActiveDirectory::departement($fiche) ?? 'non') . ' / ' . ActiveDirectory::fonction($fiche) . "\n";
echo 'Extranet    : ' . (ActiveDirectory::estRepresentant($fiche) ? "oui, cercle « {$fiche['cercle']} »" : 'non') . "\n";
