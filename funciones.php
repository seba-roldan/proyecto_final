<?php
// Funciones compartidas: sesión, seguridad, validaciones y operaciones sobre usuarios

session_start();
require_once __DIR__ . '/conexion.php';

// ---------- Utilidades de salida y mensajes ----------

// Escapa datos antes de imprimirlos en HTML (evita inyección de código)
function e(?string $valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirigir(string $destino): void
{
    header('Location: ' . $destino);
    exit;
}

// Guarda un mensaje para mostrarlo en la próxima página (patrón "flash")
function flash(string $tipo, string $texto): void
{
    $_SESSION['flash'] = ['tipo' => $tipo, 'texto' => $texto];
}

function mostrar_flash(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $clase = $f['tipo'] === 'exito' ? 'alerta-exito' : 'alerta-error';
    return '<div class="alerta ' . $clase . '">' . e($f['texto']) . '</div>';
}

function mostrar_errores(array $errores): string
{
    if (!$errores) {
        return '';
    }
    $html = '<div class="alerta alerta-error"><ul>';
    foreach ($errores as $error) {
        $html .= '<li>' . e($error) . '</li>';
    }
    return $html . '</ul></div>';
}

// ---------- Seguridad: token CSRF y método HTTP ----------

// Token aleatorio guardado en la sesión; cada formulario lo envía de vuelta
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campo_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verificar_csrf(): void
{
    if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        http_response_code(403);
        die('Solicitud no válida. Volvé a cargar la página e intentá nuevamente.');
    }
}

function solo_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        die('Método no permitido.');
    }
}

// ---------- Control de sesión y roles ----------

// Página privada: exige sesión y confirma en la base de datos que la cuenta sigue activa
function requerir_login(): array
{
    global $pdo;

    if (empty($_SESSION['usuario_id'])) {
        flash('error', 'Debés iniciar sesión para acceder a esta página.');
        redirigir('login.php');
    }

    $stmt = $pdo->prepare(
        'SELECT id, nombre, apellido, dni, email, rol, fecha_creacion
         FROM usuarios
         WHERE id = :id AND fecha_archivado IS NULL'
    );
    $stmt->execute([':id' => $_SESSION['usuario_id']]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        // La cuenta fue archivada o eliminada mientras tenía sesión abierta
        $_SESSION = [];
        session_destroy();
        session_start();
        flash('error', 'Tu sesión ya no es válida. Iniciá sesión nuevamente.');
        redirigir('login.php');
    }

    $_SESSION['rol'] = $usuario['rol']; // se actualiza con el rol real de la base
    return $usuario;
}

// Página solo para administradores
function requerir_admin(): array
{
    $usuario = requerir_login();
    if ($usuario['rol'] !== 'admin') {
        http_response_code(403);
        flash('error', 'No tenés permisos para acceder a esta sección.');
        redirigir('panel.php');
    }
    return $usuario;
}

// ---------- Validaciones y operaciones sobre usuarios ----------

function normalizar_rol(?string $rol): string
{
    return in_array($rol, ['usuario', 'admin'], true) ? $rol : 'usuario';
}

// Consulta si un DNI o correo ya lo usa otro socio (ignora el propio id al editar)
function dato_en_uso(PDO $pdo, string $columna, string $valor, int $idExcluir): bool
{
    if (!in_array($columna, ['dni', 'email'], true)) {
        throw new InvalidArgumentException('Columna no permitida.');
    }
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE $columna = :valor AND id <> :id LIMIT 1");
    $stmt->execute([':valor' => $valor, ':id' => $idExcluir]);
    return (bool)$stmt->fetch();
}

