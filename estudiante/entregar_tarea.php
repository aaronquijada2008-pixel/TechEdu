<?php
include("../includes/sesion.php");
include("../includes/conexion.php");
include("../includes/permisos.php");
require_once "../includes/funciones.php";

soloEstudiante();

if (!isset($_GET["id"])) {
    die("Tarea no encontrada.");
}

$tarea_id = (int) $_GET["id"];
$estudiante_id = (int) $_SESSION["id"];

$stmt = mysqli_prepare(
    $conexion,
    "SELECT tareas.*, clases.nombre AS clase
     FROM tareas
     INNER JOIN clases ON tareas.clase_id = clases.id
     WHERE tareas.id = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $tarea_id);
mysqli_stmt_execute($stmt);
$consulta = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($consulta) === 0) {
    die("La tarea no existe.");
}

$tarea = mysqli_fetch_assoc($consulta);
$clase_id = (int) $tarea["clase_id"];

if (!usuario_puede_ver_clase($conexion, $clase_id, $estudiante_id, 4)) {
    die("No tienes permiso para entregar esta tarea.");
}

$verificar = mysqli_prepare($conexion, "SELECT * FROM entregas WHERE tarea_id = ? AND estudiante_id = ? LIMIT 1");
mysqli_stmt_bind_param($verificar, "ii", $tarea_id, $estudiante_id);
mysqli_stmt_execute($verificar);
$entregas = mysqli_stmt_get_result($verificar);
$entrega = mysqli_fetch_assoc($entregas);
$yaEntrego = $entrega !== null;

$mensaje = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && !$yaEntrego) {
    $comentario = trim($_POST["comentario"] ?? "");

    if (!isset($_FILES["archivo"]) || $_FILES["archivo"]["error"] !== UPLOAD_ERR_OK) {
        $error = "Selecciona un archivo.";
    } else {
        $nombreOriginal = $_FILES["archivo"]["name"];
        $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
        $permitidos = ["pdf", "doc", "docx", "ppt", "pptx", "xls", "xlsx", "jpg", "jpeg", "png", "zip"];

        if (!in_array($extension, $permitidos, true)) {
            $error = "Tipo de archivo no permitido.";
        } else {
            $nombreArchivo = time() . "_" . $estudiante_id . "_" . nombre_archivo_seguro($nombreOriginal);
            $ruta = "../Uploads/entregas/" . $nombreArchivo;

            if (move_uploaded_file($_FILES["archivo"]["tmp_name"], $ruta)) {
                $insert = mysqli_prepare(
                    $conexion,
                    "INSERT INTO entregas (tarea_id, estudiante_id, archivo, comentario) VALUES (?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($insert, "iiss", $tarea_id, $estudiante_id, $nombreArchivo, $comentario);
                mysqli_stmt_execute($insert);

                redirigir("entregar_tarea.php?id=" . $tarea_id . "&ok=1");
            } else {
                $error = "No se pudo subir el archivo.";
            }
        }
    }
}

if (isset($_GET["ok"])) {
    $mensaje = "Tu tarea fue entregada correctamente.";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Entregar tarea | TechEdu</title>
<link rel="stylesheet" href="../css/dashboard.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
</head>

<body class="pagina-formulario">
<main class="form-page">
    <a href="../docente/clase.php?id=<?php echo $clase_id; ?>" class="volver">
        <i class="fa-solid fa-arrow-left"></i> Volver a la clase
    </a>

    <h1><i class="fa-solid fa-upload"></i> <?php echo h($tarea["titulo"]); ?></h1>
    <p class="form-descripcion"><?php echo nl2br(h($tarea["descripcion"])); ?></p>
    <p><strong>Fecha límite:</strong> <?php echo $tarea["fecha_entrega"] ? date("d/m/Y", strtotime($tarea["fecha_entrega"])) : "Sin fecha"; ?></p>

    <?php if ($mensaje !== ""): ?>
        <div class="info-box"><?php echo h($mensaje); ?></div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="error-box"><?php echo h($error); ?></div>
    <?php endif; ?>

    <?php if ($yaEntrego): ?>
        <div class="form-card estado-entrega">
            <h3><i class="fa-solid fa-circle-check"></i> Ya entregaste esta tarea.</h3>
            <p>No puedes volver a entregarla. Archivo: <?php echo h($entrega["archivo"]); ?></p>
        </div>
    <?php else: ?>
        <form method="POST" enctype="multipart/form-data" class="form-card">
            <label>Archivo</label>
            <input type="file" name="archivo" required>

            <label>Comentario opcional</label>
            <textarea name="comentario" placeholder="Escribe un comentario para tu docente"></textarea>

            <button type="submit" class="btn-principal">
                <i class="fa-solid fa-paper-plane"></i> Entregar tarea
            </button>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
