<?php
// Contrôleur frontal de l'EXTRANET (représentants des cercles) : seul fichier PHP accessible depuis le web
declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';
date_default_timezone_set('Europe/Brussels');   // heures de Belgique pour les créneaux

use App\Router;

$router = new Router('extranet');
$router->traiterRequete();
