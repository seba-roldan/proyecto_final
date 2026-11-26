<?php
require_once 'funciones.php';
redirigir(empty($_SESSION['usuario_id']) ? 'login.php' : 'panel.php');
