<?php
include("includes/conexion.php");
include("includes/sesion.php");

$usuario_id = (int) $_SESSION["id"];
$nombre_usuario = $_SESSION["nombre"];
$rol_id = (int) $_SESSION["rol_id"];
$nombre_rol = nombre_rol($rol_id);

if ($rol_id === 3) {
    $consulta = "
        SELECT clases.*, COUNT(alumnos_clases.id) AS total_alumnos
        FROM clases
        LEFT JOIN alumnos_clases ON clases.id = alumnos_clases.clase_id
        WHERE clases.docente_id = $usuario_id
        GROUP BY clases.id
        ORDER BY clases.fecha_creacion DESC
    ";
} elseif ($rol_id === 4) {
    $consulta = "
        SELECT clases.*, COUNT(ac2.id) AS total_alumnos
        FROM alumnos_clases ac
        INNER JOIN clases ON ac.clase_id = clases.id
        LEFT JOIN alumnos_clases ac2 ON clases.id = ac2.clase_id
        WHERE ac.alumno_id = $usuario_id
        GROUP BY clases.id
        ORDER BY clases.fecha_creacion DESC
    ";
} else {
    $consulta = "
        SELECT clases.*, COUNT(alumnos_clases.id) AS total_alumnos
        FROM clases
        LEFT JOIN alumnos_clases ON clases.id = alumnos_clases.clase_id
        GROUP BY clases.id
        ORDER BY clases.fecha_creacion DESC
    ";
}

$resultado = mysqli_query($conexion, $consulta);
$total_clases = mysqli_num_rows($resultado);

