<?php

require_once __DIR__ . "/session_config.php";

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/funciones.php";

if (!isset($_SESSION["id"])) {
    redirigir(ruta_login());
}

$id_usuario = (int) $_SESSION["id"];
$nombre_usuario = $_SESSION["nombre"];
$correo_usuario = $_SESSION["correo"];
$rol_usuario = (int) $_SESSION["rol_id"];
$nombre_rol = nombre_rol($rol_usuario);

?>
