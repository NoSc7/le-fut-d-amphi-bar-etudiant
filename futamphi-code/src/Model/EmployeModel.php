<?php
declare(strict_types=1);

namespace App\Model;

class EmployeModel extends Model
{
    // Renvoie l'employé qui a ce login, ou null s'il n'existe pas
    public function trouverParLogin(string $login): ?array
    {
        $employe = $this->executerRequete('SELECT * FROM employe WHERE login = ?', [$login])->fetch();
        return $employe === false ? null : $employe;
    }

    // Connexion par l'AD : la base garde une copie de l'employé (les commandes et documents y font référence).
    // L'AD est la référence : à chaque connexion on met la copie à jour, ou on la crée.
    public function synchroniser(string $login, string $nom, string $prenom, string $departement, string $fonction): void
    {
        if ($this->trouverParLogin($login) === null) {
            // mot_de_passe vide : ce compte ne se connecte que par l'AD (password_verify échouera toujours)
            $sql = "INSERT INTO employe (login, mot_de_passe, nom, prenom, departement, fonction) VALUES (?, '', ?, ?, ?, ?)";
            $this->executerRequete($sql, [$login, $nom, $prenom, $departement, $fonction]);
        } else {
            $sql = 'UPDATE employe SET nom = ?, prenom = ?, departement = ?, fonction = ? WHERE login = ?';
            $this->executerRequete($sql, [$nom, $prenom, $departement, $fonction, $login]);
        }
    }
}
