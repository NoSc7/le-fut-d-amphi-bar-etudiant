<?php
declare(strict_types=1);

namespace App\Service;

use DateTime;
use FPDF;

// Crée les documents PDF (bon de retrait, fiche de retour) avec la librairie FPDF.
// Chaque méthode renvoie le contenu du PDF, que Partage::ecrire() enregistre sur le partage.
class Pdf
{
    // Bon de retrait : imprimé par le comptoir, signé au moment où le cercle emporte les caisses
    public static function bon(array $commande, array $lignes): string
    {
        $pdf = self::nouveau('Bon de retrait', $commande);
        $pdf->Cell(0, 7, self::texte('Retrait : ' . self::date($commande['date_retrait'])
            . '    Retour au plus tard : ' . self::date($commande['date_retour'])), 0, 1);
        $pdf->Ln(4);

        self::entete($pdf, ['Boisson' => 80, 'Caisses' => 30, 'Prix / caisse' => 40, 'Caution' => 40]);
        $total = 0;
        foreach ($lignes as $l) {
            $montant = $l['qte_confirmee'] * $l['prix_caisse'];
            $total += $montant;
            $pdf->Cell(80, 8, self::texte($l['libelle']), 1);
            $pdf->Cell(30, 8, (string) $l['qte_confirmee'], 1, 0, 'C');
            $pdf->Cell(40, 8, self::texte(self::euros($l['prix_caisse'])), 1, 0, 'R');
            $pdf->Cell(40, 8, self::texte(self::euros($montant)), 1, 1, 'R');
        }
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(150, 8, self::texte('Caution à payer'), 1);
        $pdf->Cell(40, 8, self::texte(self::euros($total)), 1, 1, 'R');

        $pdf->SetFont('Arial', '', 10);
        $pdf->Ln(6);
        $pdf->MultiCell(0, 6, self::texte("Seules les caisses rendues complètes sont remboursées. Une caisse ouverte n'est pas reprise."));
        $pdf->Ln(20);
        $pdf->Cell(95, 7, 'Signature du comptoir');
        $pdf->Cell(95, 7, self::texte('Signature du représentant'), 0, 1, 'R');
        return $pdf->Output('S');   // 'S' = renvoie le PDF sous forme de texte au lieu de l'afficher
    }

    // Fiche de retour : créée quand le responsable de la réserve valide le retour
    public static function ficheRetour(array $commande, array $lignes): string
    {
        $pdf = self::nouveau('Fiche de retour', $commande);
        $pdf->Ln(4);

        self::entete($pdf, ['Boisson' => 62, 'Retirées' => 32, 'Complètes' => 32, 'Ouvertes' => 32, 'Non rendues' => 32]);
        foreach ($lignes as $l) {
            $nonRendues = $l['qte_retiree'] - $l['qte_rendue_complete'] - $l['qte_rendue_ouverte'];
            $pdf->Cell(62, 8, self::texte($l['libelle']), 1);
            $pdf->Cell(32, 8, (string) $l['qte_retiree'], 1, 0, 'C');
            $pdf->Cell(32, 8, (string) $l['qte_rendue_complete'], 1, 0, 'C');
            $pdf->Cell(32, 8, (string) $l['qte_rendue_ouverte'], 1, 0, 'C');
            $pdf->Cell(32, 8, (string) $nonRendues, 1, 1, 'C');
        }

        $pdf->Ln(6);
        $pdf->Cell(0, 7, self::texte('Caution payée : ' . self::euros($commande['caution'])), 0, 1);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 7, self::texte('Remboursé (caisses complètes) : ' . self::euros($commande['rembourse'])), 0, 1);
        $pdf->SetFont('Arial', '', 11);
        $pdf->Cell(0, 7, self::texte('Reste au bar : ' . self::euros($commande['caution'] - $commande['rembourse'])), 0, 1);
        return $pdf->Output('S');
    }

    // Début commun : titre + informations de la commande
    private static function nouveau(string $titre, array $commande): FPDF
    {
        $pdf = new FPDF();
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 16);
        $pdf->Cell(0, 10, self::texte("Le Fût d'Amphi - $titre"), 0, 1);
        $pdf->SetFont('Arial', '', 11);
        $pdf->Cell(0, 7, self::texte('Commande n°' . $commande['id_commande']), 0, 1);
        $pdf->Cell(0, 7, self::texte('Cercle : ' . $commande['cercle'] . ' (' . $commande['rep_prenom'] . ' ' . $commande['rep_nom'] . ')'), 0, 1);
        $pdf->Cell(0, 7, self::texte('Activité : ' . $commande['activite']), 0, 1);
        return $pdf;
    }

    // Ligne d'en-tête d'un tableau : [titre => largeur en mm]
    private static function entete(FPDF $pdf, array $colonnes): void
    {
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->SetFillColor(238, 234, 227);
        foreach ($colonnes as $titre => $largeur) {
            $pdf->Cell($largeur, 8, self::texte($titre), 1, 0, 'C', true);
        }
        $pdf->Ln();
        $pdf->SetFont('Arial', '', 11);
    }

    // FPDF ne comprend pas l'UTF-8 : on convertit les accents (et le signe €) en Windows-1252
    private static function texte(string $texte): string
    {
        return iconv('UTF-8', 'windows-1252//TRANSLIT', $texte);
    }

    private static function euros(float|string $montant): string
    {
        return number_format((float) $montant, 2, ',', ' ') . ' €';
    }

    private static function date(string $date): string
    {
        return (new DateTime($date))->format('d/m/Y H:i');
    }
}
