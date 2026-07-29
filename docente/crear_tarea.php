<?php
include("../includes/sesion.php");
include("../includes/permisos.php");
include("../includes/conexion.php");
require_once "../includes/funciones.php";

soloDocente();

if (!isset($_GET["clase_id"])) {
    die("Clase no encontrada.");
}

$clase_id = (int) $_GET["clase_id"];

if (!usuario_puede_administrar_clase($conexion, $clase_id, (int) $_SESSION["id"], (int) $_SESSION["rol_id"])) {
    die("No tienes permiso para crear tareas en esta clase.");
}

$stmtClase = mysqli_prepare($conexion, "SELECT * FROM clases WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmtClase, "i", $clase_id);
mysqli_stmt_execute($stmtClase);
$consultaClase = mysqli_stmt_get_result($stmtClase);

if (mysqli_num_rows($consultaClase) === 0) {
    die("La clase no existe.");
}

$clase = mysqli_fetch_assoc($consultaClase);
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $titulo = trim($_POST["titulo"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $fecha_entrega = $_POST["fecha_entrega"] ?? null;

    if ($titulo === "") {
        $error = "El título es obligatorio.";
    } else {
        $stmt = mysqli_prepare(
            $conexion,
            "INSERT INTO tareas (clase_id, titulo, descripcion, fecha_entrega) VALUES (?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "isss", $clase_id, $titulo, $descripcion, $fecha_entrega);
        mysqli_stmt_execute($stmt);

        redirigir("clase.php?id=" . $clase_id);
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Crear Tarea | TechEdu</title>
<link rel="stylesheet" href="../css/dashboard.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
</head>

<body class="pagina-formulario">
<main class="form-page form-page-wide">
    <a href="clase.php?id=<?php echo $clase_id; ?>" class="volver">
        <i class="fa-solid fa-arrow-left"></i> Volver a la clase
    </a>

    <section class="page-hero compact-hero">
        <div class="hero-icon"><i class="fa-solid fa-clipboard-list"></i></div>
        <div>
            <span class="eyebrow"><?php echo h($clase["nombre"]); ?></span>
            <h1>Crear tarea</h1>
            <p>Publica una actividad con instrucciones claras y fecha de entrega.</p>
        </div>
    </section>

    <?php if ($error !== ""): ?>
        <div class="error-box"><?php echo h($error); ?></div>
    <?php endif; ?>

    <form method="POST" class="form-card polished-form">
        <div class="form-section">
            <div class="section-title">
                <i class="fa-regular fa-file-lines"></i>
                <div>
                    <h2>Contenido</h2>
                    <p>Lo que el estudiante debe realizar.</p>
                </div>
            </div>

            <label>Título</label>
            <input type="text" name="titulo" placeholder="Ej. Guía de lectura 1" required>

            <label>Descripción</label>
            <textarea name="descripcion" placeholder="Instrucciones, criterios o enlaces de apoyo"></textarea>
        </div>

        <div class="form-section compact-section">
            <div class="section-title">
                <i class="fa-regular fa-calendar"></i>
                <div>
                    <h2>Entrega</h2>
                    <p>Fecha límite para recibir archivos.</p>
                </div>
            </div>

            <label>Fecha de entrega</label>
            <input type="date" name="fecha_entrega" required>
        </div>

        <div class="form-actions">
            <a href="clase.php?id=<?php echo $clase_id; ?>" class="btn-secundario"><i class="fa-solid fa-xmark"></i> Cancelar</a>
            <button type="submit" class="btn-principal">
                <i class="fa-solid fa-paper-plane"></i> Publicar tarea
            </button>
        </div>
    </form>
</main>
</body>
</html>
