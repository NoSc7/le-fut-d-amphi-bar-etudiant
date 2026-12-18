<?php
declare(strict_types=1);

namespace App\Model;

class CommandeModel extends Model
{
    // Requête de base : la commande, son représentant et ses montants calculés
    //   caution      = caisses retirées x prix (payée au retrait)
    //   rembourse    = caisses rendues complètes x prix (seules les complètes sont remboursées)
    //   en_retard    = caisses retirées pas encore rapportées après la date de retour
    private const SELECT_COMMANDE = "
        SELECT c.*, r.cercle, r.prenom AS rep_prenom, r.nom AS rep_nom,
               COALESCE(SUM(l.qte_retiree * l.prix_caisse), 0) AS caution,
               COALESCE(SUM(l.qte_rendue_complete * l.prix_caisse), 0) AS rembourse,
               (c.statut = 'RETIREE' AND c.date_retour < NOW()) AS en_retard
        FROM commande c
        JOIN representant r ON r.id_representant = c.id_representant
        LEFT JOIN ligne_commande l ON l.id_commande = c.id_commande";

    // Toutes les commandes, ou seulement celles qui ont un des statuts demandés
    public function getCommandes(array $statuts = []): array
    {
        $sql = self::SELECT_COMMANDE;
        if ($statuts !== []) {
            $sql .= ' WHERE c.statut IN (' . implode(',', array_fill(0, count($statuts), '?')) . ')';
        }
        $sql .= ' GROUP BY c.id_commande ORDER BY c.date_retrait';
        return $this->executerRequete($sql, $statuts)->fetchAll();
    }

    // Les commandes d'un représentant (extranet)
    public function getCommandesRepresentant(int $idRepresentant): array
    {
        $sql = self::SELECT_COMMANDE . ' WHERE c.id_representant = ? GROUP BY c.id_commande ORDER BY c.id_commande DESC';
        return $this->executerRequete($sql, [$idRepresentant])->fetchAll();
    }

    // Une commande, ou null si elle n'existe pas
    public function getCommande(int $idCommande): ?array
    {
        $sql = self::SELECT_COMMANDE . ' WHERE c.id_commande = ? GROUP BY c.id_commande';
        $commande = $this->executerRequete($sql, [$idCommande])->fetch();
        return $commande === false ? null : $commande;
    }

    // Les lignes (boissons) d'une commande
    public function getLignes(int $idCommande): array
    {
        $sql = 'SELECT l.*, b.libelle FROM ligne_commande l
                JOIN boisson b ON b.id_boisson = l.id_boisson
                WHERE l.id_commande = ? ORDER BY b.libelle';
        return $this->executerRequete($sql, [$idCommande])->fetchAll();
    }

    public function changerStatut(int $idCommande, string $statut): void
    {
        $this->executerRequete('UPDATE commande SET statut = ? WHERE id_commande = ?', [$statut, $idCommande]);
    }

    // ---------- extranet : le représentant crée ou modifie sa commande ----------

    // $quantites = [id_boisson => nombre de caisses]
    public function creer(int $idRepresentant, string $activite, string $dateRetrait, string $dateRetour, array $quantites): int
    {
        $sql = 'INSERT INTO commande (activite, date_retrait, date_retour, id_representant) VALUES (?, ?, ?, ?)';
        $this->executerRequete($sql, [$activite, $dateRetrait, $dateRetour, $idRepresentant]);
        $idCommande = $this->dernierId();
        $this->ajouterLignes($idCommande, $quantites);
        return $idCommande;
    }

    // Une commande modifiée repasse en attente : le bar doit la confirmer à nouveau
    public function modifier(int $idCommande, string $activite, string $dateRetrait, string $dateRetour, array $quantites): void
    {
        $sql = "UPDATE commande SET activite = ?, date_retrait = ?, date_retour = ?, statut = 'EN_ATTENTE'
                WHERE id_commande = ?";
        $this->executerRequete($sql, [$activite, $dateRetrait, $dateRetour, $idCommande]);
        $this->executerRequete('DELETE FROM ligne_commande WHERE id_commande = ?', [$idCommande]);
        $this->ajouterLignes($idCommande, $quantites);
    }

    // Le prix de la caisse est recopié : un changement de prix ne modifie pas les anciennes commandes
    private function ajouterLignes(int $idCommande, array $quantites): void
    {
        $sql = 'INSERT INTO ligne_commande (id_commande, id_boisson, qte_demandee, prix_caisse)
                SELECT ?, id_boisson, ?, prix_caisse FROM boisson WHERE id_boisson = ?';
        foreach ($quantites as $idBoisson => $quantite) {
            $this->executerRequete($sql, [$idCommande, $quantite, $idBoisson]);
        }
    }

    // ---------- intranet : chaque département fait avancer la commande ----------

    // Coordination : quantités promises au cercle
    public function confirmer(int $idCommande, array $quantites): void
    {
        foreach ($quantites as $idBoisson => $quantite) {
            $this->executerRequete(
                'UPDATE ligne_commande SET qte_confirmee = ? WHERE id_commande = ? AND id_boisson = ?',
                [$quantite, $idCommande, $idBoisson]
            );
        }
        $this->changerStatut($idCommande, 'CONFIRMEE');
    }

    // Comptoir : caisses réellement emportées ; elles sortent du stock
    public function enregistrerRetrait(int $idCommande, array $quantites): void
    {
        foreach ($quantites as $idBoisson => $quantite) {
            $this->executerRequete(
                'UPDATE ligne_commande SET qte_retiree = ? WHERE id_commande = ? AND id_boisson = ?',
                [$quantite, $idCommande, $idBoisson]
            );
            $this->executerRequete('UPDATE boisson SET stock = stock - ? WHERE id_boisson = ?', [$quantite, $idBoisson]);
        }
        $this->changerStatut($idCommande, 'RETIREE');
    }

    // Réserve : caisses rapportées par le cercle (complètes ou ouvertes)
    public function enregistrerRetour(int $idCommande, array $completes, array $ouvertes): void
    {
        foreach ($completes as $idBoisson => $quantite) {
            $this->executerRequete(
                'UPDATE ligne_commande SET qte_rendue_complete = ?, qte_rendue_ouverte = ?
                 WHERE id_commande = ? AND id_boisson = ?',
                [$quantite, $ouvertes[$idBoisson], $idCommande, $idBoisson]
            );
        }
        $this->changerStatut($idCommande, 'RETOUR_A_VALIDER');
    }

    // Responsable de réserve : les caisses complètes rentrent en stock (les ouvertes non)
    public function validerRetour(int $idCommande): void
    {
        foreach ($this->getLignes($idCommande) as $ligne) {
            $this->executerRequete(
                'UPDATE boisson SET stock = stock + ? WHERE id_boisson = ?',
                [$ligne['qte_rendue_complete'], $ligne['id_boisson']]
            );
        }
        $this->changerStatut($idCommande, 'RETOUR_VALIDE');
    }
}
