<?php
declare(strict_types=1);

namespace App\Controller;

use App\View\Vue;
use Exception;

// Classe mère des contrôleurs : ce qu'ils ont tous en commun
abstract class Controller
{
    // 'intranet' ou 'extranet' : dossier des templates
    protected string $site;

    // L'utilisateur connecté, enregistré en session à la connexion
    protected function utilisateur(): array
    {
        return $_SESSION['utilisateur'];
    }

    // Affiche une vue ; le gabarit reçoit aussi l'utilisateur et le message à afficher
    protected function genererVue(string $nom, array $donnees = []): void
    {
        $message = $_SESSION['message'] ?? null;   // message laissé par l'action précédente
        unset($_SESSION['message']);
        (new Vue($this->site . '/' . $nom))->generer($donnees + [
            'utilisateur' => $_SESSION['utilisateur'] ?? null,
            'message'     => $message,
        ]);
    }

    // Redirection après un formulaire (Post/Redirect/Get) avec un message pour la page suivante
    protected function rediriger(string $adresse, string $message = ''): void
    {
        if ($message !== '') {
            $_SESSION['message'] = $message;
        }
        header("Location: $adresse");
        exit;
    }

    // Arrête tout si la condition n'est pas remplie (contrôle des droits côté serveur)
    protected function verifier(bool $condition, string $erreur = "Tu n'as pas le droit de faire ça."): void
    {
        if (!$condition) {
            throw new Exception($erreur);
        }
    }
}