// Devuelve la lista de errores; un arreglo vacío significa que los datos son válidos
function validar_usuario(array $d, PDO $pdo, int $idExcluir = 0, bool $esNuevo = true): array
{
    $errores  = [];
    $nombre   = trim($d['nombre'] ?? '');
    $apellido = trim($d['apellido'] ?? '');
    $dni      = trim($d['dni'] ?? '');
    $email    = strtolower(trim($d['email'] ?? ''));
    $password = (string)($d['password'] ?? '');

    if ($nombre === '') {
        $errores[] = 'El nombre es obligatorio.';
    } elseif (mb_strlen($nombre) > 60) {
        $errores[] = 'El nombre no puede superar los 60 caracteres.';
    }

    if ($apellido === '') {
        $errores[] = 'El apellido es obligatorio.';
    } elseif (mb_strlen($apellido) > 60) {
        $errores[] = 'El apellido no puede superar los 60 caracteres.';
    }

    if ($dni === '') {
        $errores[] = 'El DNI es obligatorio.';
    } elseif (!preg_match('/^\d{7,8}$/', $dni)) {
        $errores[] = 'El DNI debe tener 7 u 8 números, sin puntos ni espacios.';
    }

    if ($email === '') {
        $errores[] = 'El correo electrónico es obligatorio.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
        $errores[] = 'El correo electrónico no tiene un formato válido.';
    }

    if ($esNuevo && $password === '') {
        $errores[] = 'La contraseña es obligatoria.';
    } elseif ($password !== '' && strlen($password) < 8) {
        $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
    }

    // Duplicados (solo si el formato del dato ya es correcto)
    if (preg_match('/^\d{7,8}$/', $dni) && dato_en_uso($pdo, 'dni', $dni, $idExcluir)) {
        $errores[] = 'Ya existe un socio registrado con ese DNI.';
    }
    if (filter_var($email, FILTER_VALIDATE_EMAIL) && dato_en_uso($pdo, 'email', $email, $idExcluir)) {
        $errores[] = 'Ya existe un socio registrado con ese correo electrónico.';
    }

    return $errores;
}

// Inserta un socio con consulta preparada y contraseña hasheada
function guardar_usuario(PDO $pdo, array $d, string $rol = 'usuario'): array
{
    $errores = validar_usuario($d, $pdo);
    if ($errores) {
        return $errores;
    }

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO usuarios (nombre, apellido, dni, email, password_hash, rol)
             VALUES (:nombre, :apellido, :dni, :email, :hash, :rol)'
        );
        $stmt->execute([
            ':nombre'   => trim($d['nombre']),
            ':apellido' => trim($d['apellido']),
            ':dni'      => trim($d['dni']),
            ':email'    => strtolower(trim($d['email'])),
            ':hash'     => password_hash((string)$d['password'], PASSWORD_DEFAULT),
            ':rol'      => normalizar_rol($rol),
        ]);
    } catch (PDOException $e) {
        // Red de seguridad: si dos registros coinciden al mismo tiempo, la UNIQUE de MySQL lo frena
        if ($e->getCode() === '23000') {
            return ['Ya existe un socio con ese DNI o correo electrónico.'];
        }
        throw $e;
    }
    return [];
}

// Actualiza datos; la contraseña solo cambia si se escribe una nueva
function actualizar_usuario(PDO $pdo, int $id, array $d): array
{
    $errores = validar_usuario($d, $pdo, $id, false);
    if ($errores) {
        return $errores;
    }

    // Un administrador no puede quitarse a sí mismo el rol de administrador
    $rol = ($id === (int)$_SESSION['usuario_id']) ? 'admin' : normalizar_rol($d['rol'] ?? 'usuario');

    $sets = 'nombre = :nombre, apellido = :apellido, dni = :dni, email = :email, rol = :rol';
    $params = [
        ':nombre'   => trim($d['nombre']),
        ':apellido' => trim($d['apellido']),
        ':dni'      => trim($d['dni']),
        ':email'    => strtolower(trim($d['email'])),
        ':rol'      => $rol,
        ':id'       => $id,
    ];

    if (($d['password'] ?? '') !== '') {
        $sets .= ', password_hash = :hash';
        $params[':hash'] = password_hash((string)$d['password'], PASSWORD_DEFAULT);
    }

    try {
        // $sets solo contiene texto fijo del código; los valores van por parámetros
        $stmt = $pdo->prepare("UPDATE usuarios SET $sets WHERE id = :id AND fecha_archivado IS NULL");
        $stmt->execute($params);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['Ya existe otro socio con ese DNI o correo electrónico.'];
        }
        throw $e;
    }
    return [];
}
