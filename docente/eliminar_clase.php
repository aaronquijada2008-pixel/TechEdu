<?php
include("../includes/sesion.php");
include("../includes/conexion.php");
require_once "../includes/funciones.php";

if (!isset($_GET["id"])) {
    redirigir("../dashboard.php");
}

$clase_id = (int) $_GET["id"];
$usuario_id = (int) $_SESSION["id"];
$rol_id = (int) $_SESSION["rol_id"];

if (!usuario_puede_administrar_clase($conexion, $clase_id, $usuario_id, $rol_id)) {
    die("No tienes permiso para eliminar esta clase.");
}

$stmt = mysqli_prepare($conexion, "SELECT * FROM clases WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $clase_id);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($resultado) === 0) {
    die("La clase no existe.");
}

$clase = mysqli_fetch_assoc($resultado);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (($_POST["confirmar"] ?? "") === "ELIMINAR") {
        mysqli_query($conexion, "DELETE calificaciones FROM calificaciones INNER JOIN tareas ON calificaciones.tarea_id = tareas.id WHERE tareas.clase_id = $clase_id");
        mysqli_query($conexion, "DELETE entregas FROM entregas INNER JOIN tareas ON entregas.tarea_id = tareas.id WHERE tareas.clase_id = $clase_id");
        mysqli_query($conexion, "DELETE FROM tareas WHERE clase_id = $clase_id");
        mysqli_query($conexion, "DELETE FROM materiales WHERE clase_id = $clase_id");
        mysqli_query($conexion, "DELETE FROM alumnos_clases WHERE clase_id = $clase_id");
        mysqli_query($conexion, "DELETE FROM clases WHERE id = $clase_id");
        redirigir("../dashboard.php");
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Eliminar clase | TechEdu</title>
<link rel="stylesheet" href="../css/dashboard.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
</head>

<body class="pagina-formulario">
<main class="form-page">
    <a href="clase.php?id=<?php echo $clase_id; ?>" class="volver">
        <i class="fa-solid fa-arrow-left"></i> Cancelar
    </a>

    <h1><i class="fa-solid fa-triangle-exclamation"></i> Eliminar clase</h1>
    <div class="form-card danger-card">
        <p>Esta acción eliminará la clase <strong><?php echo h($clase["nombre"]); ?></strong>, sus tareas, entregas, materiales e inscripciones.</p>
        <p>Para confirmar, escribe <strong>ELIMINAR</strong>.</p>

        <form method="POST">
            <input type="text" name="confirmar" placeholder="ELIMINAR" required>
            <button type="submit" class="btn-danger">
                <i class="fa-solid fa-trash"></i> Eliminar definitivamente
            </button>
        </form>
    </div>
</main>
</body>
</html>