if ($rol_id === 3) {
    $consulta_tareas = mysqli_query($conexion, "
        SELECT tareas.id
        FROM tareas
        INNER JOIN clases ON tareas.clase_id = clases.id
        WHERE clases.docente_id = $usuario_id
    ");
} elseif ($rol_id === 4) {
    $consulta_tareas = mysqli_query($conexion, "
        SELECT tareas.id
        FROM tareas
        INNER JOIN alumnos_clases ON tareas.clase_id = alumnos_clases.clase_id
        WHERE alumnos_clases.alumno_id = $usuario_id
    ");
} else {
    $consulta_tareas = mysqli_query($conexion, "SELECT id FROM tareas");
}

$total_tareas = mysqli_num_rows($consulta_tareas);

if ($rol_id === 3) {
    $consulta_alumnos = mysqli_query($conexion, "
        SELECT alumnos_clases.id
        FROM alumnos_clases
        INNER JOIN clases ON alumnos_clases.clase_id = clases.id
        WHERE clases.docente_id = $usuario_id
    ");
    $total_alumnos = mysqli_num_rows($consulta_alumnos);
} elseif ($rol_id === 1) {
    $consulta_alumnos = mysqli_query($conexion, "SELECT id FROM usuarios WHERE rol_id = 4");
    $total_alumnos = mysqli_num_rows($consulta_alumnos);
} else {
    $total_alumnos = 0;
}

$link_unirse = "estudiante/unirse_clase.php";
$link_crear = "docente/crear_clase.php";
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard | TechEdu</title>
<link rel="stylesheet" href="css/dashboard.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>
<div class="sidebar">
    <div class="logo">
        <h2>Tech<span>Edu</span></h2>
    </div>

    <div class="usuario">
        <div class="avatar"><?php echo h(strtoupper(substr($nombre_usuario, 0, 1))); ?></div>
        <div>
            <h3><?php echo h($nombre_usuario); ?></h3>
            <p><?php echo h($nombre_rol); ?></p>
        </div>
    </div>

    <ul>
        <li class="activo"><i class="fa-solid fa-house"></i> Inicio</li>
        <li><i class="fa-solid fa-book"></i> Mis clases</li>
        <li><i class="fa-solid fa-clipboard-list"></i> Tareas</li>
        <li><i class="fa-solid fa-chart-column"></i> Calificaciones</li>
        <li><i class="fa-solid fa-folder-open"></i> Materiales</li>
        <li>
            <a href="logout.php">
                <i class="fa-solid fa-right-from-bracket"></i> Cerrar sesión
            </a>
        </li>
    </ul>
</div>

<main class="contenido">
    <div class="topbar">
        <div class="buscador">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="buscar-clases" placeholder="Buscar clases...">
        </div>

        <button id="tema-btn" type="button" aria-label="Cambiar tema">
            <i class="fa-solid fa-moon"></i>
        </button>
    </div>

    <section class="bienvenida">
        <?php if ($rol_id === 1): ?>
            <h1>Bienvenido Administrador</h1>
            <p>Administra toda la plataforma TechEdu.</p>
        <?php elseif ($rol_id === 3): ?>
            <h1>Bienvenido, <?php echo h($nombre_usuario); ?></h1>
            <p>Gestiona tus clases, materiales y actividades.</p>
        <?php else: ?>
            <h1>Bienvenido, <?php echo h($nombre_usuario); ?></h1>
            <p>Consulta tus clases, entrega tareas y revisa tus calificaciones.</p>
        <?php endif; ?>
    </section>

    <section class="estadisticas">
        <div class="card-estadistica">
            <i class="fa-solid fa-book"></i>
            <div>
                <h2><?php echo $total_clases; ?></h2>
                <p>Clases</p>
            </div>
        </div>

        <div class="card-estadistica">
            <i class="fa-solid fa-clipboard-list"></i>
            <div>
                <h2><?php echo $total_tareas; ?></h2>
                <p>Tareas</p>
            </div>
        </div>

        <div class="card-estadistica">
            <i class="fa-solid fa-users"></i>
            <div>
                <h2><?php echo $total_alumnos; ?></h2>
                <p><?php echo $rol_id === 4 ? "Compañeros visibles por clase" : "Alumnos"; ?></p>
            </div>
        </div>
    </section>

    <div class="encabezado-clases">
        <h2><?php echo $rol_id === 4 ? "Mis clases" : "Clases"; ?></h2>
        <div class="acciones-clases">
            <?php if ($rol_id === 1 || $rol_id === 3): ?>
                <a href="<?php echo $link_crear; ?>" class="btn-principal">
                    <i class="fa-solid fa-plus"></i> Crear clase
                </a>
            <?php endif; ?>

            <?php if ($rol_id === 4): ?>
                <a href="<?php echo $link_unirse; ?>" class="btn-secundario">
                    <i class="fa-solid fa-key"></i> Unirse
                </a>
            <?php endif; ?>
        </div>
    </div>

    <section class="clases" id="lista-clases">
        <?php if (mysqli_num_rows($resultado) > 0): ?>
            <?php while ($clase = mysqli_fetch_assoc($resultado)): ?>
                <?php
                $urlClase = "docente/clase.php?id=" . (int) $clase["id"];
                $imagen = trim((string) ($clase["imagen"] ?? ""));
                $color = $clase["color"] ?: "#1D7BFF";
                ?>
                <a class="clase-link" href="<?php echo $urlClase; ?>" data-nombre="<?php echo h(strtolower($clase["nombre"])); ?>">
                    <article class="clase-card">
                        <?php if ($imagen !== ""): ?>
                            <div class="cabecera-clase" style="background-image:url('Uploads/portadas/<?php echo h($imagen); ?>');"></div>
                        <?php else: ?>
                            <div class="cabecera-clase" style="background:linear-gradient(135deg,<?php echo h($color); ?>,#0EA5E9);"></div>
                        <?php endif; ?>

                        <div class="contenido-clase">
                            <h3><?php echo icono_clase_html($clase["icono"] ?? ""); ?> <?php echo h($clase["nombre"]); ?></h3>
                            <p><?php echo h($clase["descripcion"] ?: "Sin descripción."); ?></p>
                            <div class="info-clase">
                                <span><i class="fa-solid fa-key"></i> <?php echo h($clase["codigo"]); ?></span>
                                <span><i class="fa-solid fa-users"></i> <?php echo (int) $clase["total_alumnos"]; ?></span>
                            </div>
                        </div>
                    </article>
                </a>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="sin-clases">
                <?php if ($rol_id === 1 || $rol_id === 3): ?>
                    <h2>No has creado ninguna clase</h2>
                    <p>Empieza creando tu primera clase para compartirla con tus estudiantes.</p>
                    <a href="<?php echo $link_crear; ?>" class="btn-principal">Crear mi primera clase</a>
                <?php elseif ($rol_id === 4): ?>
                    <h2>No estás inscrito en ninguna clase</h2>
                    <p>Solicita el código de una clase a tu docente para comenzar.</p>
                    <a href="<?php echo $link_unirse; ?>" class="btn-secundario">Unirse a una clase</a>
                <?php else: ?>
                    <h2>No existen clases registradas</h2>
                    <p>Aún no hay clases creadas dentro de TechEdu.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<script>
const botonTema = document.getElementById("tema-btn");
const buscador = document.getElementById("buscar-clases");

botonTema.addEventListener("click", () => {
    document.body.classList.toggle("dark");
    localStorage.setItem("modoOscuro", document.body.classList.contains("dark"));
});

if (localStorage.getItem("modoOscuro") === "true") {
    document.body.classList.add("dark");
}

buscador.addEventListener("input", () => {
    const valor = buscador.value.trim().toLowerCase();
    document.querySelectorAll(".clase-link").forEach((card) => {
        card.style.display = card.dataset.nombre.includes(valor) ? "" : "none";
    });
});
</script>
</body>
</html>
