<?php
declare(strict_types=1);

namespace App\Service;

use App\Config;
use Exception;

// Lecture et écriture des fichiers dans le dossier partagé du Windows Server
class Partage
{
    // Un sous-dossier par département, comme sur le serveur Windows
    private const DOSSIERS = [
        'BON'     => 'Comptoir/Bons_Retrait',
        'RETOUR'  => 'Reserve/Documents_Retours',
        'GESTION' => 'Coordination/Documents_Gestion',
    ];

    private const EXTENSIONS_PERMISES = ['.pdf', '.txt', '.docx', '.xlsx', '.odt', '.png', '.jpg', '.jpeg'];
    private const TAILLE_MAX = 5000000;   // octets (5 Mo)

    // Écrit un fichier créé par l'application ; renvoie son chemin relatif (à garder en base)
    public static function ecrire(string $categorie, string $nomFichier, string $contenu): string
    {
        $relatif = self::DOSSIERS[$categorie] . '/' . $nomFichier;
        self::creerDossier($categorie);
        file_put_contents(self::racine() . '/' . $relatif, $contenu);
        return $relatif;
    }

    // Enregistre un fichier envoyé par formulaire ($_FILES['fichier'])
    public static function deposer(string $categorie, array $fichier): string
    {
        if (empty($fichier['name']) || $fichier['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Aucun fichier reçu.');
        }
        $extension = strtolower((string) strrchr($fichier['name'], '.'));
        if (!in_array($extension, self::EXTENSIONS_PERMISES)) {   // liste blanche
            throw new Exception("Extension de fichier interdite : $extension");
        }
        if ($fichier['size'] > self::TAILLE_MAX) {
            throw new Exception('Fichier trop lourd (5 Mo maximum).');
        }
        // Nom sans espaces ni caractères spéciaux, précédé de la date pour éviter les doublons
        $nom = date('Ymd_His') . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($fichier['name']));
        $relatif = self::DOSSIERS[$categorie] . '/' . $nom;
        self::creerDossier($categorie);
        if (!move_uploaded_file($fichier['tmp_name'], self::racine() . '/' . $relatif)) {
            throw new Exception("Impossible d'écrire le fichier sur le partage.");
        }
        return $relatif;
    }

    // Envoie le fichier au navigateur
    public static function envoyer(string $relatif): void
    {
        $chemin = self::racine() . '/' . $relatif;
        if (!is_file($chemin)) {
            throw new Exception('Fichier introuvable sur le partage.');
        }
        $types = ['.html' => 'text/html', '.pdf' => 'application/pdf', '.png' => 'image/png', '.jpg' => 'image/jpeg', '.jpeg' => 'image/jpeg', '.txt' => 'text/plain'];
        $extension = strtolower((string) strrchr($chemin, '.'));
        header('Content-Type: ' . ($types[$extension] ?? 'application/octet-stream'));
        header('Content-Disposition: inline; filename="' . basename($chemin) . '"');
        readfile($chemin);
        exit;
    }

    private static function racine(): string
    {
        return Config::get('dossier_documents');
    }

    private static function creerDossier(string $categorie): void
    {
        $dossier = self::racine() . '/' . self::DOSSIERS[$categorie];
        if (!is_dir($dossier)) {
            mkdir($dossier, 0770, true);
        }
    }
}
