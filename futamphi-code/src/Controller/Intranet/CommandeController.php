<?php
declare(strict_types=1);

namespace App\Controller\Intranet;

use App\Controller\Controller;
use App\Model\BoissonModel;
use App\Model\CommandeModel;
use App\Model\DocumentModel;
use App\Service\Partage;
use App\Service\Pdf;

// Intranet : les commandes, que chaque département fait avancer
class CommandeController extends Controller
{
    // Qui peut faire quoi : action => [département, statut que la commande doit avoir]
    private const ACTIONS = [
        'confirmer'   => ['COORDINATION', 'EN_ATTENTE'],
        'preparer'    => ['RESERVE', 'CONFIRMEE'],
        'prete'       => ['RESERVE', 'EN_PREPARATION'],
        'bon'         => ['COMPTOIR', 'PRETE'],
        'retrait'     => ['COMPTOIR', 'PRETE'],
        'non_retrait' => ['COMPTOIR', 'PRETE'],
        'retour'      => ['RESERVE', 'RETIREE'],
        'valider'     => ['RESERVE', 'RETOUR_A_VALIDER'],   // responsable de la réserve seulement
        'liberer'     => ['COORDINATION', 'NON_RETIREE'],
        'cloturer'    => ['COORDINATION', 'RETOUR_VALIDE'],
    ];

    private CommandeModel $commandes;

    public function __construct()
    {
        $this->site = 'intranet';
        $this->commandes = new CommandeModel();
    }

    // Accueil : les commandes qui attendent mon département, puis toutes les commandes
    public function accueil(): void
    {
        $statuts = [];
        foreach (self::ACTIONS as $action => [$departement, $statut]) {
            if ($this->peutFaire($action)) {
                $statuts[] = $statut;
            }
        }
        $this->genererVue('accueil', [
            'aFaire' => $statuts === [] ? [] : $this->commandes->getCommandes(array_unique($statuts)),
            'toutes' => $this->commandes->getCommandes(),
        ]);
    }

    public function afficher(int $idCommande): void
    {
        $commande = $this->commandes->getCommande($idCommande);
        $this->verifier($commande !== null, 'Commande introuvable.');

        $this->genererVue('commande', [
            'commande'   => $commande,
            'lignes'     => $this->commandes->getLignes($idCommande),
            'documents'  => (new DocumentModel())->getDocumentsCommande($idCommande),
            'actions'    => $this->actionsPossibles($commande),
            'disponible' => array_column((new BoissonModel())->getBoissons(), 'disponible', 'id_boisson'),
        ]);
    }

