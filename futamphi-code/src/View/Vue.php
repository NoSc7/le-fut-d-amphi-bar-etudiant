<?php
declare(strict_types=1);

namespace App\View;

use DateTime;
use Exception;

// Génère une page HTML à partir d'un fichier de templates/ et du gabarit commun
class Vue
{
    private string $fichier;
    private string $gabarit;
    private string $titre = "Fût d'Amphi";   // modifiable par le fichier de vue

    // $nom = 'intranet/accueil' : utilise templates/intranet/accueil.php et templates/intranet/gabarit.php
    public function __construct(string $nom)
    {
        $this->fichier = __DIR__ . '/../../templates/' . $nom . '.php';
        $this->gabarit = __DIR__ . '/../../templates/' . dirname($nom) . '/gabarit.php';
    }

    // Affiche la page complète (vue + gabarit)
    public function generer(array $donnees = []): void
    {
        $contenu = $this->genererFichier($this->fichier, $donnees);
        echo $this->genererFichier($this->gabarit, $donnees + [
            'titre'   => $this->titre,
            'contenu' => $contenu,
        ]);
    }

    private function genererFichier(string $fichier, array $donnees): string
    {
        if (!file_exists($fichier)) {
            throw new Exception("Fichier de vue introuvable : $fichier");
        }
        extract($donnees);   // ['commandes' => ...] devient la variable $commandes
        ob_start();
        require $fichier;
        return ob_get_clean();
    }

    // ---------- petites aides utilisées dans les templates ----------

    // Échappe une valeur avant de l'afficher dans le HTML (protection XSS)
    private function e(string|int|float|null $valeur): string
    {
        return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
    }

    // Met en forme une date venant de la base : 18/12/2026 18:00
    private function date(string $date): string
    {
        return (new DateTime($date))->format('d/m/Y H:i');
    }

    private function euros(float|string $montant): string
    {
        return number_format((float) $montant, 2, ',', ' ') . ' €';
    }

    // Statut lisible dans une pastille de couleur
    private function statut(string $statut): string
    {
        $libelles = [
            'EN_ATTENTE' => 'En attente', 'CONFIRMEE' => 'Confirmée', 'EN_PREPARATION' => 'En préparation',
            'PRETE' => 'Prête', 'RETIREE' => 'Retirée', 'RETOUR_A_VALIDER' => 'Retour à valider',
            'RETOUR_VALIDE' => 'Retour validé', 'CLOTUREE' => 'Clôturée', 'ANNULEE' => 'Annulée',
            'NON_RETIREE' => 'Non retirée', 'LIBEREE' => 'Libérée',
        ];
        return '<span class="statut statut-' . strtolower($statut) . '">' . $libelles[$statut] . '</span>';
    }

    // Champ caché avec le jeton anti-CSRF, à mettre dans chaque formulaire POST
    private function jeton(): string
    {
        return '<input type="hidden" name="jeton" value="' . $_SESSION['jeton'] . '">';
    }
}
