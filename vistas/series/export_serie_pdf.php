<?php
require_once '../../php/series/SerieController.php';
require_once '../../php/series/Serie.php';
require_once '../../php/usuarios/UserController.php';
require_once '../../php/usuarios/User.php';
require_once '../../php/calidades/QualityController.php';
require_once '../../php/calidades/Quality.php';
require_once '../../php/movimientos/MovementController.php';
require_once '../../php/pdf/FichaPdf.php';
require_once '../../php/seguridad.php';

// Si no existe una sesión, redirigir al index
if (!isset($_SESSION['username'])) {
    header("Location: ../../index.html");
    exit();
}

// Verificar que se ha proporcionado un ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die('Error: No se ha especificado una serie.');
}

$controller = new SerieController();
$userController = new UserController();
$qualityController = new QualityController();
$movementController = new MovementController();

$id = $_GET['id'];

// Verificar que la serie pertenece al usuario actual
$userId = $userController->getUserIdByUsername($_SESSION['username']);
if (!$controller->checkSerieBelongsToUser($id, $userId)) {
    header('Location: https://www.youtube.com/watch?v=dQw4w9WgXcQ');
    exit();
}

$serie = $controller->getSerie($id);

// Si la serie no existe, mostrar error
if (!$serie) {
    die('Error: La serie solicitada no existe.');
}

$quality = $qualityController->getQualityById($serie['id_quality']);

// Campos de la ficha, en el mismo orden que en show_serie.php
$campos = [
    'Género(s)'   => $serie['gender'],
    'Año'         => $serie['year'],
    'Idioma(s)'   => $serie['languages'],
    'Subtítulos'  => $serie['subtitles'],
    'Temporadas'  => $serie['seasons'],
    'Completa'    => $serie['complete'] == 'si' ? 'Sí' : 'No',
    'Calidad'     => $quality ? $quality['name'] : '',
    'Tamaño'      => $serie['size'] . ' GB',
    'Valoración'  => !empty($serie['rating']) ? $serie['rating'] . '/10' : '',
    'Backup'      => $serie['backup'],
    'En servidor' => $serie['server'] == 'si' ? 'Sí' : 'No',
];

// Registrar el movimiento
$movementController->addMovement($_SESSION['username'], "ha exportado a PDF la serie " . $serie['name'], date('Y-m-d H:i:s'), "correcto");

FichaPdf::descargar($serie['name'], 'Serie', $serie['poster'], $campos, $serie['synopsis'] ?? '');
exit();
