<?php
declare(strict_types=1);

namespace App\Controller\Intranet;

use App\Controller\Controller;
use App\Model\DocumentModel;
use App\Service\Partage;

// Intranet : documents du partage Windows.
//   Bons et fiches de retour : tous les employés
//   Documents de gestion     : coordination seulement (interne)
class DocumentController extends Controller
{
    public function __construct()
    {
        $this->site = 'intranet';
    }

    public function afficher(): void
    {
        $this->genererVue('documents', [
            'documents'    => (new DocumentModel())->getDocuments($this->categoriesPermises()),
            'coordination' => $this->estCoordination(),
        ]);
    }

    // La coordination dépose un document de gestion
    public function deposer(array $formulaire, array $fichier): void
    {
        $this->verifier($this->estCoordination());
        $titre = trim(strip_tags($formulaire['titre'] ?? ''));
        $this->verifier($titre !== '', 'Donne un titre au document.');

        $chemin = Partage::deposer('GESTION', $fichier);
        (new DocumentModel())->ajouter($titre, 'GESTION', $chemin, $this->utilisateur()['id'], null);
        $this->rediriger('index.php?action=documents', 'Document déposé.');
    }

    public function telecharger(int $idDocument): void
    {
        $document = (new DocumentModel())->getDocument($idDocument);
        $this->verifier($document !== null, 'Document introuvable.');
        $this->verifier(in_array($document['categorie'], $this->categoriesPermises()));
        Partage::envoyer($document['fichier']);
    }

    private function estCoordination(): bool
    {
        return $this->utilisateur()['departement'] === 'COORDINATION';
    }

    private function categoriesPermises(): array
    {
        return $this->estCoordination() ? ['BON', 'RETOUR', 'GESTION'] : ['BON', 'RETOUR'];
    }
}
