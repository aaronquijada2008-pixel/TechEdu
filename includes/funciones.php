<?php

function h($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

function ruta_login(): string
{
    $script = str_replace("\\", "/", $_SERVER["SCRIPT_NAME"] ?? "");
    $directorio = trim(dirname($script), "/");

    return $directorio !== "" && $directorio !== "." ? "../login.php" : "login.php";
}

function redirigir(string $url): void
{
    header("Location: " . $url);
    exit();
}

function nombre_rol(int $rol_id): string
{
    return match ($rol_id) {
        1 => "Administrador",
        2 => "Director",
        3 => "Docente",
        4 => "Estudiante",
        5 => "Padre",
        default => "Usuario",
    };
}

function usuario_puede_ver_clase(mysqli $conexion, int $clase_id, int $usuario_id, int $rol_id): bool
{
    if ($rol_id === 1) {
        return true;
    }

    if ($rol_id === 3) {
        $stmt = mysqli_prepare($conexion, "SELECT id FROM clases WHERE id = ? AND docente_id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "ii", $clase_id, $usuario_id);
    } elseif ($rol_id === 4) {
        $stmt = mysqli_prepare($conexion, "SELECT id FROM alumnos_clases WHERE clase_id = ? AND alumno_id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "ii", $clase_id, $usuario_id);
    } else {
        return false;
    }

    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);

    return mysqli_num_rows($resultado) > 0;
}

function usuario_puede_administrar_clase(mysqli $conexion, int $clase_id, int $usuario_id, int $rol_id): bool
{
    if ($rol_id === 1) {
        return true;
    }

    if ($rol_id !== 3) {
        return false;
    }

    $stmt = mysqli_prepare($conexion, "SELECT id FROM clases WHERE id = ? AND docente_id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "ii", $clase_id, $usuario_id);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);

    return mysqli_num_rows($resultado) > 0;
}

function nombre_archivo_seguro(string $nombre): string
{
    $nombre = basename($nombre);
    $nombre = preg_replace("/[^a-zA-Z0-9._-]/", "_", $nombre);

    return trim($nombre, "._") ?: "archivo";
}

function icono_archivo(string $extension): string
{
    return match (strtolower($extension)) {
        "pdf" => "fa-file-pdf",
        "doc", "docx" => "fa-file-word",
        "ppt", "pptx" => "fa-file-powerpoint",
        "xls", "xlsx" => "fa-file-excel",
        "jpg", "jpeg", "png", "gif", "webp" => "fa-file-image",
        default => "fa-file-lines",
    };
}

function icono_clase_html(?string $icono): string
{
    $icono = trim((string) $icono);

    if ($icono === "") {
        return '<i class="fa-solid fa-book-open"></i>';
    }

    if (str_starts_with($icono, "fa-")) {
        return '<i class="fa-solid ' . h($icono) . '"></i>';
    }

    return h($icono);
}

?>
