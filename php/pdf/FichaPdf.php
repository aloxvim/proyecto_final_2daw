<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Genera la ficha en PDF de una película o serie y la envía al navegador como descarga
 */
class FichaPdf
{
    /**
     * @param string $titulo   Nombre de la película/serie
     * @param string $tipo     "Película" o "Serie" (se muestra en la cabecera)
     * @param string $poster   Ruta relativa del póster guardada en la BD (img/portadas_.../archivo)
     * @param array  $campos   Pares etiqueta => valor, en el orden en que se mostrarán (los vacíos se omiten)
     * @param string $sinopsis Sinopsis (puede estar vacía)
     */
    public static function descargar($titulo, $tipo, $poster, array $campos, $sinopsis)
    {
        $html = self::construirHtml($titulo, $tipo, $poster, $campos, $sinopsis);

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans'); // Fuente incluida en Dompdf con soporte para tildes y eñes
        $options->set('isRemoteEnabled', false);     // No descargar recursos externos: el póster va incrustado
        $options->set('chroot', realpath(__DIR__ . '/../..'));

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $dompdf->stream(self::nombreArchivo($titulo), ['Attachment' => true]);
    }

    // Construir el HTML que Dompdf convertirá a PDF
    private static function construirHtml($titulo, $tipo, $poster, array $campos, $sinopsis)
    {
        $e = function ($texto) {
            return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
        };

        $imagen = self::posterBase64($poster);
        $celdaPoster = $imagen
            ? '<img class="poster" src="' . $imagen . '" alt="' . $e($titulo) . '">'
            : '<div class="sin-poster">Sin póster</div>';

        $filas = '';
        foreach ($campos as $etiqueta => $valor) {
            if ($valor === null || $valor === '') {
                continue;
            }
            $filas .= '<tr><th>' . $e($etiqueta) . '</th><td>' . $e($valor) . '</td></tr>';
        }

        $bloqueSinopsis = '';
        if (trim((string) $sinopsis) !== '') {
            $bloqueSinopsis = '<h2>Sinopsis</h2><p class="sinopsis">' . nl2br($e($sinopsis)) . '</p>';
        }

        $fecha = date('d/m/Y H:i');

        return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>{$e($titulo)}</title>
<style>
    @page { margin: 2cm 1.8cm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 11pt; color: #222; }
    .tipo { font-size: 9pt; text-transform: uppercase; letter-spacing: 2px; color: #6c757d; margin: 0; }
    h1 { font-size: 22pt; margin: 4px 0 18px 0; padding-bottom: 8px; border-bottom: 2px solid #212529; }
    h2 { font-size: 13pt; margin: 22px 0 8px 0; padding: 6px 10px; background: #6c757d; color: #fff; }
    table.ficha { width: 100%; border-collapse: collapse; }
    td.col-poster { width: 38%; vertical-align: top; padding-right: 18px; }
    td.col-datos { vertical-align: top; }
    img.poster { width: 100%; border: 1px solid #ccc; }
    .sin-poster { border: 1px dashed #aaa; color: #888; text-align: center; padding: 80px 0; }
    table.datos { width: 100%; border-collapse: collapse; }
    table.datos th, table.datos td { text-align: left; padding: 7px 8px; border-bottom: 1px solid #dee2e6; vertical-align: top; }
    table.datos th { width: 38%; color: #495057; }
    .sinopsis { text-align: justify; line-height: 1.5; }
    .pie { position: fixed; bottom: -1.2cm; left: 0; right: 0; font-size: 8pt; color: #888; text-align: center; }
</style>
</head>
<body>
    <div class="pie">Biblioteca Multimedia · Ficha generada el {$fecha}</div>
    <p class="tipo">{$e($tipo)}</p>
    <h1>{$e($titulo)}</h1>
    <table class="ficha">
        <tr>
            <td class="col-poster">{$celdaPoster}</td>
            <td class="col-datos"><table class="datos">{$filas}</table></td>
        </tr>
    </table>
    {$bloqueSinopsis}
</body>
</html>
HTML;
    }

    // Leer el póster desde disco y devolverlo como data URI (o null si no existe o no es una imagen válida)
    private static function posterBase64($poster)
    {
        if (empty($poster)) {
            return null;
        }

        // Solo se permiten imágenes dentro de la carpeta img/ del proyecto
        $carpetaImg = realpath(__DIR__ . '/../../img');
        $ruta = realpath(__DIR__ . '/../../' . $poster);
        if ($ruta === false || $carpetaImg === false || strpos($ruta, $carpetaImg . DIRECTORY_SEPARATOR) !== 0) {
            return null;
        }

        $info = @getimagesize($ruta);
        if ($info === false || empty($info['mime'])) {
            return null;
        }

        return 'data:' . $info['mime'] . ';base64,' . base64_encode(file_get_contents($ruta));
    }

    // Nombre del archivo descargado a partir del título (sin caracteres problemáticos)
    private static function nombreArchivo($titulo)
    {
        $nombre = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $titulo);
        $nombre = preg_replace('/[^A-Za-z0-9]+/', '_', (string) $nombre);
        $nombre = trim($nombre, '_');

        return ($nombre !== '' ? $nombre : 'ficha') . '.pdf';
    }
}
