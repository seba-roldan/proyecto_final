<?php
require_once 'funciones.php';
$usuario = requerir_login();
$titulo = 'Mi panel';
require __DIR__ . '/partes/encabezado.php';
?>
<section class="tarjeta">
    <h1>Hola, <?= e($usuario['nombre']) ?></h1>
    <p>Estos son tus datos de socio:</p>
    <table class="tabla-datos">
        <tr><th>Nombre</th><td><?= e($usuario['nombre']) ?></td></tr>
        <tr><th>Apellido</th><td><?= e($usuario['apellido']) ?></td></tr>
        <tr><th>DNI</th><td><?= e($usuario['dni']) ?></td></tr>
        <tr><th>Correo</th><td><?= e($usuario['email']) ?></td></tr>
        <tr><th>Tipo de cuenta</th><td><?= $usuario['rol'] === 'admin' ? 'Administrador' : 'Socio' ?></td></tr>
        <tr><th>Socio desde</th><td><?= e(date('d/m/Y', strtotime($usuario['fecha_creacion']))) ?></td></tr>
    </table>
</section>
<?php require __DIR__ . '/partes/pie.php'; ?>
