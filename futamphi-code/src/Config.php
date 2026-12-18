<?php
declare(strict_types=1);

namespace App;

// Lit une valeur de config/config.php, par exemple Config::get('dsn')
class Config
{
    public static function get(string $cle): mixed
    {
        $config = require __DIR__ . '/../config/config.php';
        return $config[$cle] ?? null;
    }
}
