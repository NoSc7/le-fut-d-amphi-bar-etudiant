<?php
declare(strict_types=1);

namespace App\Controller\Extranet;

use App\Controller\Controller;
use App\Model\BoissonModel;
use App\Model\CommandeModel;
use App\Model\DocumentModel;
use App\Service\Partage;
use DateTime;

// Extranet : le représentant passe, suit, modifie ou annule les commandes de son cercle
class CommandeController extends Controller
{
    // Une commande ne peut plus changer dès que la réserve commence à la préparer
    private const MODIFIABLE = ['EN_ATTENTE', 'CONFIRMEE'];

    // Le bar est ouvert de 16h à 3h du matin, tous les jours sauf le dimanche.
    // Retraits et retours se font sur un créneau de 30 minutes pendant l'ouverture.
    private const OUVERTURE = 16;   // 16h
    private const FERMETURE = 3;    // 3h du matin (le lendemain)

    private CommandeModel $commandes;

    public function __construct()
    {
        $this->site = 'extranet';
        $this->commandes = new CommandeModel();
    }

    public function accueil(): void
    {
        $this->genererVue('accueil', [
            'commandes' => $this->commandes->getCommandesRepresentant($this->utilisateur()['id']),
        ]);
    }

    public function afficher(int $idCommande): void
    {
        $commande = $this->maCommande($idCommande);
        $this->genererVue('commande', [
            'commande'   => $commande,
            'lignes'     => $this->commandes->getLignes($idCommande),
            'documents'  => (new DocumentModel())->getDocumentsCommande($idCommande),
            'modifiable' => in_array($commande['statut'], self::MODIFIABLE),
        ]);
    }

    // Formulaire vide (nouvelle commande) ou rempli (modification)
    public function formulaire(?int $idCommande): void
    {
        $commande = null;
        $quantites = [];
        $retrait = ['date' => '', 'heure' => ''];
        $retour = ['date' => '', 'heure' => ''];
        if ($idCommande !== null) {
            $commande = $this->maCommande($idCommande);
            $this->verifier(in_array($commande['statut'], self::MODIFIABLE), 'Cette commande ne peut plus être modifiée.');
            $quantites = array_column($this->commandes->getLignes($idCommande), 'qte_demandee', 'id_boisson');
            $retrait = $this->decouperCreneau($commande['date_retrait']);
            $retour = $this->decouperCreneau($commande['date_retour']);
        }
        $this->genererVue('formulaire', [
            'commande'  => $commande,
            'quantites' => $quantites,
            'boissons'  => (new BoissonModel())->getBoissons(),
            'creneaux'  => $this->creneaux(),
            'retrait'   => $retrait,
            'retour'    => $retour,
            'aujourdhui' => date('Y-m-d'),
        ]);
    }

    public function enregistrer(array $formulaire): void
    {
        $activite = trim(strip_tags($formulaire['activite'] ?? ''));
        $dateRetrait = $this->lireCreneau($formulaire['jour_retrait'] ?? '', $formulaire['heure_retrait'] ?? '', 'retrait');
        $dateRetour = $this->lireCreneau($formulaire['jour_retour'] ?? '', $formulaire['heure_retour'] ?? '', 'retour');

        $this->verifier($activite !== '' && strlen($activite) <= 150, "Indique le nom de l'activité.");
        $this->verifier($dateRetrait > date('Y-m-d H:i:s'), 'Le retrait doit être dans le futur.');
        $this->verifier($dateRetour > $dateRetrait, 'Le retour doit être après le retrait.');

        // On garde seulement les boissons avec au moins une caisse
        $quantites = [];
        foreach ($formulaire['qte'] ?? [] as $idBoisson => $quantite) {
            $quantite = (int) $quantite;
            $this->verifier($quantite >= 0 && $quantite <= 50, 'Quantité non valide (0 à 50 caisses).');
            if ($quantite > 0) {
                $quantites[(int) $idBoisson] = $quantite;
            }
        }
        $this->verifier($quantites !== [], 'Commande au moins une caisse.');

        $idRepresentant = $this->utilisateur()['id'];
        if (empty($formulaire['id'])) {
            $idCommande = $this->commandes->creer($idRepresentant, $activite, $dateRetrait, $dateRetour, $quantites);
            $message = 'Commande envoyée. Le bar va la confirmer.';
        } else {
            $idCommande = (int) $formulaire['id'];
            $commande = $this->maCommande($idCommande);
            $this->verifier(in_array($commande['statut'], self::MODIFIABLE), 'Cette commande ne peut plus être modifiée.');
            $this->commandes->modifier($idCommande, $activite, $dateRetrait, $dateRetour, $quantites);
            $message = 'Commande modifiée. Le bar doit la confirmer à nouveau.';
        }
        $this->rediriger("index.php?action=commande&id=$idCommande", $message);
    }

