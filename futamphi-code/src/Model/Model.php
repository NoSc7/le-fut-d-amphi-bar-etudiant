<?php
declare(strict_types=1);

namespace App\Model;

use App\Config;
use PDO;
use PDOStatement;

// Classe mère de tous les modèles : gère la connexion et l'exécution des requêtes
abstract class Model
{
    private static ?PDO $bdd = null;   // connexion partagée par tous les modèles

    // Toutes les requêtes passent par prepare() : protection contre les injections SQL
    protected function executerRequete(string $sql, array $params = []): PDOStatement
    {
        $requete = self::getBdd()->prepare($sql);
        $requete->execute($params);
        return $requete;
    }

    // Identifiant créé par le dernier INSERT
    protected function dernierId(): int
    {
        return (int) self::getBdd()->lastInsertId();
    }

    private static function getBdd(): PDO
    {
        if (self::$bdd === null) {
            self::$bdd = new PDO(Config::get('dsn'), Config::get('user'), Config::get('password'), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        }
        return self::$bdd;
    }
}
