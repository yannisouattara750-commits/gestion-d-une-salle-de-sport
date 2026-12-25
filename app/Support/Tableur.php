<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;
use RuntimeException;
use ZipArchive;

/** Export CSV et Excel, import CSV. */
class Tableur
{
    /** Écrit les lignes dans un fichier temporaire et renvoie son chemin. */
    public static function ecrire(string $format, iterable $lignes): string
    {
        $chemin = tempnam(sys_get_temp_dir(), 'export');

        return $format === 'xlsx' ? self::ecrireXlsx($chemin, $lignes) : self::ecrireCsv($chemin, $lignes);
    }

    /** CSV en UTF-8 avec point-virgule et virgule décimale : s'ouvre directement dans Excel en français. */
    private static function ecrireCsv(string $chemin, iterable $lignes): string
    {
        $sortie = fopen($chemin, 'w');
        fwrite($sortie, "\u{FEFF}");
        foreach ($lignes as $ligne) {
            fputcsv($sortie, array_map(fn ($v) => is_float($v) ? str_replace('.', ',', (string) $v) : self::proteger($v), array_values($ligne)), ';', '"', '');
        }
        fclose($sortie);

        return $chemin;
    }

    /** Classeur Excel minimal : une feuille, textes et nombres. */
    private static function ecrireXlsx(string $chemin, iterable $lignes): string
    {
        $feuille = tempnam(sys_get_temp_dir(), 'feuille');
        $sortie = fopen($feuille, 'w');
        fwrite($sortie, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetFormatPr defaultRowHeight="15"/><cols><col min="1" max="30" width="22" customWidth="1"/></cols><sheetData>');
        foreach ($lignes as $ligne) {
            fwrite($sortie, '<row>');
            foreach ($ligne as $valeur) {
                if (is_float($valeur) || is_int($valeur)) {
                    fwrite($sortie, "<c><v>$valeur</v></c>");
                } else {
                    // Les caractères de contrôle sont interdits en XML.
                    $texte = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $valeur);
                    fwrite($sortie, '<c t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars($texte, ENT_XML1 | ENT_QUOTES).'</t></is></c>');
                }
            }
            fwrite($sortie, '</row>');
        }
        fwrite($sortie, '</sheetData></worksheet>');
        fclose($sortie);

        $zip = new ZipArchive;
        if ($zip->open($chemin, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Création du fichier Excel impossible.');
        }
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $zip->addFromString('[Content_Types].xml', $xml.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', $xml.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', $xml.'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Export" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $xml.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFile($feuille, 'xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($feuille);

        return $chemin;
    }

    /** Lit un CSV séparé par « ; » ou « , », en UTF-8 ou Windows-1252. */
    public static function lire(string $chemin, int $maximum): array
    {
        $contenu = (string) file_get_contents($chemin);
        if (str_contains($contenu, "\0")) {
            throw new RuntimeException('Fichier binaire.');
        }
        if (! mb_check_encoding($contenu, 'UTF-8')) {
            $contenu = mb_convert_encoding($contenu, 'UTF-8', 'Windows-1252');
        }
        $contenu = preg_replace('/^\x{FEFF}/u', '', $contenu);
        $entete = strtok($contenu, "\n") ?: '';
        $separateur = substr_count($entete, ';') >= substr_count($entete, ',') ? ';' : ',';

        $flux = fopen('php://temp', 'r+');
        fwrite($flux, $contenu);
        rewind($flux);
        $lignes = [];
        while (count($lignes) <= $maximum && ($ligne = fgetcsv($flux, null, $separateur, '"', '')) !== false) {
            $lignes[] = array_map(self::deproteger(...), $ligne);
        }
        fclose($flux);

        return $lignes;
    }

    /** Empêche un tableur d'exécuter une cellule comme une formule. */
    private static function proteger(mixed $valeur): mixed
    {
        return is_string($valeur) && preg_match('/^[=+\-@\t\r]/', $valeur) ? "'".$valeur : $valeur;
    }

    private static function deproteger(mixed $valeur): mixed
    {
        if (! is_string($valeur)) {
            return $valeur;
        }
        $valeur = trim($valeur);

        return preg_match("/^'[=+\-@]/", $valeur) ? substr($valeur, 1) : ($valeur === '' ? null : $valeur);
    }

    /** Convertit une cellule vers le format attendu par le formulaire ; laisse la valeur telle quelle si elle est illisible. */
    public static function convertir(mixed $valeur, array $champ): mixed
    {
        if ($valeur === null || $valeur === '') {
            return null;
        }
        $formats = [
            'date' => ['Y-m-d', ['d/m/Y', 'Y-m-d']],
            'datetime-local' => ['Y-m-d\TH:i', ['d/m/Y H:i', 'd/m/Y H:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s', 'Y-m-d\TH:i']],
            'month' => ['Y-m', ['Y-m', 'm/Y']],
        ];
        $type = $champ['type'] ?? 'text';
        if (isset($formats[$type])) {
            if ($valeur instanceof DateTimeInterface) {
                return $valeur->format($formats[$type][0]);
            }
            foreach ($formats[$type][1] as $format) {
                $date = DateTimeImmutable::createFromFormat('!'.$format, (string) $valeur);
                // getLastErrors() signale aussi les dates impossibles, comme le 31/02.
                if ($date && ! DateTimeImmutable::getLastErrors()) {
                    return $date->format($formats[$type][0]);
                }
            }

            return $valeur;
        }
        if ($valeur instanceof DateTimeInterface) {
            return $valeur->format('d/m/Y');
        }
        if ($type === 'number') {
            return is_string($valeur) ? str_replace([' ', "\u{a0}", "\u{202f}", ','], ['', '', '', '.'], $valeur) : $valeur;
        }
        if ($type === 'select') {
            $cherche = mb_strtolower((string) $valeur);
            foreach ($champ['options'] as $cle => $libelle) {
                if (mb_strtolower((string) $libelle) === $cherche || (string) $cle === $cherche) {
                    return $cle;
                }
            }

            return $valeur;
        }

        return (string) $valeur;
    }
}