    public function annuler(int $idCommande): void
    {
        $commande = $this->maCommande($idCommande);
        $this->verifier(in_array($commande['statut'], self::MODIFIABLE), 'Cette commande ne peut plus être annulée.');
        $this->commandes->changerStatut($idCommande, 'ANNULEE');
        $this->rediriger('index.php', 'Commande annulée.');
    }

    // Le représentant ne télécharge que les bons et fiches de retour de ses commandes
    public function telecharger(int $idDocument): void
    {
        $document = (new DocumentModel())->getDocument($idDocument);
        $this->verifier($document !== null && $document['id_commande'] !== null, 'Document introuvable.');
        $this->verifier(in_array($document['categorie'], ['BON', 'RETOUR']));
        $this->maCommande((int) $document['id_commande']);
        Partage::envoyer($document['fichier']);
    }

    // La commande demandée, seulement si elle appartient au représentant connecté
    private function maCommande(int $idCommande): array
    {
        $commande = $this->commandes->getCommande($idCommande);
        $this->verifier(
            $commande !== null && (int) $commande['id_representant'] === $this->utilisateur()['id'],
            'Commande introuvable.'
        );
        return $commande;
    }

    // Les créneaux proposés : 16:00, 16:30, ... 23:30, 00:00, ... 02:30
    private function creneaux(): array
    {
        $creneaux = [];
        $heure = self::OUVERTURE;
        while ($heure !== self::FERMETURE) {
            $creneaux[] = sprintf('%02d:00', $heure);
            $creneaux[] = sprintf('%02d:30', $heure);
            $heure = ($heure + 1) % 24;   // après 23h on repasse à 0h
        }
        return $creneaux;
    }

    // Transforme le jour d'ouverture + le créneau choisis en date pour la base.
    // Un créneau après minuit (00:00 à 02:30) tombe le lendemain du jour d'ouverture.
    private function lireCreneau(string $jour, string $heure, string $quoi): string
    {
        $date = DateTime::createFromFormat('Y-m-d H:i', "$jour $heure");
        $this->verifier($date !== false && $date->format('Y-m-d H:i') === "$jour $heure", "Choisis un jour et une heure de $quoi.");
        $this->verifier(in_array($heure, $this->creneaux()), "Heure de $quoi non valide.");   // liste blanche
        $this->verifier($date->format('N') !== '7', "Le bar est fermé le dimanche : choisis un autre jour de $quoi.");

        if ((int) substr($heure, 0, 2) < self::OUVERTURE) {
            $date->modify('+1 day');
        }
        return $date->format('Y-m-d H:i:00');
    }

    // L'inverse, pour préremplir le formulaire de modification
    private function decouperCreneau(string $dateBdd): array
    {
        $date = new DateTime($dateBdd);
        $heure = $date->format('H:i');
        if ((int) $date->format('H') < self::OUVERTURE) {
            $date->modify('-1 day');   // 01:00 le samedi = ouverture du vendredi
        }
        return ['date' => $date->format('Y-m-d'), 'heure' => $heure];
    }
}
