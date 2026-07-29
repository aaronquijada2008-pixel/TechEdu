<?php

require_once __DIR__ . "/funciones.php";

if (!isset($_SESSION["rol_id"])) {
    redirigir(ruta_login());
}

function soloAdmin(): void
{
    if ((int) $_SESSION["rol_id"] !== 1) {
        die("No tienes permiso para acceder aquí.");
    }
}

function soloDocente(): void
{
    if ((int) $_SESSION["rol_id"] !== 1 && (int) $_SESSION["rol_id"] !== 3) {
        die("No tienes permiso para acceder aquí.");
    }
}

function soloEstudiante(): void
{
    if ((int) $_SESSION["rol_id"] !== 4) {
        die("No tienes permiso para acceder aquí.");
    }
}

?>
