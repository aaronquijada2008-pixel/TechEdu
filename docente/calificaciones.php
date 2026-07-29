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
    die("No tienes permiso para administrar calificaciones.");
}

$claseQ = mysqli_prepare($conexion, "SELECT * FROM clases WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($claseQ, "i", $clase_id);
mysqli_stmt_execute($claseQ);
$clase = mysqli_fetch_assoc(mysqli_stmt_get_result($claseQ));

if (!$clase) {
    die("La clase no existe.");
}

$mensaje = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tarea_id = (int) ($_POST["tarea_id"] ?? 0);
    $estudiante_id = (int) ($_POST["estudiante_id"] ?? 0);
    $notaTexto = trim($_POST["nota"] ?? "");

    if ($notaTexto === "" || !is_numeric($notaTexto)) {
        $error = "Ingresa una nota válida.";
    } else {
        $nota = (float) $notaTexto;

        if ($nota < 0 || $nota > 10) {
            $error = "La nota debe estar entre 0 y 10.";
        } else {
            $validar = mysqli_query(
                $conexion,
                "SELECT tareas.id AS tarea_id, alumnos_clases.id AS alumno_clase_id
                 FROM tareas
                 INNER JOIN alumnos_clases ON alumnos_clases.clase_id = tareas.clase_id
                 WHERE tareas.id = $tarea_id
                 AND tareas.clase_id = $clase_id
                 AND alumnos_clases.alumno_id = $estudiante_id
                 LIMIT 1"
            );

            if (mysqli_num_rows($validar) === 0) {
                $error = "La tarea o el estudiante no pertenecen a esta clase.";
            } else {
                $stmtNota = mysqli_prepare(
                    $conexion,
                    "INSERT INTO calificaciones (tarea_id, estudiante_id, nota)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE nota = VALUES(nota)"
                );
                mysqli_stmt_bind_param($stmtNota, "iid", $tarea_id, $estudiante_id, $nota);
                mysqli_stmt_execute($stmtNota);
                $mensaje = "Calificación guardada.";
            }
        }
    }
}

$tareas = mysqli_query($conexion, "SELECT * FROM tareas WHERE clase_id = $clase_id ORDER BY fecha_entrega ASC, id ASC");
$alumnos = mysqli_query($conexion, "
    SELECT usuarios.id, usuarios.nombre, usuarios.apellido
    FROM alumnos_clases
    INNER JOIN usuarios ON alumnos_clases.alumno_id = usuarios.id
    WHERE alumnos_clases.clase_id = $clase_id
    ORDER BY usuarios.nombre ASC
");

$listaTareas = [];
while ($tarea = mysqli_fetch_assoc($tareas)) {
    $listaTareas[] = $tarea;
}

$listaAlumnos = [];
while ($alumno = mysqli_fetch_assoc($alumnos)) {
    $listaAlumnos[] = $alumno;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Calificaciones | TechEdu</title>
<link rel="stylesheet" href="../css/ver_tarea.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
</head>

<body>
<main class="contenedor ancho">
    <a href="clase.php?id=<?php echo $clase_id; ?>" class="volver">
        <i class="fa-solid fa-arrow-left"></i> Volver a la clase
    </a>

    <header class="tarea-header">
        <div>
            <h1><i class="fa-solid fa-chart-column"></i> Calificaciones</h1>
            <p><?php echo h($clase["nombre"]); ?></p>
        </div>
    </header>

    <?php if ($mensaje !== ""): ?>
        <div class="alerta exito"><?php echo h($mensaje); ?></div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="alerta error"><?php echo h($error); ?></div>
    <?php endif; ?>

    <?php if (count($listaTareas) === 0 || count($listaAlumnos) === 0): ?>
        <div class="vacio">Necesitas al menos una tarea y un estudiante inscrito para calificar.</div>
    <?php else: ?>
        <div class="tabla-calificaciones">
            <table>
                <thead>
                    <tr>
                        <th>Estudiante</th>
                        <?php foreach ($listaTareas as $tarea): ?>
                            <th><?php echo h($tarea["titulo"]); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($listaAlumnos as $alumno): ?>
                        <tr>
                            <td><?php echo h($alumno["nombre"] . " " . $alumno["apellido"]); ?></td>
                            <?php foreach ($listaTareas as $tarea): ?>
                                <?php
                                $tid = (int) $tarea["id"];
                                $eid = (int) $alumno["id"];
                                $notaQ = mysqli_query($conexion, "SELECT nota FROM calificaciones WHERE tarea_id = $tid AND estudiante_id = $eid LIMIT 1");
                                $nota = mysqli_fetch_assoc($notaQ);
                                ?>
                                <td>
                                    <form method="POST" class="nota-compacta">
                                        <input type="hidden" name="tarea_id" value="<?php echo $tid; ?>">
                                        <input type="hidden" name="estudiante_id" value="<?php echo $eid; ?>">
                                        <input type="number" name="nota" min="0" max="10" step="0.01" value="<?php echo h($nota["nota"] ?? ""); ?>" placeholder="Pendiente">
                                        <button type="submit" aria-label="Guardar calificación"><i class="fa-solid fa-check"></i></button>
                                    </form>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
