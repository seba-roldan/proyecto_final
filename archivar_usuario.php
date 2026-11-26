<?php
require_once 'funciones.php';
$admin = requerir_admin();
solo_post();
verificar_csrf();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    flash('error', 'El socio indicado no es válido.');
    redirigir('admin_usuarios.php');
}
if ($id === (int)$admin['id']) {
    flash('error', 'No podés archivar tu propia cuenta de administrador.');
    redirigir('admin_usuarios.php');
}

// Archivado lógico: el registro se conserva, solo se marca la fecha
$stmt = $pdo->prepare('UPDATE usuarios SET fecha_archivado = NOW() WHERE id = :id AND fecha_archivado IS NULL');
$stmt->execute([':id' => $id]);

if ($stmt->rowCount() === 1) {
    flash('exito', 'El socio fue archivado. Podés verlo en Archivados.');
} else {
    flash('error', 'No se pudo archivar: el socio no existe o ya estaba archivado.');
}
redirigir('admin_usuarios.php');
