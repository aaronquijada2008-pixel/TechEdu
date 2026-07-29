<?php
include("../includes/sesion.php");
include("../includes/permisos.php");
include("../includes/conexion.php");
require_once "../includes/funciones.php";

if (!isset($_GET["id"])) {
    die("Clase no encontrada.");
}

$clase_id = (int) $_GET["id"];
$usuario_id = (int) $_SESSION["id"];
$rol_id = (int) $_SESSION["rol_id"];

if (!usuario_puede_ver_clase($conexion, $clase_id, $usuario_id, $rol_id)) {
    die("No tienes permiso para ver esta clase.");
}

$stmtClase = mysqli_prepare($conexion, "SELECT * FROM clases WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmtClase, "i", $clase_id);
mysqli_stmt_execute($stmtClase);
$consultaClase = mysqli_stmt_get_result($stmtClase);

if (mysqli_num_rows($consultaClase) === 0) {
    die("La clase no existe.");
}

$clase = mysqli_fetch_assoc($consultaClase);

$consultaDocente = mysqli_prepare(
    $conexion,
    "SELECT nombre, apellido, correo FROM usuarios WHERE id = ? LIMIT 1"
);
mysqli_stmt_bind_param($consultaDocente, "i", $clase["docente_id"]);
mysqli_stmt_execute($consultaDocente);
$docente = mysqli_fetch_assoc(mysqli_stmt_get_result($consultaDocente));

$alumnos = mysqli_query($conexion, "
    SELECT usuarios.id, usuarios.nombre, usuarios.apellido, usuarios.correo
    FROM alumnos_clases
    INNER JOIN usuarios ON alumnos_clases.alumno_id = usuarios.id
    WHERE alumnos_clases.clase_id = $clase_id
    ORDER BY usuarios.nombre ASC, usuarios.apellido ASC
");

$totalAlumnos = mysqli_num_rows($alumnos);
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Personas | <?php echo h($clase["nombre"]); ?></title>
<link rel="stylesheet" href="../css/personas.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
</head>

<body>
<main class="contenedor">
    <div class="header">
        <a href="clase.php?id=<?php echo $clase_id; ?>" class="volver">
            <i class="fa-solid fa-arrow-left"></i> Volver a la clase
        </a>
        <h1><i class="fa-solid fa-users"></i> Personas</h1>
        <p><?php echo h($clase["nombre"]); ?></p>
    </div>

    <section class="card">
        <h2><i class="fa-solid fa-chalkboard-user"></i> Docente</h2>
        <div class="persona">
            <div class="avatar"><i class="fa-solid fa-chalkboard-user"></i></div>
            <div>
                <h3><?php echo h(($docente["nombre"] ?? "") . " " . ($docente["apellido"] ?? "")); ?></h3>
                <p><?php echo h($docente["correo"] ?? ""); ?></p>
            </div>
        </div>
    </section>

    <section class="card">
        <h2><i class="fa-solid fa-user-graduate"></i> Estudiantes (<?php echo $totalAlumnos; ?>)</h2>

        <?php if ($totalAlumnos > 0): ?>
            <?php while ($alumno = mysqli_fetch_assoc($alumnos)): ?>
                <div class="persona">
                    <div class="avatar alumno"><?php echo h(strtoupper(substr($alumno["nombre"], 0, 1))); ?></div>
                    <div>
                        <h3><?php echo h($alumno["nombre"] . " " . $alumno["apellido"]); ?></h3>
                        <p><?php echo h($alumno["correo"]); ?></p>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="vacio">
                <h3>No hay estudiantes inscritos.</h3>
                <p>Comparte el código de la clase para que puedan unirse.</p>
            </div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
