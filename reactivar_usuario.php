<?php
require_once 'funciones.php';
$admin = requerir_admin();
solo_post();
verificar_csrf();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    flash('error', 'El socio indicado no es válido.');
    redirigir('usuarios_archivados.php');
}

$stmt = $pdo->prepare('UPDATE usuarios SET fecha_archivado = NULL WHERE id = :id AND fecha_archivado IS NOT NULL');
$stmt->execute([':id' => $id]);

if ($stmt->rowCount() === 1) {
    flash('exito', 'La cuenta fue reactivada y vuelve a estar activa.');
} else {
    flash('error', 'No se pudo reactivar: el socio no existe o ya estaba activo.');
}
redirigir('usuarios_archivados.php');
