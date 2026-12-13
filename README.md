# Portafolio web

Portafolio personal con registro e inicio de sesion, panel de administracion de usuarios
y descarga de actividades protegida por login. Proyecto de la materia Aplicaciones Web (ED1).

## Tecnologias
- PHP 8 (PDO) y MySQL
- HTML5, CSS3 y JavaScript
- Entorno local: Laragon
- Formulario de contacto: FormSubmit (servicio externo)

## Estructura
```
index.php          Pagina principal
admin.php          Panel de administracion (solo rol admin)
Php/               Conexion, autenticacion, login, logout y descargas
CSS/  JS/          Estilos y scripts
Imagenes/          Recursos multimedia
Actividades/       PDF descargables
database/schema.sql  Esquema de la base de datos
```

## Instalacion local (Laragon)
1. Copia el proyecto en `C:\laragon\www\Portafolio`.
2. Crea una base de datos MySQL llamada `Portafolio` (o importa tu respaldo `.sql` en phpMyAdmin).
3. Copia `Php/config.example.php` como `Php/config.php` y escribe tus datos de conexion.
4. Abre `http://localhost/Portafolio`.

## Configuracion de credenciales
La conexion lee primero las variables de entorno `DB_HOST`, `DB_USER`, `DB_PASS` y `DB_NAME`;
si no existen, usa `Php/config.php`. Ese archivo esta en `.gitignore` y no se sube al repositorio.

## Despliegue
Hosting PHP + MySQL (InfinityFree): sube el contenido a `htdocs`, importa la base en phpMyAdmin
y crea `Php/config.php` en el servidor con los datos de la base remota. No requiere compilacion (build).

## Usuario administrador
El rol `admin` se asigna desde phpMyAdmin (`UPDATE usuarios SET rol='admin' WHERE correo='tu@correo';`)
o importando un respaldo que ya incluya un administrador.
