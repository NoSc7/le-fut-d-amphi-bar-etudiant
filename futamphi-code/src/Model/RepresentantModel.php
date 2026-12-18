<?php
declare(strict_types=1);

namespace App\Model;

class RepresentantModel extends Model
{
    // Renvoie le représentant qui a ce login, ou null s'il n'existe pas
    public function trouverParLogin(string $login): ?array
    {
        $representant = $this->executerRequete('SELECT * FROM representant WHERE login = ?', [$login])->fetch();
        return $representant === false ? null : $representant;
    }

    // Même principe que pour les employés : copie du représentant de l'AD, cercle compris
    public function synchroniser(string $login, string $nom, string $prenom, string $cercle): void
    {
        if ($this->trouverParLogin($login) === null) {
            $sql = "INSERT INTO representant (login, mot_de_passe, nom, prenom, cercle) VALUES (?, '', ?, ?, ?)";
            $this->executerRequete($sql, [$login, $nom, $prenom, $cercle]);
        } else {
            $sql = 'UPDATE representant SET nom = ?, prenom = ?, cercle = ? WHERE login = ?';
            $this->executerRequete($sql, [$nom, $prenom, $cercle, $login]);
        }
    }
}
