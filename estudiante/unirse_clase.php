<?php
include("../includes/sesion.php");
include("../includes/permisos.php");
include("../includes/conexion.php");
require_once "../includes/funciones.php";

soloEstudiante();

$mensaje = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $codigo = strtoupper(trim($_POST["codigo"] ?? ""));

    $stmt = mysqli_prepare($conexion, "SELECT * FROM clases WHERE codigo = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $codigo);
    mysqli_stmt_execute($stmt);
    $buscar = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($buscar) > 0) {
        $clase = mysqli_fetch_assoc($buscar);
        $alumno_id = (int) $_SESSION["id"];
        $clase_id = (int) $clase["id"];

        $verificar = mysqli_prepare($conexion, "SELECT id FROM alumnos_clases WHERE alumno_id = ? AND clase_id = ? LIMIT 1");
        mysqli_stmt_bind_param($verificar, "ii", $alumno_id, $clase_id);
        mysqli_stmt_execute($verificar);
        $existe = mysqli_stmt_get_result($verificar);

        if (mysqli_num_rows($existe) === 0) {
            $insert = mysqli_prepare($conexion, "INSERT INTO alumnos_clases (alumno_id, clase_id) VALUES (?, ?)");
            mysqli_stmt_bind_param($insert, "ii", $alumno_id, $clase_id);
            mysqli_stmt_execute($insert);
            redirigir("../docente/clase.php?id=" . $clase_id);
        } else {
            $mensaje = "Ya perteneces a esta clase.";
        }
    } else {
        $error = "El código ingresado no existe.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Unirse a una clase | TechEdu</title>
<link rel="stylesheet" href="../css/dashboard.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
</head>

<body class="pagina-formulario">
<main class="form-page">
    <a href="../dashboard.php" class="volver"><i class="fa-solid fa-arrow-left"></i> Volver</a>
    <h1><i class="fa-solid fa-key"></i> Unirse a una clase</h1>

    <form method="POST" class="form-card">
        <label>Código de clase</label>
        <input type="text" name="codigo" placeholder="Ej. A1B2C3" maxlength="10" required>
        <button type="submit" class="btn-principal">
            <i class="fa-solid fa-right-to-bracket"></i> Unirse
        </button>
    </form>

    <?php if ($mensaje !== ""): ?>
        <div class="info-box"><?php echo h($mensaje); ?></div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="error-box"><?php echo h($error); ?></div>
    <?php endif; ?>
</main>
</body>
</html>
