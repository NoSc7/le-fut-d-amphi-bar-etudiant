<?php
declare(strict_types=1);

namespace App\Controller;

use App\Config;
use App\Model\EmployeModel;
use App\Model\RepresentantModel;
use App\Service\ActiveDirectory;

// Connexion et déconnexion : employés sur l'intranet, représentants sur l'extranet
class ConnexionController extends Controller
{
    // Message affiché si la connexion est refusée
    private string $refus = 'Identifiant ou mot de passe incorrect.';

    public function __construct(string $site)
    {
        $this->site = $site;
    }

    public function afficher(string $erreur = '', string $login = ''): void
    {
        if (!empty($_SESSION['utilisateur'])) {
            $this->rediriger('index.php');   // déjà connecté
        }
        $this->genererVue('connexion', ['erreur' => $erreur, 'login' => $login]);
    }

    public function connecter(string $login, string $motDePasse): void
    {
        $login = strtolower(trim($login));

        // Deux façons de vérifier le mot de passe, choisies dans config.php
        if (Config::get('authentification') === 'ldap') {
            $compte = $this->compteActiveDirectory($login, $motDePasse);
        } else {
            $compte = $this->compteBaseDeDonnees($login, $motDePasse);
        }

        if ($compte === null) {
            sleep(1);   // ralentit les attaques par force brute
            $this->afficher($this->refus, $login);
            return;
        }

        session_regenerate_id(true);   // nouvel identifiant de session à la connexion
        $_SESSION['utilisateur'] = [
            'id'          => (int) ($compte['id_employe'] ?? $compte['id_representant']),
            'login'       => $compte['login'],
            'prenom'      => $compte['prenom'],
            'nom'         => $compte['nom'],
            'departement' => $compte['departement'] ?? null,   // employé seulement
            'responsable' => ($compte['fonction'] ?? '') === 'Responsable',
            'cercle'      => $compte['cercle'] ?? null,        // représentant seulement
        ];
        $this->rediriger('index.php');
    }

    public function deconnecter(): void
    {
        session_unset();
        session_destroy();
        $this->rediriger('index.php');
    }

    // Mode 'ldap' : l'Active Directory vérifie le mot de passe et dit qui est la personne.
    // Intranet : il faut être dans GG_Comptoir, GG_Reserve ou GG_Coordination.
    // Extranet : il faut être dans GG_Representants.
    // On met ensuite à jour la copie du compte dans la base, puis on la relit (pour avoir son id).
    private function compteActiveDirectory(string $login, string $motDePasse): ?array
    {
        $fiche = ActiveDirectory::connecter($login, $motDePasse);
        if ($fiche === null) {
            return null;
        }

        if ($this->site === 'intranet') {
            $departement = ActiveDirectory::departement($fiche);
            if ($departement === null) {
                $this->refus = "Ce compte n'a pas accès à l'intranet (il n'est dans aucun groupe du bar).";
                return null;
            }
            $employes = new EmployeModel();
            $employes->synchroniser($login, $fiche['nom'], $fiche['prenom'], $departement, ActiveDirectory::fonction($fiche));
            return $employes->trouverParLogin($login);
        }

        if (!ActiveDirectory::estRepresentant($fiche) || $fiche['cercle'] === '') {
            $this->refus = "Ce compte n'a pas accès à l'espace des cercles.";
            return null;
        }
        $representants = new RepresentantModel();
        $representants->synchroniser($login, $fiche['nom'], $fiche['prenom'], $fiche['cercle']);
        return $representants->trouverParLogin($login);
    }

    // Mode 'bdd' (tests sans AD) : on compare avec l'empreinte password_hash() stockée dans la base
    private function compteBaseDeDonnees(string $login, string $motDePasse): ?array
    {
        if ($this->site === 'intranet') {
            $compte = (new EmployeModel())->trouverParLogin($login);
        } else {
            $compte = (new RepresentantModel())->trouverParLogin($login);
        }
        if ($compte === null || !password_verify($motDePasse, $compte['mot_de_passe'])) {
            return null;
        }
        return $compte;
    }
}
