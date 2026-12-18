<?php
declare(strict_types=1);

namespace App\Controller\Intranet;

use App\Controller\Controller;
use App\Model\BoissonModel;

// Intranet : stock de caisses. Tout le monde le voit, la réserve fait l'inventaire.
class StockController extends Controller
{
    public function __construct()
    {
        $this->site = 'intranet';
    }

    public function afficher(): void
    {
        $this->genererVue('stock', [
            'boissons'   => (new BoissonModel())->getBoissons(),
            'inventaire' => $this->utilisateur()['departement'] === 'RESERVE',
        ]);
    }

    // La réserve corrige le nombre de caisses complètes comptées
    public function inventaire(array $formulaire): void
    {
        $this->verifier($this->utilisateur()['departement'] === 'RESERVE');
        $boissons = new BoissonModel();
        foreach ($formulaire['stock'] ?? [] as $idBoisson => $stock) {
            $stock = (int) $stock;
            $this->verifier($stock >= 0, 'Le stock ne peut pas être négatif.');
            $boissons->modifierStock((int) $idBoisson, $stock);
        }
        $this->rediriger('index.php?action=stock', 'Inventaire enregistré.');
    }
}
