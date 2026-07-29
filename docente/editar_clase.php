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
    die("No tienes permiso para editar esta clase.");
}

$stmt = mysqli_prepare($conexion, "SELECT * FROM clases WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $clase_id);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($resultado) === 0) {
    die("La clase no existe.");
}

$clase = mysqli_fetch_assoc($resultado);
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $color = $_POST["color"] ?? "#1D7BFF";
    $icono = $_POST["icono"] ?? "📘";
    $imagen = $clase["imagen"] ?? "";

    if ($nombre === "") {
        $error = "El nombre es obligatorio.";
    } else {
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
            $update = mysqli_prepare(
                $conexion,
                "UPDATE clases SET nombre = ?, descripcion = ?, color = ?, icono = ?, imagen = ? WHERE id = ?"
            );
            mysqli_stmt_bind_param($update, "sssssi", $nombre, $descripcion, $color, $icono, $imagen, $clase_id);
            mysqli_stmt_execute($update);
            redirigir("clase.php?id=" . $clase_id);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Editar clase | TechEdu</title>
<link rel="stylesheet" href="../css/dashboard.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
</head>

<body class="pagina-formulario">
<main class="form-page">
    <a href="clase.php?id=<?php echo $clase_id; ?>" class="volver">
        <i class="fa-solid fa-arrow-left"></i> Volver a la clase
    </a>

    <h1><i class="fa-solid fa-pen"></i> Editar clase</h1>

    <?php if ($error !== ""): ?>
        <div class="error-box"><?php echo h($error); ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="form-card">
        <label>Nombre</label>
        <input type="text" name="nombre" value="<?php echo h($clase["nombre"]); ?>" required>

        <label>Descripción</label>
        <textarea name="descripcion"><?php echo h($clase["descripcion"]); ?></textarea>

        <div class="form-grid">
            <div>
                <label>Color</label>
                <input type="color" name="color" value="<?php echo h($clase["color"] ?: "#1D7BFF"); ?>">
            </div>
            <div>
                <label>Ícono</label>
                <select name="icono">
                    <?php foreach (["📘", "📐", "🧪", "🌎", "💻", "🎨", "🎵"] as $icono): ?>
                        <option <?php echo $clase["icono"] === $icono ? "selected" : ""; ?>><?php echo h($icono); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <label>Nueva imagen de portada</label>
        <input type="file" name="imagen" accept="image/*">

        <button type="submit" class="btn-principal">
            <i class="fa-solid fa-save"></i> Guardar cambios
        </button>
    </form>
</main>
</body>
</html>
