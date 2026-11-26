<?php
require_once 'funciones.php';

if (!empty($_SESSION['usuario_id'])) {
    redirigir('panel.php');
}

$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    // El registro público siempre crea socios comunes: el rol no se toma del formulario
    $errores = guardar_usuario($pdo, $_POST);
    if (!$errores) {
        flash('exito', '¡Bienvenido a Boca Socios! Tu cuenta fue creada. Ya podés iniciar sesión.');
        redirigir('login.php');
    }
}

$v = $_POST;
$titulo = 'Hacerme socio';
require __DIR__ . '/partes/encabezado.php';
?>
<section class="tarjeta tarjeta-centrada">
    <h1>Hacerme socio</h1>
    <?= mostrar_errores($errores) ?>

    <form method="post" action="registro.php" class="formulario">
        <?= campo_csrf() ?>
        <?php $pwObligatoria = true; $mostrarRol = false; require __DIR__ . '/partes/campos_usuario.php'; ?>
        <button type="submit" class="btn">Crear cuenta</button>
    </form>

    <p class="texto-chico">¿Ya tenés cuenta? <a href="login.php">Iniciá sesión</a></p>
</section>
<?php require __DIR__ . '/partes/pie.php'; ?>
