<?php
require_once __DIR__ . "/session_config.php";
session_start();
$_SESSION = [];
session_destroy();

header("Location: ../login.php");
exit();
?>
