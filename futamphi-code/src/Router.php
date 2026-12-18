<?php
declare(strict_types=1);

namespace App;

use App\Controller\ConnexionController;
use App\Controller\Extranet;
use App\Controller\Intranet;
use App\View\Vue;
use Exception;

// Analyse la requête et appelle la bonne méthode du bon contrôleur.
// Un seul routeur pour les deux sites : new Router('intranet') ou new Router('extranet')
class Router
{
    private string $site;

    public function __construct(string $site)
    {
        $this->site = $site;
    }

    public function traiterRequete(): void
    {
        try {
            // une session différente pour chaque site : être connecté à l'un ne connecte pas à l'autre
            session_name('FUTAMPHI_' . strtoupper($this->site));
            session_start();
            if (empty($_SESSION['jeton'])) {
                $_SESSION['jeton'] = bin2hex(random_bytes(32));   // jeton anti-CSRF
            }

            $action = $_GET['action'] ?? 'accueil';

            // Chaque formulaire POST doit renvoyer le jeton de la session (protection CSRF)
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['jeton'] ?? '') !== $_SESSION['jeton']) {
                throw new Exception('Formulaire expiré, recharge la page.');
            }

            // Pas connecté : seule la page de connexion est accessible
            if (empty($_SESSION['utilisateur']) && $action !== 'connexion') {
                $action = 'connexion';
            }

            if ($action === 'connexion' || $action === 'deconnexion') {
                $controleur = new ConnexionController($this->site);
                if ($action === 'deconnexion') {
                    $controleur->deconnecter();
                } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $controleur->connecter($_POST['login'] ?? '', $_POST['mot_de_passe'] ?? '');
                } else {
                    $controleur->afficher();
                }
            } elseif ($this->site === 'intranet') {
                $this->routerIntranet($action);
            } else {
                $this->routerExtranet($action);
            }
        } catch (Exception $e) {
            (new Vue($this->site . '/erreur'))->generer([
                'msgErreur'   => $e->getMessage(),
                'utilisateur' => $_SESSION['utilisateur'] ?? null,
                'message'     => null,
            ]);
        }
    }

    private function routerIntranet(string $action): void
    {
        switch ($action) {
            case 'accueil':
                (new Intranet\CommandeController())->accueil();
                break;
            case 'commande':
                (new Intranet\CommandeController())->afficher($this->getEntier($_GET, 'id'));
                break;
            case 'traiter':
                $this->exigerPost();
                (new Intranet\CommandeController())->traiter($_POST);
                break;
            case 'stock':
                (new Intranet\StockController())->afficher();
                break;
            case 'inventaire':
                $this->exigerPost();
                (new Intranet\StockController())->inventaire($_POST);
                break;
            case 'documents':
                (new Intranet\DocumentController())->afficher();
                break;
            case 'deposer':
                $this->exigerPost();
                (new Intranet\DocumentController())->deposer($_POST, $_FILES['fichier'] ?? []);
                break;
            case 'telecharger':
                (new Intranet\DocumentController())->telecharger($this->getEntier($_GET, 'id'));
                break;
            default:
                throw new Exception("Page introuvable : $action");
        }
    }

    private function routerExtranet(string $action): void
    {
        switch ($action) {
            case 'accueil':
                (new Extranet\CommandeController())->accueil();
                break;
            case 'commande':
                (new Extranet\CommandeController())->afficher($this->getEntier($_GET, 'id'));
                break;
            case 'formulaire':
                $id = isset($_GET['id']) ? $this->getEntier($_GET, 'id') : null;
                (new Extranet\CommandeController())->formulaire($id);
                break;
            case 'enregistrer':
                $this->exigerPost();
                (new Extranet\CommandeController())->enregistrer($_POST);
                break;
            case 'annuler':
                $this->exigerPost();
                (new Extranet\CommandeController())->annuler($this->getEntier($_POST, 'id'));
                break;
            case 'telecharger':
                (new Extranet\CommandeController())->telecharger($this->getEntier($_GET, 'id'));
                break;
            default:
                throw new Exception("Page introuvable : $action");
        }
    }

    // Une action qui modifie des données n'est acceptée que depuis un formulaire POST
    private function exigerPost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new Exception('Cette action attend un formulaire envoyé en POST');
        }
    }

    // Lit un paramètre entier dans un tableau ($_GET, $_POST...) ou lève une exception
    private function getEntier(array $source, string $nom): int
    {
        $valeur = filter_var($source[$nom] ?? null, FILTER_VALIDATE_INT);
        if ($valeur === false) {
            throw new Exception("Paramètre '$nom' absent ou non valide");
        }
        return $valeur;
    }
}
