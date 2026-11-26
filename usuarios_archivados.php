<?php
require_once 'funciones.php';
$admin = requerir_admin();

$stmt = $pdo->query(
    'SELECT id, nombre, apellido, dni, email, rol, fecha_archivado
     FROM usuarios WHERE fecha_archivado IS NOT NULL ORDER BY fecha_archivado DESC'
);
$usuarios = $stmt->fetchAll();

$titulo = 'Socios archivados';
require __DIR__ . '/partes/encabezado.php';
?>
<h1>Socios archivados</h1>
<section class="tarjeta">
    <div class="tabla-wrap">
        <table class="tabla">
            <thead>
                <tr><th>Socio</th><th>DNI</th><th>Correo</th><th>Archivado el</th><th>Acciones</th></tr>
            </thead>
            <tbody>
            <?php if (!$usuarios): ?>
                <tr><td colspan="5">No hay socios archivados.</td></tr>
            <?php endif; ?>
            <?php foreach ($usuarios as $u): ?>
                <tr>
                    <td><?= e($u['apellido'] . ', ' . $u['nombre']) ?></td>
                    <td><?= e($u['dni']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= e(date('d/m/Y H:i', strtotime($u['fecha_archivado']))) ?></td>
                    <td class="acciones">
                        <form method="post" action="reactivar_usuario.php">
                            <?= campo_csrf() ?>
                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                            <button type="submit" class="btn btn-chico">Reactivar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/partes/pie.php'; ?>
