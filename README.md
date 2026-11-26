# Boca Socios

Sistema web de registro, inicio de sesión y administración de socios (PHP + MySQL con PDO + HTML/CSS).

## Instalación en XAMPP

1. Copiar la carpeta `boca_socios` dentro de `C:\xampp\htdocs\`.
2. Iniciar **Apache** y **MySQL** desde el panel de XAMPP.
3. Entrar a `http://localhost/phpmyadmin`, pestaña **Importar**, y cargar `sql/boca_socios.sql`.
4. Si MySQL tiene contraseña, editar `DB_PASS` en `conexion.php`.
5. Abrir `http://localhost/boca_socios/`.
6. Registrarse desde la web y luego convertir la cuenta en administrador desde phpMyAdmin:

```sql
UPDATE usuarios SET rol = 'admin' WHERE email = 'tu_correo@ejemplo.com';
```
