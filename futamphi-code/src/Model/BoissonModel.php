<?php
declare(strict_types=1);

namespace App\Model;

class BoissonModel extends Model
{
    // Toutes les boissons avec leur stock.
    // reserve    = caisses promises aux cercles mais pas encore retirées
    // disponible = ce qu'on peut encore promettre
    public function getBoissons(): array
    {
        $sql = "SELECT b.*,
                       COALESCE(SUM(l.qte_confirmee), 0) AS reserve,
                       b.stock - COALESCE(SUM(l.qte_confirmee), 0) AS disponible
                FROM boisson b
                LEFT JOIN ligne_commande l ON l.id_boisson = b.id_boisson
                     AND l.id_commande IN (SELECT id_commande FROM commande
                                           WHERE statut IN ('CONFIRMEE', 'EN_PREPARATION', 'PRETE'))
                GROUP BY b.id_boisson
                ORDER BY b.libelle";
        return $this->executerRequete($sql)->fetchAll();
    }

    // Inventaire : la réserve corrige le nombre de caisses comptées
    public function modifierStock(int $idBoisson, int $stock): void
    {
        $this->executerRequete('UPDATE boisson SET stock = ? WHERE id_boisson = ?', [$stock, $idBoisson]);
    }
}
