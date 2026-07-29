<?php
include("includes/conexion.php");
require_once "includes/funciones.php";

$error = "";
$exito = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $apellido = trim($_POST["apellido"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $password = $_POST["password"] ?? "";
    $rol_id = (int) ($_POST["rol_id"] ?? 0);

    if ($rol_id !== 3 && $rol_id !== 4) {
        $error = "Rol inválido.";
    } elseif (strlen($password) < 6) {
        $error = "La contraseña debe tener al menos 6 caracteres.";
    } else {
        $stmt = mysqli_prepare($conexion, "SELECT id FROM usuarios WHERE correo = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $correo);
        mysqli_stmt_execute($stmt);
        $verificar = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($verificar) > 0) {
            $error = "Este correo ya está registrado.";
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $insert = mysqli_prepare(
                $conexion,
                "INSERT INTO usuarios (nombre, apellido, correo, password, rol_id) VALUES (?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($insert, "ssssi", $nombre, $apellido, $correo, $passwordHash, $rol_id);

            if (mysqli_stmt_execute($insert)) {
                $exito = "Cuenta creada correctamente. Ya puedes iniciar sesión.";
            } else {
                $error = "Error al crear la cuenta.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Registro | TechEdu</title>
<link rel="stylesheet" href="css/auth.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>
<div class="contenedor">
    <div class="lado-imagen">
        <img src="img/logo.png" alt="Logo TechEdu">
        <h1>Únete a TechEdu</h1>
        <p>Crea tu cuenta y comienza a aprender.</p>
    </div>

    <div class="lado-formulario">
        <form method="POST">
            <h2>Crear cuenta</h2>

            <?php if ($error !== ""): ?>
                <div class="error"><?php echo h($error); ?></div>
            <?php endif; ?>

            <?php if ($exito !== ""): ?>
                <div class="exito"><?php echo h($exito); ?></div>
            <?php endif; ?>

            <input type="text" name="nombre" placeholder="Nombre" required>
            <input type="text" name="apellido" placeholder="Apellido" required>
            <input type="email" name="correo" placeholder="Correo electrónico" required>
            <input type="password" name="password" placeholder="Contraseña" minlength="6" required>

            <select name="rol_id" required>
                <option value="">Selecciona tu rol</option>
                <option value="3">Docente</option>
                <option value="4">Estudiante</option>
            </select>

            <button type="submit">Crear cuenta</button>

            <p class="enlace">
                ¿Ya tienes cuenta?
                <a href="login.php">Iniciar sesión</a>
            </p>
        </form>
    </div>
</div>
</body>
</html>
