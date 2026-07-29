<?php
include("../includes/sesion.php");
include("../includes/permisos.php");
include("../includes/conexion.php");
require_once "../includes/funciones.php";

if (!isset($_GET["id"])) {
    die("Tarea no encontrada.");
}

$tarea_id = (int) $_GET["id"];
$usuario_id = (int) $_SESSION["id"];
$rol_id = (int) $_SESSION["rol_id"];

$stmt = mysqli_prepare(
    $conexion,
    "SELECT tareas.*, clases.docente_id, clases.nombre AS nombre_clase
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

if (!usuario_puede_administrar_clase($conexion, $clase_id, $usuario_id, $rol_id)) {
    die("No tienes permiso para ver esta tarea.");
}

$mensaje = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "calificar") {
    $estudiante_id = (int) ($_POST["estudiante_id"] ?? 0);
    $notaTexto = trim($_POST["nota"] ?? "");
    $comentario = trim($_POST["comentario"] ?? "");

    if ($notaTexto === "" || !is_numeric($notaTexto)) {
        $error = "Ingresa una nota válida.";
    } else {
        $nota = (float) $notaTexto;

        if ($nota < 0 || $nota > 10) {
            $error = "La nota debe estar entre 0 y 10.";
        } else {
            $validar = mysqli_prepare(
                $conexion,
                "SELECT id FROM alumnos_clases WHERE clase_id = ? AND alumno_id = ? LIMIT 1"
            );
            mysqli_stmt_bind_param($validar, "ii", $clase_id, $estudiante_id);
            mysqli_stmt_execute($validar);
            $alumnoExiste = mysqli_stmt_get_result($validar);

            if (mysqli_num_rows($alumnoExiste) === 0) {
                $error = "El estudiante no pertenece a esta clase.";
            } else {
                $stmtNota = mysqli_prepare(
                    $conexion,
                    "INSERT INTO calificaciones (tarea_id, estudiante_id, nota, comentario)
                     VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE nota = VALUES(nota), comentario = VALUES(comentario)"
                );
                mysqli_stmt_bind_param($stmtNota, "iids", $tarea_id, $estudiante_id, $nota, $comentario);
                mysqli_stmt_execute($stmtNota);
                $mensaje = "Calificación guardada.";
            }
        }
    }
}

$alumnos = mysqli_query($conexion, "
    SELECT usuarios.id, usuarios.nombre, usuarios.apellido, usuarios.correo,
           entregas.archivo, entregas.fecha_entrega AS fecha_entrega_real,
           entregas.comentario AS comentario_entrega,
           calificaciones.nota, calificaciones.comentario AS comentario_nota
    FROM alumnos_clases
    INNER JOIN usuarios ON alumnos_clases.alumno_id = usuarios.id
    LEFT JOIN entregas
        ON entregas.tarea_id = $tarea_id
        AND entregas.estudiante_id = usuarios.id
    LEFT JOIN calificaciones
        ON calificaciones.tarea_id = $tarea_id
        AND calificaciones.estudiante_id = usuarios.id
    WHERE alumnos_clases.clase_id = $clase_id
    ORDER BY usuarios.nombre ASC, usuarios.apellido ASC
");
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo h($tarea["titulo"]); ?> | TechEdu</title>
<link rel="stylesheet" href="../css/ver_tarea.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
</head>

<body>
<main class="contenedor">
    <a href="clase.php?id=<?php echo $clase_id; ?>" class="volver">
        <i class="fa-solid fa-arrow-left"></i> Volver a la clase
    </a>

    <header class="tarea-header">
        <div>
            <h1><?php echo h($tarea["titulo"]); ?></h1>
            <p><?php echo nl2br(h($tarea["descripcion"])); ?></p>
        </div>
        <div class="fecha-limite">
            <strong><?php echo $tarea["fecha_entrega"] ? date("d/m/Y", strtotime($tarea["fecha_entrega"])) : "Sin fecha"; ?></strong>
            <span>Fecha límite</span>
        </div>
    </header>

    <?php if ($mensaje !== ""): ?>
        <div class="alerta exito"><?php echo h($mensaje); ?></div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="alerta error"><?php echo h($error); ?></div>
    <?php endif; ?>

    <h2>Entregas de estudiantes</h2>

    <?php if (mysqli_num_rows($alumnos) > 0): ?>
        <?php while ($alumno = mysqli_fetch_assoc($alumnos)): ?>
            <article class="alumno-card">
                <div class="alumno-info">
                    <div class="avatar"><?php echo h(strtoupper(substr($alumno["nombre"], 0, 1))); ?></div>
                    <div>
                        <strong><?php echo h($alumno["nombre"] . " " . $alumno["apellido"]); ?></strong>
                        <p><?php echo h($alumno["correo"]); ?></p>

                        <?php if ($alumno["archivo"]): ?>
                            <span class="entregado"><i class="fa-solid fa-circle-check"></i> Entregado</span>
                            <small><?php echo h($alumno["fecha_entrega_real"]); ?></small>
                            <?php if ($alumno["comentario_entrega"]): ?>
                                <p class="comentario">Comentario: <?php echo h($alumno["comentario_entrega"]); ?></p>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="no-entregado"><i class="fa-solid fa-circle-xmark"></i> Sin entregar</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="acciones-entrega">
                    <?php if ($alumno["archivo"]): ?>
                        <a href="../Uploads/entregas/<?php echo h($alumno["archivo"]); ?>" download>
                            <i class="fa-solid fa-download"></i> Descargar
                        </a>
                    <?php endif; ?>

                    <form method="POST" class="form-nota">
                        <input type="hidden" name="accion" value="calificar">
                        <input type="hidden" name="estudiante_id" value="<?php echo (int) $alumno["id"]; ?>">
                        <input type="number" name="nota" min="0" max="10" step="0.01" placeholder="Nota" value="<?php echo h($alumno["nota"] ?? ""); ?>">
                        <input type="text" name="comentario" placeholder="Comentario" value="<?php echo h($alumno["comentario_nota"] ?? ""); ?>">
                        <button type="submit"><i class="fa-solid fa-check"></i> Guardar</button>
                    </form>
                </div>
            </article>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="vacio">No hay estudiantes inscritos en esta clase.</div>
    <?php endif; ?>
</main>
</body>
</html>
