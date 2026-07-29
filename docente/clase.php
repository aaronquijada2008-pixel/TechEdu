<?php
include("../includes/sesion.php");
include("../includes/conexion.php");
require_once "../includes/funciones.php";

if (!isset($_GET["id"])) {
    redirigir("../dashboard.php");
}

$id = (int) $_GET["id"];
$rol = (int) $_SESSION["rol_id"];
$usuario = (int) $_SESSION["id"];

if (!usuario_puede_ver_clase($conexion, $id, $usuario, $rol)) {
    die("No tienes permiso para acceder a esta clase.");
}

$stmtClase = mysqli_prepare($conexion, "SELECT * FROM clases WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmtClase, "i", $id);
mysqli_stmt_execute($stmtClase);
$consulta = mysqli_stmt_get_result($stmtClase);

if (mysqli_num_rows($consulta) === 0) {
    die("La clase no existe.");
}

$clase = mysqli_fetch_assoc($consulta);
$esAdmin = $rol === 1;
$esDocente = $rol === 3;
$esEstudiante = $rol === 4;
$puedeAdministrar = usuario_puede_administrar_clase($conexion, $id, $usuario, $rol);
$mensaje = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "subir_material" && $puedeAdministrar) {
    $titulo = trim($_POST["titulo"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");

    if ($titulo === "") {
        $error = "Escribe un título para el material.";
    } elseif (!isset($_FILES["archivo"]) || $_FILES["archivo"]["error"] !== UPLOAD_ERR_OK) {
        $error = "Selecciona un archivo válido.";
    } else {
        $original = $_FILES["archivo"]["name"];
        $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $permitidos = ["pdf", "doc", "docx", "ppt", "pptx"];

        if (!in_array($extension, $permitidos, true)) {
            $error = "Solo se permiten PDF, Word o PowerPoint.";
        } else {
            $nombreArchivo = time() . "_" . $id . "_" . nombre_archivo_seguro($original);
            $destino = "../Uploads/materiales/" . $nombreArchivo;

            if (move_uploaded_file($_FILES["archivo"]["tmp_name"], $destino)) {
                $stmt = mysqli_prepare(
                    $conexion,
                    "INSERT INTO materiales (clase_id, docente_id, titulo, descripcion, archivo, tipo) VALUES (?, ?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param($stmt, "iissss", $id, $usuario, $titulo, $descripcion, $nombreArchivo, $extension);
                mysqli_stmt_execute($stmt);
                redirigir("clase.php?id=" . $id . "&material=ok");
            } else {
                $error = "No se pudo subir el archivo.";
            }
        }
    }
}

if (isset($_GET["material"])) {
    $mensaje = "Material publicado correctamente.";
}

$tareas = mysqli_query($conexion, "
    SELECT *
    FROM tareas
    WHERE clase_id = $id
    ORDER BY fecha_entrega ASC, id DESC
");

$total_tareas = mysqli_num_rows($tareas);

$consulta_alumnos = mysqli_query($conexion, "
    SELECT COUNT(id) AS total
    FROM alumnos_clases
    WHERE clase_id = $id
");
$total_alumnos = (int) mysqli_fetch_assoc($consulta_alumnos)["total"];

$materiales = mysqli_query($conexion, "
    SELECT *
    FROM materiales
    WHERE clase_id = $id
    ORDER BY fecha_subida DESC
");

if ($esEstudiante) {
    $mis_calificaciones = mysqli_query($conexion, "
        SELECT tareas.titulo, calificaciones.nota
        FROM tareas
        LEFT JOIN calificaciones
            ON calificaciones.tarea_id = tareas.id
            AND calificaciones.estudiante_id = $usuario
        WHERE tareas.clase_id = $id
        ORDER BY tareas.fecha_entrega ASC, tareas.id ASC
    ");
}

$imagen = trim((string) ($clase["imagen"] ?? ""));
$color = $clase["color"] ?: "#1D7BFF";
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo h($clase["nombre"]); ?> | TechEdu</title>
<link rel="stylesheet" href="../css/clase.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>
<aside class="sidebar">
    <div class="logo"><h2>Tech<span>Edu</span></h2></div>

    <div class="usuario">
        <div class="avatar"><?php echo h(strtoupper(substr($_SESSION["nombre"], 0, 1))); ?></div>
        <div>
            <h3><?php echo h($_SESSION["nombre"]); ?></h3>
            <p><?php echo h(nombre_rol($rol)); ?></p>
        </div>
    </div>

    <ul>
        <li><a href="../dashboard.php"><i class="fa-solid fa-house"></i> Inicio</a></li>
        <li class="activo"><i class="fa-solid fa-book-open"></i> Clase</li>
        <li><a href="#tareas"><i class="fa-solid fa-clipboard-list"></i> <?php echo $esEstudiante ? "Mis tareas" : "Tareas"; ?></a></li>
        <li><a href="#materiales"><i class="fa-solid fa-folder-open"></i> Materiales</a></li>
        <li><a href="personas.php?id=<?php echo $id; ?>"><i class="fa-solid fa-users"></i> Personas</a></li>
        <li><a href="<?php echo $puedeAdministrar ? "calificaciones.php?id=" . $id : "#calificaciones"; ?>"><i class="fa-solid fa-chart-column"></i> <?php echo $esEstudiante ? "Mis notas" : "Calificaciones"; ?></a></li>
        <?php if ($puedeAdministrar): ?>
            <li><a href="editar_clase.php?id=<?php echo $id; ?>"><i class="fa-solid fa-gear"></i> Editar clase</a></li>
        <?php endif; ?>
        <li><a href="../logout.php"><i class="fa-solid fa-right-from-bracket"></i> Cerrar sesión</a></li>
    </ul>

    <div class="tema">
        <button id="tema-btn" type="button"><i class="fa-solid fa-moon"></i> Modo oscuro</button>
    </div>
</aside>

<main class="contenido">
    <section
        class="banner"
        style="<?php echo $imagen !== "" ? "background-image:linear-gradient(135deg,rgba(5,20,45,.70),rgba(13,110,253,.60)),url('../Uploads/portadas/" . h($imagen) . "');" : "background:linear-gradient(135deg," . h($color) . ",#0D6EFD);"; ?>">
        <div class="banner-info">
            <div class="icono-grande"><?php echo icono_clase_html($clase["icono"] ?? ""); ?></div>
            <div class="datos-banner">
                <h1><?php echo h($clase["nombre"]); ?></h1>
                <div class="codigo-clase">Código: <strong><?php echo h($clase["codigo"]); ?></strong></div>
                <p><?php echo h($clase["descripcion"] ?: "Sin descripción."); ?></p>
                <div class="resumen-banner">
                    <strong><i class="fa-solid fa-users"></i> <?php echo $total_alumnos; ?> estudiantes</strong>
                    <strong><i class="fa-solid fa-clipboard-list"></i> <?php echo $total_tareas; ?> tareas</strong>
                </div>
            </div>
        </div>
    </section>

    <?php if ($mensaje !== "" || $error !== ""): ?>
        <div class="<?php echo $error !== "" ? "alerta error" : "alerta exito"; ?>">
            <?php echo h($error !== "" ? $error : $mensaje); ?>
        </div>
    <?php endif; ?>

    <section class="accesos-rapidos">
        <a class="acceso activo" href="#tareas">
            <div class="icono-acceso"><i class="fa-regular fa-clipboard"></i></div>
            <h3>Tareas</h3>
            <p><?php echo $esEstudiante ? "Consulta y entrega tus actividades." : "Crea y revisa entregas."; ?></p>
        </a>

        <a class="acceso" href="#materiales">
            <div class="icono-acceso"><i class="fa-solid fa-folder-open"></i></div>
            <h3>Materiales</h3>
            <p><?php echo $puedeAdministrar ? "Publica recursos para la clase." : "Descarga recursos del docente."; ?></p>
        </a>

        <a class="acceso" href="personas.php?id=<?php echo $id; ?>">
            <div class="icono-acceso"><i class="fa-solid fa-users"></i></div>
            <h3>Personas</h3>
            <p><?php echo $esEstudiante ? "Consulta integrantes de la clase." : "Revisa estudiantes inscritos."; ?></p>
        </a>

        <a class="acceso" href="<?php echo $puedeAdministrar ? "calificaciones.php?id=" . $id : "#calificaciones"; ?>">
            <div class="icono-acceso"><i class="fa-solid fa-chart-line"></i></div>
            <h3><?php echo $esEstudiante ? "Mis notas" : "Calificaciones"; ?></h3>
            <p><?php echo $esEstudiante ? "Revisa tus resultados." : "Asigna notas por tarea."; ?></p>
        </a>
    </section>

    <section class="contenedor-tareas" id="tareas">
        <div class="titulo">
            <div class="cabecera-titulo">
                <div class="icono-seccion"><i class="fa-regular fa-clipboard"></i></div>
                <div>
                    <h2>Tareas</h2>
                    <p><?php echo $esEstudiante ? "Visualiza y entrega tus tareas." : "Administra las actividades de esta clase."; ?></p>
                </div>
            </div>

            <?php if ($puedeAdministrar): ?>
                <a href="crear_tarea.php?clase_id=<?php echo $id; ?>" class="btn-crear">
                    <i class="fa-solid fa-plus"></i> Crear tarea
                </a>
            <?php endif; ?>
        </div>

        <?php if (mysqli_num_rows($tareas) > 0): ?>
            <?php while ($tarea = mysqli_fetch_assoc($tareas)): ?>
                <article class="tarea-card">
                    <div class="info-izquierda">
                        <div class="icono-tarea"><i class="fa-regular fa-file-lines"></i></div>
                        <div class="info-tarea">
                            <h3><?php echo h($tarea["titulo"]); ?></h3>
                            <p><?php echo h($tarea["descripcion"] ?: "Sin descripción."); ?></p>
                        </div>
                    </div>

                    <div class="fecha">
                        <strong><?php echo $tarea["fecha_entrega"] ? date("d/m/Y", strtotime($tarea["fecha_entrega"])) : "Sin fecha"; ?></strong>
                        <p>Fecha límite</p>
                    </div>

                    <div class="acciones-tarea">
                        <?php if ($puedeAdministrar): ?>
                            <a href="ver_tarea.php?id=<?php echo (int) $tarea["id"]; ?>" class="btn-crear">
                                <i class="fa-solid fa-eye"></i> Ver entregas
                            </a>
                        <?php else: ?>
                            <?php
                            $tareaId = (int) $tarea["id"];
                            $consultaEntrega = mysqli_query($conexion, "
                                SELECT entregas.id, calificaciones.nota
                                FROM entregas
                                LEFT JOIN calificaciones
                                    ON calificaciones.tarea_id = entregas.tarea_id
                                    AND calificaciones.estudiante_id = entregas.estudiante_id
                                WHERE entregas.tarea_id = $tareaId
                                AND entregas.estudiante_id = $usuario
                                LIMIT 1
                            ");
                            $entrega = mysqli_fetch_assoc($consultaEntrega);
                            ?>

                            <?php if ($entrega): ?>
                                <span class="estado entregada"><i class="fa-solid fa-circle-check"></i> Entregada</span>
                                <span class="nota-mini"><?php echo $entrega["nota"] !== null ? h($entrega["nota"]) : "Pendiente"; ?></span>
                            <?php else: ?>
                                <a href="../estudiante/entregar_tarea.php?id=<?php echo $tareaId; ?>" class="btn-crear">
                                    <i class="fa-solid fa-upload"></i> Entregar tarea
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="sin-tareas">
                <div class="vacio-icono"><i class="fa-regular fa-folder-open"></i></div>
                <h2>No hay tareas todavía</h2>
                <p><?php echo $esEstudiante ? "El docente aún no ha publicado ninguna tarea." : "Comienza creando la primera tarea de esta clase."; ?></p>
                <?php if ($puedeAdministrar): ?>
                    <a href="crear_tarea.php?clase_id=<?php echo $id; ?>" class="btn-vacio">
                        <i class="fa-solid fa-plus"></i> Crear primera tarea
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel" id="materiales">
        <div class="titulo">
            <div class="cabecera-titulo">
                <div class="icono-seccion"><i class="fa-solid fa-folder-open"></i></div>
                <div>
                    <h2>Materiales</h2>
                    <p>PDF, Word y PowerPoint disponibles para la clase.</p>
                </div>
            </div>
        </div>

        <?php if ($puedeAdministrar): ?>
            <form class="form-material material-uploader" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="accion" value="subir_material">
                <div class="material-fields">
                    <label>
                        <span>Título</span>
                        <input type="text" name="titulo" placeholder="Título del material" required>
                    </label>

                    <label>
                        <span>Descripción</span>
                        <textarea name="descripcion" placeholder="Descripción breve"></textarea>
                    </label>
                </div>

                <label class="material-file">
                    <input id="archivo-material" type="file" name="archivo" accept=".pdf,.doc,.docx,.ppt,.pptx" required>
                    <span class="file-icon"><i class="fa-solid fa-paperclip"></i></span>
                    <span>
                        <strong>Seleccionar archivo</strong>
                        <small id="nombre-material">PDF, Word o PowerPoint</small>
                    </span>
                </label>

                <button class="btn-crear btn-material" type="submit">
                    <i class="fa-solid fa-cloud-arrow-up"></i> Subir material
                </button>
            </form>
        <?php endif; ?>

        <div class="lista-materiales">
            <?php if (mysqli_num_rows($materiales) > 0): ?>
                <?php while ($material = mysqli_fetch_assoc($materiales)): ?>
                    <article class="material-card">
                        <i class="fa-regular <?php echo h(icono_archivo($material["tipo"])); ?>"></i>
                        <div>
                            <h3><?php echo h($material["titulo"]); ?></h3>
                            <p><?php echo h($material["descripcion"] ?: strtoupper($material["tipo"])); ?></p>
                        </div>
                        <a href="../Uploads/materiales/<?php echo h($material["archivo"]); ?>" download>
                            <i class="fa-solid fa-download"></i> Descargar
                        </a>
                    </article>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="vacio-inline">No hay materiales publicados.</div>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($esEstudiante): ?>
        <section class="panel" id="calificaciones">
            <div class="titulo">
                <div class="cabecera-titulo">
                    <div class="icono-seccion"><i class="fa-solid fa-chart-line"></i></div>
                    <div>
                        <h2>Mis calificaciones</h2>
                        <p>Resultados publicados por el docente.</p>
                    </div>
                </div>
            </div>

            <div class="tabla-simple">
                <?php if (mysqli_num_rows($mis_calificaciones) > 0): ?>
                    <?php while ($nota = mysqli_fetch_assoc($mis_calificaciones)): ?>
                        <div>
                            <span><?php echo h($nota["titulo"]); ?></span>
                            <strong><?php echo $nota["nota"] !== null ? h($nota["nota"]) : "Pendiente"; ?></strong>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="vacio-inline">Todavía no hay tareas calificables.</div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($puedeAdministrar): ?>
        <section class="panel peligro">
            <div class="titulo">
                <div class="cabecera-titulo">
                    <div class="icono-seccion"><i class="fa-solid fa-gear"></i></div>
                    <div>
                        <h2>Configuración</h2>
                        <p>Edita datos visuales o elimina la clase con confirmación.</p>
                    </div>
                </div>
                <div class="acciones-clase">
                    <a href="editar_clase.php?id=<?php echo $id; ?>" class="btn-crear"><i class="fa-solid fa-pen"></i> Editar clase</a>
                    <a href="eliminar_clase.php?id=<?php echo $id; ?>" class="btn-eliminar"><i class="fa-solid fa-trash"></i> Eliminar</a>
                </div>
            </div>
        </section>
    <?php endif; ?>
</main>

<script>
const botonTema = document.getElementById("tema-btn");

botonTema.onclick = () => {
    document.body.classList.toggle("dark");
    localStorage.setItem("tema", document.body.classList.contains("dark"));
};

if (localStorage.getItem("tema") === "true") {
    document.body.classList.add("dark");
}

const archivoMaterial = document.getElementById("archivo-material");
const nombreMaterial = document.getElementById("nombre-material");

if (archivoMaterial && nombreMaterial) {
    archivoMaterial.addEventListener("change", () => {
        nombreMaterial.textContent = archivoMaterial.files.length
            ? archivoMaterial.files[0].name
            : "PDF, Word o PowerPoint";
    });
}
</script>
</body>
</html>
