<?php
include("../includes/sesion.php");
include("../includes/permisos.php");
include("../includes/conexion.php");
require_once "../includes/funciones.php";

soloDocente();

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $color = $_POST["color"] ?? "#1D7BFF";
    $icono = $_POST["icono"] ?? "fa-book-open";
    $docente_id = (int) $_SESSION["id"];

    do {
        $codigo = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        $stmt = mysqli_prepare($conexion, "SELECT id FROM clases WHERE codigo = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $codigo);
        mysqli_stmt_execute($stmt);
        $verificar = mysqli_stmt_get_result($stmt);
    } while (mysqli_num_rows($verificar) > 0);

    $imagen = "";

    if (isset($_FILES["imagen"]) && $_FILES["imagen"]["error"] === UPLOAD_ERR_OK) {
        $extension = strtolower(pathinfo($_FILES["imagen"]["name"], PATHINFO_EXTENSION));
        $permitidos = ["jpg", "jpeg", "png", "gif", "webp"];

        if (!in_array($extension, $permitidos, true)) {
            $error = "La portada debe ser una imagen válida.";
        } else {
            $imagen = time() . "_" . nombre_archivo_seguro($_FILES["imagen"]["name"]);
            move_uploaded_file($_FILES["imagen"]["tmp_name"], "../Uploads/portadas/" . $imagen);
        }
    }

    if ($error === "") {
        $stmt = mysqli_prepare(
            $conexion,
            "INSERT INTO clases (nombre, codigo, descripcion, docente_id, color, icono, imagen) VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "sssisss", $nombre, $codigo, $descripcion, $docente_id, $color, $icono, $imagen);
        mysqli_stmt_execute($stmt);

        redirigir("../dashboard.php");
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Crear Clase | TechEdu</title>
<link rel="stylesheet" href="../css/dashboard.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
</head>

<body class="pagina-formulario">
<main class="form-page form-page-wide">
    <a href="../dashboard.php" class="volver"><i class="fa-solid fa-arrow-left"></i> Volver al dashboard</a>

    <section class="page-hero compact-hero">
        <div class="hero-icon"><i class="fa-solid fa-layer-group"></i></div>
        <div>
            <span class="eyebrow">Nueva clase</span>
            <h1>Crear clase</h1>
            <p>Define la información, apariencia y portada que verán tus estudiantes.</p>
        </div>
    </section>

    <?php if ($error !== ""): ?>
        <div class="error-box"><?php echo h($error); ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="form-card polished-form">
        <div class="form-section">
            <div class="section-title">
                <i class="fa-solid fa-pen-to-square"></i>
                <div>
                    <h2>Información básica</h2>
                    <p>Nombre y descripción de la clase.</p>
                </div>
            </div>

            <label>Nombre</label>
            <input type="text" name="nombre" placeholder="Ej. Matemática 10mo A" required>

            <label>Descripción</label>
            <textarea name="descripcion" placeholder="Resume el propósito de la clase"></textarea>
        </div>

        <div class="form-section">
            <div class="section-title">
                <i class="fa-solid fa-palette"></i>
                <div>
                    <h2>Apariencia</h2>
                    <p>Personaliza cómo se verá en el dashboard.</p>
                </div>
            </div>

            <div class="form-grid">
                <div>
                    <label>Color</label>
                    <input type="color" name="color" value="#1D7BFF">
                </div>

                <div>
                    <label>Ícono</label>
                    <select name="icono">
                        <option value="fa-book-open">Libro</option>
                        <option value="fa-calculator">Matemática</option>
                        <option value="fa-flask">Ciencias</option>
                        <option value="fa-earth-americas">Sociales</option>
                        <option value="fa-laptop-code">Tecnología</option>
                        <option value="fa-palette">Arte</option>
                        <option value="fa-music">Música</option>
                    </select>
                </div>
            </div>

            <label>Imagen de portada</label>
            <label class="file-drop">
                <input type="file" name="imagen" accept="image/*">
                <i class="fa-solid fa-image"></i>
                <span>Seleccionar portada</span>
            </label>
        </div>

        <div class="form-actions">
            <a href="../dashboard.php" class="btn-secundario"><i class="fa-solid fa-xmark"></i> Cancelar</a>
            <button type="submit" class="btn-principal">
                <i class="fa-solid fa-check"></i> Crear clase
            </button>
        </div>
    </form>
</main>
</body>
</html>
