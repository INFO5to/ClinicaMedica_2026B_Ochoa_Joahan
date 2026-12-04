# Clínica Médica · 2026B

**ClinicaMedica_2026B_Ochoa_Joahan**

Proyecto académico de Joahan Ochoa para organizar el acceso del personal y la agenda de una clínica de consultas externas. Desarrollado con PHP, MySQL/MariaDB, HTML, CSS y JavaScript.

## Qué se puede probar

- Inicio de sesión con cuentas y permisos por rol.
- Administración de usuarios, roles, estado de cuenta y auditoría de cambios.
- Protección del listado de usuarios mediante reconfirmación de contraseña, con acceso temporal de cinco minutos.
- Panel médico con guías animadas, calendario, agenda personal y resumen de actividades.
- Creación, finalización y cancelación de actividades, con validación de horarios traslapados.
- Foto personal, compatibilidad con PNG transparente y retrato sin marco circular.
- Perfil de recepción con los accesos correspondientes a su rol.

Los módulos señalados como «Próximamente» todavía no están implementados. La agenda actual es personal: no es un expediente clínico ni un sistema de citas de pacientes.

## Demostración para el docente

La demostración utiliza una base independiente y únicamente datos ficticios. Puedes iniciarla en línea con el botón de Codespaces de abajo. La contraseña se genera en cada instancia y no se publica en este repositorio.

La cuenta **MaestroDemo** permite revisar administración y el espacio médico. En el menú administrativo, **Mi consultorio** abre el panel médico. Para ver el listado de usuarios debes reconfirmar la misma contraseña de esa cuenta de demostración.

Un enlace temporal depende de que la computadora anfitriona, MySQL, el servidor de demostración y el túnel permanezcan encendidos. No sustituye un alojamiento permanente.

GitHub almacena este código, pero GitHub Pages no ejecuta PHP ni MySQL. Para una instalación permanente utiliza un alojamiento compatible o los contenedores incluidos.

## Abrir en línea con GitHub Codespaces

