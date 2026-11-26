<?php
require_once 'funciones.php';

if (!empty($_SESSION['usuario_id'])) {
    redirigir('panel.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();

    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Completá el correo y la contraseña.';
    } else {
        // Consulta preparada: el correo viaja como parámetro, nunca concatenado
        $stmt = $pdo->prepare(
            'SELECT id, nombre, rol, password_hash, fecha_archivado
             FROM usuarios WHERE email = :email LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $usuario = $stmt->fetch();

        if ($usuario && password_verify($password, $usuario['password_hash'])) {
            if ($usuario['fecha_archivado'] !== null) {
                $error = 'Esta cuenta está archivada. Consultá con la administración del club.';
            } else {
                // Regenerar el ID de sesión evita la fijación de sesión
                session_regenerate_id(true);
                $_SESSION['usuario_id'] = (int)$usuario['id'];
                $_SESSION['nombre']     = $usuario['nombre'];
                $_SESSION['rol']        = $usuario['rol'];
                redirigir('panel.php');
            }
        } else {
            $error = 'Correo o contraseña incorrectos.';
        }
    }
}

$titulo = 'Iniciar sesión';
require __DIR__ . '/partes/encabezado.php';
?>
<section class="tarjeta tarjeta-centrada">
    <h1>Iniciar sesión</h1>
    <?= $error ? mostrar_errores([$error]) : '' ?>

    <form method="post" action="login.php" class="formulario">
        <?= campo_csrf() ?>
        <label>Correo electrónico
            <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
        </label>
        <label>Contraseña
            <input type="password" name="password" required>
        </label>
        <button type="submit" class="btn">Entrar</button>
    </form>

    <p class="texto-chico">¿Todavía no sos socio? <a href="registro.php">Registrate acá</a></p>
</section>
<?php require __DIR__ . '/partes/pie.php'; ?>
