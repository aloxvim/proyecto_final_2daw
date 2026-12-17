<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../../php/peliculas/MovieController.php';
require_once '../../php/peliculas/Movie.php';
require_once '../../php/usuarios/UserController.php';
require_once '../../php/usuarios/User.php';
require_once '../../php/calidades/QualityController.php';
require_once '../../php/calidades/Quality.php';
require_once '../../php/seguridad.php';

// Comprobar que existe una sesión
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Si no existe una sesión, redirigir al index
if (!isset($_SESSION['username'])) {
    header("Location: ../../index.html");
    exit();
}

// Crear instancia del controlador
$controller = new MovieController();

// Llamar al controlador de usuarios
$userController = new UserController();

// Llamar al controlador de calidades
$qualityController = new QualityController();

// Verificar que se ha proporcionado un ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die('Error: No se ha especificado una película.');
}

$id = $_GET['id'];
$movie = $controller->getMovie($id);

// Verificar que la película pertenece al usuario actual
$userId = $userController->getUserIdByUsername($_SESSION['username']);
$isOwner = $controller->checkMovieBelongsToUser($id, $userId);

// Si intenta ver una película que no le "pertenece", redirigir
if (!$isOwner) {
    header('Location: https://www.youtube.com/watch?v=dQw4w9WgXcQ');
    exit();
}

// Si la película no existe, mostrar error
if (!$movie) {
    die('Error: La película solicitada no existe.');
}

// Obtener la calidad de la película
$qualityName = $qualityController->getQualityById($movie['id_quality']);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="../../css/peliculas/show_movie.css" type="text/css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="shortcut icon" href="../../img/iconos_navegador/pelicula.png" type="image/x-icon">
    <!-- Título de la película seleccionada -->
    <title><?php echo htmlspecialchars($movie['name']); ?></title>
</head>

<body>

    <div class="container mt-4">
        <div class="row">

            <!-- Poster de la película -->
            <aside class="col-md-4">
                <img src="../../<?php echo htmlspecialchars($movie['poster']); ?>"
                    alt="<?php echo htmlspecialchars($movie['name']); ?>" class="img-fluid rounded shadow">
            </aside>

            <!-- Campos con los detalles -->
            <main class="col-md-8">

                <!-- Título de la película -->
                <h2><?php echo htmlspecialchars($movie['name']); ?></h2>

                <!-- Resto de detalles -->
                <ul class="list-group mb-4">

                    <!-- Director -->
                    <li class="list-group-item">
                        <i class="bi bi-camera-video"></i>
                        <strong>Dirección:</strong>
                        <?php echo htmlspecialchars($movie['director']); ?>
                    </li>

                    <!-- Género -->
                    <li class="list-group-item">
                        <i class="bi bi-tag"></i>
                        <strong>Género(s):</strong>
                        <?php echo htmlspecialchars($movie['gender']); ?>
                    </li>

                    <!-- Año -->
                    <li class="list-group-item">
                        <i class="bi bi-calendar"></i>
                        <strong>Año:</strong> 
                        <?php echo htmlspecialchars($movie['year']); ?>
                    </li>

                    <!-- Idioma(s) -->
                    <li class="list-group-item">
                        <i class="bi bi-translate"></i>
                        <strong>Idioma(s):</strong>
                        <?php echo htmlspecialchars($movie['languages']); ?>
                    </li>

                    <!-- Subtítulos -->
                    <?php if (!empty($movie['subtitles'])): ?>
                        <li class="list-group-item">
                            <i class="bi bi-chat-left-text"></i>
                            <strong>Subtítulos:</strong>
                            <?php echo htmlspecialchars($movie['subtitles']); ?>
                        </li>
                    <?php endif; ?>

                    <!-- Calidad -->
                    <li class="list-group-item">
                        <i class="bi bi-badge-hd"></i>
                        <strong>Calidad:</strong>
                        <?php echo htmlspecialchars($qualityName['name']); ?>
                    </li>

                    <!-- Tamaño en GB -->
                    <li class="list-group-item">
                        <i class="bi bi-hdd"></i>
                        <strong>Tamaño:</strong> 
                        <?php echo htmlspecialchars($movie['size']); ?>
                        GB
                    </li>

                    <!-- Puntuación -->
                    <?php if (!empty($movie['rating'])): ?>
                        <li class="list-group-item">
                            <i class="bi bi-star"></i>
                            <strong>Valoración:</strong>
                            <span>
                                <?php echo htmlspecialchars($movie['rating']); ?>/10
                            </span>
                        </li>
                    <?php endif; ?>


                    <!-- ¿Copia de seguridad? -->
                    <?php if (!empty($movie['backup'])): ?>
                        <li class="list-group-item">
                            <i class="bi bi-cloud-arrow-up"></i>
                            <strong>Backup:</strong>
                            <?php echo htmlspecialchars($movie['backup']); ?>
                        </li>
                    <?php endif; ?>

                    <!-- ¿Está en un servidor multimedia? -->
                    <li class="list-group-item">
                        <i class="bi bi-server"></i>
                        <strong>En servidor:</strong>
                        <?php echo $movie['server'] == 'si' ? 'Sí' : 'No'; ?>
                    </li>
                </ul>

                <!-- Sinopsis -->
                <div class="card mb-4">
                    <div class="card-header bg-secondary text-white">
                        <h3 class="card-title h5 mb-0">Sinopsis</h3>
                    </div>
                    <div class="card-body">
                        <p class="card-text"><?php echo htmlspecialchars($movie['synopsis']); ?></p>
                    </div>
                </div>

                <!-- Botones para ir a la pantalla de edición y exportar la ficha a PDF -->
                <div class="d-grid gap-2 d-md-flex justify-content-md-end mb-4">
                    <a href="edit_movie.php?id=<?php echo $movie['id_movie']; ?>" class="btn btn-warning me-md-2">
                        <i class="bi bi-pencil-square"></i> Editar
                    </a>
                    <a href="export_movie_pdf.php?id=<?php echo $movie['id_movie']; ?>" class="btn btn-primary me-md-2">
                        <i class="bi bi-file-earmark-pdf"></i> Exportar PDF
                    </a>
                </div>
            </main>
        </div>
    </div>

    <!-- Botones de borrar película y volver atrás -->
    <footer class="bg-dark text-white text-center py-3 fixed-bottom">
        <div class="container footer-container d-flex justify-content-center align-items-center">
            <form method="POST" action="delete_movie.php" style="display:inline;" id="deleteMovieForm">
                <?php echo campoTokenCSRF(); ?>
                <input type="hidden" name="id" value="<?php echo $movie['id_movie']; ?>">
                <button type="button" class="btn btn-danger me-2" data-bs-toggle="modal"
                    data-bs-target="#deleteMovieModal">
                    Borrar Película
                </button>
            </form>
            <a href="movies.php" class="btn btn-secondary">Volver Atrás</a>
        </div>
    </footer>

    <!-- Modal de confirmación para eliminar película -->
    <div class="modal fade" id="deleteMovieModal" tabindex="-1" aria-labelledby="deleteMovieModalLabel"
        aria-hidden="true" data-bs-theme="dark">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-light" id="deleteMovieModalLabel">Confirmación</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-light">
                    ¿Estás seguro de que deseas eliminar la película
                    "<?php echo htmlspecialchars($movie['name']); ?>"?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger"
                        onclick="document.getElementById('deleteMovieForm').submit();">
                        Borrar Película
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Enlace al archivo JavaScript de Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Iconos de Bootstrap -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" />

    <!-- Enlace al JS del modal de bootstrap -->
    <script src="../../js/confirm_modal.js"></script>
</body>

</html>