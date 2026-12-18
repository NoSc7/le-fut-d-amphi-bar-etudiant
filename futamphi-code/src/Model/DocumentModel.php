<?php
declare(strict_types=1);

namespace App\Model;

class DocumentModel extends Model
{
    // Documents des catégories demandées (selon les droits de l'employé)
    public function getDocuments(array $categories): array
    {
        $marques = implode(',', array_fill(0, count($categories), '?'));
        $sql = "SELECT d.*, e.prenom, e.nom FROM document d
                JOIN employe e ON e.id_employe = d.id_employe
                WHERE d.categorie IN ($marques)
                ORDER BY d.date_depot DESC";
        return $this->executerRequete($sql, $categories)->fetchAll();
    }

    // Bons et fiches de retour d'une commande
    public function getDocumentsCommande(int $idCommande): array
    {
        $sql = "SELECT * FROM document WHERE id_commande = ? AND categorie IN ('BON', 'RETOUR') ORDER BY date_depot";
        return $this->executerRequete($sql, [$idCommande])->fetchAll();
    }

    public function getDocument(int $idDocument): ?array
    {
        $document = $this->executerRequete('SELECT * FROM document WHERE id_document = ?', [$idDocument])->fetch();
        return $document === false ? null : $document;
    }

    public function ajouter(string $titre, string $categorie, string $fichier, int $idEmploye, ?int $idCommande): int
    {
        $sql = 'INSERT INTO document (titre, categorie, fichier, id_employe, id_commande) VALUES (?, ?, ?, ?, ?)';
        $this->executerRequete($sql, [$titre, $categorie, $fichier, $idEmploye, $idCommande]);
        return $this->dernierId();
    }
}
