<?php
require_once '../../php/peliculas/MovieController.php';
require_once '../../php/peliculas/Movie.php';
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
    die('Error: No se ha especificado una película.');
}

$controller = new MovieController();
$userController = new UserController();
$qualityController = new QualityController();
$movementController = new MovementController();

$id = $_GET['id'];

// Verificar que la película pertenece al usuario actual
$userId = $userController->getUserIdByUsername($_SESSION['username']);
if (!$controller->checkMovieBelongsToUser($id, $userId)) {
    header('Location: https://www.youtube.com/watch?v=dQw4w9WgXcQ');
    exit();
}

$movie = $controller->getMovie($id);

// Si la película no existe, mostrar error
if (!$movie) {
    die('Error: La película solicitada no existe.');
}

$quality = $qualityController->getQualityById($movie['id_quality']);

// Campos de la ficha, en el mismo orden que en show_movie.php
$campos = [
    'Dirección'   => $movie['director'],
    'Género(s)'   => $movie['gender'],
    'Año'         => $movie['year'],
    'Idioma(s)'   => $movie['languages'],
    'Subtítulos'  => $movie['subtitles'],
    'Calidad'     => $quality ? $quality['name'] : '',
    'Tamaño'      => $movie['size'] . ' GB',
    'Valoración'  => !empty($movie['rating']) ? $movie['rating'] . '/10' : '',
    'Backup'      => $movie['backup'],
    'En servidor' => $movie['server'] == 'si' ? 'Sí' : 'No',
];

// Registrar el movimiento
$movementController->addMovement($_SESSION['username'], "ha exportado a PDF la película " . $movie['name'], date('Y-m-d H:i:s'), "correcto");

FichaPdf::descargar($movie['name'], 'Película', $movie['poster'], $campos, $movie['synopsis']);
exit();