    // Reçoit le formulaire de la page commande et fait l'action demandée
    public function traiter(array $formulaire): void
    {
        $idCommande = (int) ($formulaire['id'] ?? 0);
        $action = $formulaire['action'] ?? '';
        $commande = $this->commandes->getCommande($idCommande);
        $this->verifier($commande !== null, 'Commande introuvable.');
        // contrôle des droits côté serveur : le bouton caché dans la page ne suffit pas
        $this->verifier(in_array($action, $this->actionsPossibles($commande)));

        $lignes = $this->commandes->getLignes($idCommande);
        $page = "index.php?action=commande&id=$idCommande";

        switch ($action) {
            case 'confirmer':
                $quantites = $this->lireQuantites($formulaire['qte'] ?? [], $lignes, 'qte_demandee');
                $disponible = array_column((new BoissonModel())->getBoissons(), 'disponible', 'id_boisson');
                foreach ($lignes as $ligne) {
                    $this->verifier(
                        $quantites[$ligne['id_boisson']] <= $disponible[$ligne['id_boisson']],
                        'Pas assez de caisses disponibles pour ' . $ligne['libelle'] . '.'
                    );
                }
                $this->commandes->confirmer($idCommande, $quantites);
                $this->rediriger($page, 'Commande confirmée.');
                break;

            case 'preparer':
                $this->commandes->changerStatut($idCommande, 'EN_PREPARATION');
                $this->rediriger($page, 'Préparation commencée. Le cercle ne peut plus modifier la commande.');
                break;

            case 'prete':
                $this->commandes->changerStatut($idCommande, 'PRETE');
                $this->rediriger($page, 'Commande prête pour le retrait.');
                break;

            case 'bon':
                $idDocument = $this->creerDocument('BON', $idCommande);
                $this->rediriger("index.php?action=telecharger&id=$idDocument");
                break;

            case 'retrait':
                $quantites = $this->lireQuantites($formulaire['qte'] ?? [], $lignes, 'qte_confirmee');
                $this->commandes->enregistrerRetrait($idCommande, $quantites);
                $this->rediriger($page, 'Retrait enregistré.');
                break;

            case 'non_retrait':
                $this->commandes->changerStatut($idCommande, 'NON_RETIREE');
                $this->rediriger($page, 'Commande marquée comme non retirée.');
                break;

            case 'retour':
                $completes = $this->lireQuantites($formulaire['completes'] ?? [], $lignes, 'qte_retiree');
                $ouvertes = $this->lireQuantites($formulaire['ouvertes'] ?? [], $lignes, 'qte_retiree');
                foreach ($lignes as $ligne) {
                    $id = $ligne['id_boisson'];
                    $this->verifier(
                        $completes[$id] + $ouvertes[$id] <= $ligne['qte_retiree'],
                        'Plus de caisses rendues que retirées pour ' . $ligne['libelle'] . '.'
                    );
                }
                $this->commandes->enregistrerRetour($idCommande, $completes, $ouvertes);
                $this->rediriger($page, 'Retour enregistré. Le responsable de la réserve doit le valider.');
                break;

            case 'valider':
                $this->commandes->validerRetour($idCommande);
                $this->creerDocument('RETOUR', $idCommande);
                $this->rediriger($page, 'Retour validé. Les caisses complètes sont revenues en stock.');
                break;

            case 'liberer':
                $this->commandes->changerStatut($idCommande, 'LIBEREE');
                $this->rediriger($page, 'Les caisses réservées sont de nouveau disponibles.');
                break;

            case 'cloturer':
                $this->commandes->changerStatut($idCommande, 'CLOTUREE');
                $this->rediriger($page, 'Commande clôturée. Montant à rembourser au cercle : '
                    . number_format((float) $commande['rembourse'], 2, ',', ' ') . ' €');
                break;
        }
    }

    // Les actions que l'utilisateur connecté peut faire sur cette commande maintenant
    private function actionsPossibles(array $commande): array
    {
        $possibles = [];
        foreach (self::ACTIONS as $action => [$departement, $statut]) {
            if ($commande['statut'] === $statut && $this->peutFaire($action)) {
                $possibles[] = $action;
            }
        }
        return $possibles;
    }

    // Le département de l'utilisateur lui permet-il cette action ?
    private function peutFaire(string $action): bool
    {
        $utilisateur = $this->utilisateur();
        if ($action === 'valider' && !$utilisateur['responsable']) {
            return false;
        }
        return self::ACTIONS[$action][0] === $utilisateur['departement'];
    }

    // Lit les quantités tapées : un nombre entier entre 0 et le maximum de la ligne
    private function lireQuantites(array $saisie, array $lignes, string $colonneMax): array
    {
        $quantites = [];
        foreach ($lignes as $ligne) {
            $id = $ligne['id_boisson'];
            $quantite = (int) ($saisie[$id] ?? 0);
            $this->verifier(
                $quantite >= 0 && $quantite <= (int) $ligne[$colonneMax],
                'Quantité non valide pour ' . $ligne['libelle'] . '.'
            );
            $quantites[$id] = $quantite;
        }
        return $quantites;
    }

    // Crée le bon de retrait ou la fiche de retour en PDF sur le partage et l'enregistre en base
    private function creerDocument(string $categorie, int $idCommande): int
    {
        $commande = $this->commandes->getCommande($idCommande);
        $lignes = $this->commandes->getLignes($idCommande);
        if ($categorie === 'BON') {
            $titre = "Bon de retrait commande n°$idCommande";
            $contenu = Pdf::bon($commande, $lignes);
            $nomFichier = "bon_commande_$idCommande.pdf";
        } else {
            $titre = "Fiche de retour commande n°$idCommande";
            $contenu = Pdf::ficheRetour($commande, $lignes);
            $nomFichier = "retour_commande_$idCommande.pdf";
        }
        $fichier = Partage::ecrire($categorie, $nomFichier, $contenu);
        return (new DocumentModel())->ajouter($titre, $categorie, $fichier, $this->utilisateur()['id'], $idCommande);
    }
}
