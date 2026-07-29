<?php
require_once "includes/session_config.php";
session_start();
include("includes/conexion.php");
require_once "includes/funciones.php";

if (isset($_SESSION["id"])) {
    redirigir("dashboard.php");
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $correo = trim($_POST["correo"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = mysqli_prepare($conexion, "SELECT * FROM usuarios WHERE correo = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $correo);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($resultado) === 1) {
        $usuario = mysqli_fetch_assoc($resultado);
        $hash = $usuario["password"];
        $passwordCorrecta = password_verify($password, $hash) || hash_equals($hash, $password);

        if ($passwordCorrecta) {
            if (!password_get_info($hash)["algo"]) {
                $nuevoHash = password_hash($password, PASSWORD_DEFAULT);
                $update = mysqli_prepare($conexion, "UPDATE usuarios SET password = ? WHERE id = ?");
                mysqli_stmt_bind_param($update, "si", $nuevoHash, $usuario["id"]);
                mysqli_stmt_execute($update);
            }

            session_regenerate_id(true);
            $_SESSION["id"] = (int) $usuario["id"];
            $_SESSION["nombre"] = $usuario["nombre"];
            $_SESSION["correo"] = $usuario["correo"];
            $_SESSION["rol_id"] = (int) $usuario["rol_id"];

            redirigir("dashboard.php");
        }
    }

    $error = "Correo o contraseña incorrectos.";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Iniciar Sesión | TechEdu</title>
<link rel="stylesheet" href="css/login.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body>
<div class="contenedor">
    <div class="lado-izquierdo">
        <h1>Bienvenido a TechEdu</h1>
        <p>Administra tus clases, tareas, materiales y calificaciones desde cualquier lugar.</p>
        <img src="img/logo.png" alt="Logo TechEdu">
    </div>

    <div class="login-container">
        <h2>Iniciar Sesión</h2>

        <form method="POST" autocomplete="on">
            <div class="input-group">
                <i class="fa-solid fa-envelope"></i>
                <input type="email" name="correo" placeholder="Correo" required>
            </div>

            <div class="input-group">
                <i class="fa-solid fa-lock"></i>
                <input type="password" name="password" placeholder="Contraseña" required>
            </div>

            <button type="submit">Ingresar</button>
        </form>

        <p class="enlace-registro">
            ¿No tienes una cuenta?
            <a href="registro.php">Regístrate aquí</a>
        </p>

        <?php if ($error !== ""): ?>
            <p class="error"><?php echo h($error); ?></p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
