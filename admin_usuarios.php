<?php
require_once 'funciones.php';
$admin = requerir_admin();

$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $errores = guardar_usuario($pdo, $_POST, $_POST['rol'] ?? 'usuario');
    if (!$errores) {
        flash('exito', 'Socio registrado correctamente.');
        redirigir('admin_usuarios.php');
    }
}

// Búsqueda por nombre, apellido, DNI o correo (solo socios activos)
$q = trim($_GET['q'] ?? '');
$sql = 'SELECT id, nombre, apellido, dni, email, rol, fecha_creacion
        FROM usuarios WHERE fecha_archivado IS NULL';
$params = [];
if ($q !== '') {
    $sql .= ' AND (nombre LIKE :q OR apellido LIKE :q OR dni LIKE :q OR email LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}
$sql .= ' ORDER BY apellido, nombre';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$usuarios = $stmt->fetchAll();

$v = $_POST;
$titulo = 'Administración';
require __DIR__ . '/partes/encabezado.php';
?>
<h1>Administración de socios</h1>

<section class="tarjeta">
    <h2>Registrar nuevo socio</h2>
    <?= mostrar_errores($errores) ?>
    <form method="post" action="admin_usuarios.php" class="formulario">
        <?= campo_csrf() ?>
        <?php $pwObligatoria = true; $mostrarRol = true; require __DIR__ . '/partes/campos_usuario.php'; ?>
        <button type="submit" class="btn">Registrar socio</button>
    </form>
</section>

<section class="tarjeta">
    <h2>Socios activos (<?= count($usuarios) ?>)</h2>
    <form method="get" action="admin_usuarios.php" class="buscador">
        <input type="search" name="q" placeholder="Nombre, apellido, DNI o correo" value="<?= e($q) ?>">
        <button type="submit" class="btn btn-chico">Buscar</button>
        <?php if ($q !== ''): ?><a href="admin_usuarios.php">Limpiar</a><?php endif; ?>
    </form>

    <div class="tabla-wrap">
        <table class="tabla">
            <thead>
                <tr><th>Socio</th><th>DNI</th><th>Correo</th><th>Rol</th><th>Alta</th><th>Acciones</th></tr>
            </thead>
            <tbody>
            <?php if (!$usuarios): ?>
                <tr><td colspan="6">No se encontraron socios.</td></tr>
            <?php endif; ?>
            <?php foreach ($usuarios as $u): ?>
                <tr>
                    <td><?= e($u['apellido'] . ', ' . $u['nombre']) ?></td>
                    <td><?= e($u['dni']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= $u['rol'] === 'admin' ? 'Administrador' : 'Socio' ?></td>
                    <td><?= e(date('d/m/Y', strtotime($u['fecha_creacion']))) ?></td>
                    <td class="acciones">
                        <a class="btn btn-chico" href="editar_usuario.php?id=<?= (int)$u['id'] ?>">Editar</a>
                        <form method="post" action="archivar_usuario.php"
                              onsubmit="return confirm('¿Archivar este socio?');">
                            <?= campo_csrf() ?>
                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                            <button type="submit" class="btn btn-peligro btn-chico">Archivar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/partes/pie.php'; ?>
