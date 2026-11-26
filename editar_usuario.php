<?php
require_once 'funciones.php';
$admin = requerir_admin();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    flash('error', 'El socio indicado no es válido.');
    redirigir('admin_usuarios.php');
}

$stmt = $pdo->prepare(
    'SELECT id, nombre, apellido, dni, email, rol FROM usuarios WHERE id = :id AND fecha_archivado IS NULL'
);
$stmt->execute([':id' => $id]);
$usuario = $stmt->fetch();
if (!$usuario) {
    flash('error', 'No existe un socio activo con ese identificador.');
    redirigir('admin_usuarios.php');
}

$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $errores = actualizar_usuario($pdo, $id, $_POST);
    if (!$errores) {
        flash('exito', 'Los datos del socio fueron actualizados.');
        redirigir('admin_usuarios.php');
    }
    $v = $_POST; // mantiene lo escrito si hubo errores
} else {
    $v = $usuario;
}

$titulo = 'Editar socio';
require __DIR__ . '/partes/encabezado.php';
?>
<section class="tarjeta tarjeta-centrada">
    <h1>Editar socio</h1>
    <?= mostrar_errores($errores) ?>
    <form method="post" action="editar_usuario.php?id=<?= $id ?>" class="formulario">
        <?= campo_csrf() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <?php $pwObligatoria = false; $mostrarRol = true; require __DIR__ . '/partes/campos_usuario.php'; ?>
        <button type="submit" class="btn">Guardar cambios</button>
    </form>
    <p class="texto-chico"><a href="admin_usuarios.php">Volver al listado</a></p>
</section>
<?php require __DIR__ . '/partes/pie.php'; ?>
