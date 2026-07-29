<?php

$servidor = "localhost";
$usuario = "root";
$password = "";
$bd = "techedu";

$conexion = mysqli_connect($servidor, $usuario, $password, $bd);

if (!$conexion) {
    die("Error de conexión: " . mysqli_connect_error());
}

mysqli_set_charset($conexion, "utf8mb4");

function ejecutar_migraciones(mysqli $conexion): void
{
    mysqli_query($conexion, "
        CREATE TABLE IF NOT EXISTS materiales (
            id INT AUTO_INCREMENT PRIMARY KEY,
            clase_id INT NOT NULL,
            docente_id INT NOT NULL,
            titulo VARCHAR(180) NOT NULL,
            descripcion TEXT NULL,
            archivo VARCHAR(255) NOT NULL,
            tipo VARCHAR(20) NOT NULL,
            fecha_subida TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (clase_id),
            INDEX (docente_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    mysqli_query($conexion, "
        CREATE TABLE IF NOT EXISTS calificaciones (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tarea_id INT NOT NULL,
            estudiante_id INT NOT NULL,
            nota DECIMAL(4,2) NULL,
            comentario TEXT NULL,
            fecha_calificacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unica_calificacion (tarea_id, estudiante_id),
            INDEX (estudiante_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $uploads = [
        __DIR__ . "/../Uploads",
        __DIR__ . "/../Uploads/portadas",
        __DIR__ . "/../Uploads/entregas",
        __DIR__ . "/../Uploads/materiales",
    ];

    foreach ($uploads as $directorio) {
        if (!is_dir($directorio)) {
            mkdir($directorio, 0777, true);
        }
    }
}

ejecutar_migraciones($conexion);

?>