[![Abrir demostración en Codespaces](https://github.com/codespaces/badge.svg)](https://codespaces.new/INFO5to/ClinicaMedica_2026B_Ochoa_Joahan?quickstart=1)

1. Abre el botón anterior e inicia sesión en GitHub. En la página de creación revisa la cuenta que asume el uso y elige la máquina más pequeña disponible.
2. Pulsa **Create codespace**. La primera preparación descarga las imágenes, crea PHP/MariaDB e instala los datos ficticios; puede tardar varios minutos.
3. Al terminar, en la terminal aparece **MaestroDemo** y la contraseña generada para esa instancia. Si necesitas verla de nuevo, ejecuta `bash .devcontainer/iniciar.sh`.
4. En **PORTS / PUERTOS**, abre el puerto **80** en el navegador. La raíz redirige a `/softwarekush/`.
5. Para que el docente entre directamente sin abrir su propio entorno, el propietario puede cambiar **solo el puerto 80** a **Public / Público** y compartir su URL y la cuenta de demostración. La base de datos no publica puertos.
6. Mantén activo el Codespace durante la revisión y detenlo al terminar. Un Codespace detenido deja de servir la página; no es alojamiento permanente.

Codespaces requiere cuenta de GitHub y consume la cuota de esa cuenta. No es necesario modificar el límite de gasto para usar la cuota incluida. Si no hay cuota disponible, detente antes de activar facturación. Revisa la información oficial de [cuota y uso](https://docs.github.com/en/codespaces/troubleshooting/troubleshooting-included-usage).

Las claves de cada instancia se generan dentro de archivos `*.runtime.env` ignorados por Git. No se publican las claves del equipo local. Si el docente prefiere, puede usar el botón para crear su propia instancia privada y obtener su propia contraseña.

## Ejecutar con XAMPP

Requisitos: PHP 8.1 o posterior, extensiones `mysqli`, `gd`, `mbstring` y `fileinfo`, además de MySQL/MariaDB.

1. Clona el repositorio en la carpeta **softwarekush** dentro de `htdocs`, porque las rutas actuales conservan ese prefijo:

   ```bash
   git clone https://github.com/INFO5to/ClinicaMedica_2026B_Ochoa_Joahan.git softwarekush
   ```

2. Inicia Apache y MySQL desde XAMPP.
3. Crea una base **vacía** llamada `softwarekush_demo`, con codificación `utf8mb4`.
4. Copia `config/database.example.php` como `config/database.php` y ajusta la conexión. La configuración de ejemplo usa MySQL local de XAMPP; para un servidor remoto utiliza un usuario dedicado con permisos solo sobre esta base.
5. En la carpeta del proyecto ejecuta:

   ```powershell
   C:\xampp\php\php.exe scripts\instalar_demo.php
   ```

6. Guarda la contraseña que imprime el instalador. Las cuentas son `MaestroDemo`, `MedicoDemo` y `RecepcionDemo`. El instalador rechaza bases que ya contienen tablas y no reemplaza una instalación existente.
7. Abre **http://localhost/softwarekush/** e inicia sesión.

La carga inicial incluye el esquema completo, los permisos y ejemplos de actividades. No importes adicionalmente las migraciones `001` y `002`: son el historial de evolución del esquema y sus cambios ya están incluidos en `schema.sql`.

También se admiten variables de entorno: `CLINICA_DB_HOST`, `CLINICA_DB_PORT`, `CLINICA_DB_USER`, `CLINICA_DB_PASSWORD` y `CLINICA_DB_DATABASE`. Si defines `CLINICA_DEMO_PASSWORD` antes de instalar, esa será la contraseña de las cuentas ficticias; de otro modo se genera una aleatoria.

## Ejecutar con Docker

1. Copia `.env.example` como `.env` y cambia las claves de la base de datos.
2. Inicia los contenedores y crea los datos ficticios:

   ```bash
   docker compose up --build -d
   docker compose exec web php scripts/instalar_demo.php
   ```

3. Guarda la contraseña impresa y abre **http://localhost:8080/softwarekush/**.
4. Para detenerlos: `docker compose stop`. Los volúmenes conservan los datos. No vuelvas a ejecutar el instalador sobre una base ya instalada.

## Estructura

| Ruta | Contenido |
| --- | --- |
| `index.php` | Acceso del personal |
| `pages/` | Pantallas y controladores |
| `includes/` | Autenticación, permisos, privacidad, perfiles y agenda |
| `css/`, `js/`, `img/` | Interfaz y avatares genéricos |
| `database/schema.sql` | Estructura completa sin registros personales |
| `database/seed_roles.sql` | Roles y permisos iniciales |
| `scripts/instalar_demo.php` | Instalación inicial por consola |
| `demo/router.php` | Enrutador para pruebas con el servidor integrado de PHP |
| `tests/` | Comprobaciones de acceso, privacidad, fotos y agenda |

## Verificación

En la instalación local de desarrollo se verificaron 76 comprobaciones de accesos y privacidad y 47 comprobaciones del módulo médico. Los scripts actuales están preparados para XAMPP en Windows y usan cuentas temporales que eliminan al terminar. Ejecútalos únicamente en un entorno de pruebas:

```powershell
.\tests\accesos.ps1
.\tests\medico.ps1
```

## Datos y configuración privada

El repositorio no incluye la base de datos del personal, sesiones, contraseñas, configuración SMTP, fotografías particulares ni respaldos. Las fotos nuevas se guardan en `config/photos/`, fuera del control de versiones. Los archivos `.htaccess` protegen las carpetas internas cuando se usa Apache con `AllowOverride` habilitado.

La versión local puede contener retratos particulares que no se distribuyen aquí; una instalación nueva muestra la silueta genérica. Los PNG transparentes conservan su silueta al subirlos. La aplicación no elimina automáticamente el fondo de fotografías nuevas.

Este proyecto es una entrega académica con datos de demostración. Las bibliotecas incluidas conservan sus avisos de licencia originales.
