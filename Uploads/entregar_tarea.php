<?php
$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
header("Location: ../estudiante/entregar_tarea.php?id=" . $id);
exit();
?>
