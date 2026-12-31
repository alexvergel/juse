# JUNOVA

JUNOVA es la plataforma de JUSE Consultoría Integral para administrar empresas atendidas, el catálogo maestro y las operaciones comerciales. El repositorio del proyecto se llama `juse`.

## Instalación local en Windows

### 1. Instala los programas necesarios

Descárgalos de sus sitios oficiales:

- [XAMPP para Windows](https://www.apachefriends.org/download.html) — incluye PHP, MariaDB y phpMyAdmin. Instala una versión que incluya PHP 8.3 o posterior.
- [Composer para Windows](https://getcomposer.org/Composer-Setup.exe) — instalador oficial de Composer 2.
- [Node.js LTS](https://nodejs.org/en/download) — incluye npm.
- [Git para Windows](https://git-scm.com/download/win).

El proyecto requiere PHP 8.3 o posterior con las extensiones `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `intl`, `zip` y `gd`; Composer 2; Node.js LTS con npm; y MySQL o MariaDB.

Git, Composer y Node.js deben quedar disponibles desde PowerShell. Cierra y vuelve a abrir PowerShell después de instalarlos para que se actualice el `PATH`.

### 2. Configura PHP de XAMPP antes de instalar Composer

Composer usa el PHP disponible en la terminal. Confirma que corresponde a XAMPP:

```powershell
where.exe php
php -v
php --ini
```

La ruta del ejecutable debe ser similar a `C:\xampp\php\php.exe` y `php --ini` debe mostrar `C:\xampp\php\php.ini`. Si aparece otra instalación de PHP, corrige el `PATH` o la selección de PHP del instalador de Composer antes de continuar.

Abre `C:\xampp\php\php.ini` con un editor de texto. Busca estas directivas y, si tienen `;` al inicio, quítalo para habilitarlas:

```ini
extension=intl
extension=zip
extension=gd
```

Guarda el archivo y cierra todas las ventanas de PowerShell; abre una nueva para que PHP vuelva a cargar la configuración. Comprueba que las tres extensiones estén activas:

```powershell
php --ini
php -m | Select-String -Pattern '^(intl|zip|gd)$'
```

El segundo comando debe mostrar `intl`, `zip` y `gd`. Si falta alguna, revisa que editaste el `php.ini` que indica `php --ini` y que la línea no siga comentada. Estas extensiones deben estar habilitadas antes de ejecutar `composer install`.

### 3. Clona el proyecto e instala las dependencias

Clona el repositorio y entra en su carpeta (reemplaza la URL por la dirección del repositorio):

```powershell
git clone https://github.com/alexvergel/juse.git
cd juse
```

Desde la raíz del proyecto, prepara el archivo de entorno e instala las dependencias PHP y JavaScript:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
composer install
npm ci
```

Si `composer install` informa que falta `intl`, `zip` o `gd`, vuelve al paso 2 y verifica que PowerShell esté usando el PHP de XAMPP con las extensiones habilitadas.

### 4. Crea y configura la base de datos

En el **XAMPP Control Panel**, inicia **MySQL** (Apache también si vas a usar phpMyAdmin). Crea una base de datos llamada `juse_system`, por ejemplo, desde la pestaña SQL de phpMyAdmin:

```sql
CREATE DATABASE juse_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Abre `.env` en la raíz del proyecto y ajusta la conexión si tu instalación usa otros datos. Para la configuración predeterminada de XAMPP suele ser:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=juse_system
DB_USERNAME=root
DB_PASSWORD=
```

Genera la clave de la aplicación, crea las tablas y datos iniciales, enlaza el almacenamiento y compila los recursos del frontend:

```powershell
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm run build
```

### 5. Inicia el proyecto

En una terminal, desde la carpeta del proyecto, ejecuta:

```powershell
php artisan serve
```

En otra terminal, inicia Vite para compilar los cambios del frontend mientras desarrollas:

```powershell
npm run dev
```

Con `composer dev` se inician el servidor, Vite, el planificador y los procesos de las colas general y de respaldos. Si usas `php artisan serve` por separado, mantén abierto un proceso por cola en terminales distintas.

```powershell
php artisan queue:listen --tries=1 --timeout=0
php artisan queue:listen backups --queue=backups --timeout=3700 --tries=1
```

Deja las terminales abiertas y visita [http://127.0.0.1:8000/cotizacion](http://127.0.0.1:8000/cotizacion).

Si prefieres no mantener Vite ejecutándose, usa `npm run build` cada vez que cambies los recursos del frontend.

### Asignar acceso de administrador

Si ya existe el usuario con el que iniciarás sesión, no vuelvas a crearlo. Después de migrar y sembrar los permisos, abre Tinker:

```powershell
php artisan tinker
```

En la consola interactiva, asigna el rol a tu usuario existente:

```php
$user = App\Models\User::where('email', 'tu-correo@example.com')->firstOrFail();
$user->assignRole('super_admin');
```

Asigna `super_admin` únicamente a cuentas internas autorizadas. No agregues cuentas ni contraseñas al repositorio.

Cada desarrollador usa su propio `.env`; nunca se comparte ni se sube a Git.

## Actualizar los estilos después de un `git pull`

Los estilos de Tailwind se generan localmente con Vite. El resultado está en `public/build`, que no se sube a Git, así que `git pull` actualiza las fuentes pero no compila el CSS por sí solo.

Después de traer cambios visuales, desde la raíz del proyecto ejecuta:

```powershell
npm run build
```

Si el cambio también actualizó `package.json` o `package-lock.json`, sincroniza primero las dependencias:

```powershell
npm ci
npm run build
```

Durante el desarrollo puedes mantener `npm run dev` ejecutándose en una segunda terminal junto a `php artisan serve`; Vite recompilará los estilos al guardar cambios. Si la página sigue mostrando el diseño anterior después de compilar, recárgala sin caché con `Ctrl+F5`.

## Migraciones y cambios de base de datos

Las tablas se versionan en `database/migrations`; no se crean manualmente en phpMyAdmin. Para agregar una tabla:

```powershell
php artisan make:model NombreModelo -m
```

Edita la migración generada y aplícala con:

```powershell
php artisan migrate
```

Incluye la migración en el commit. Después de actualizar el repositorio, los demás desarrolladores ejecutan `php artisan migrate`. Para cambiar una tabla que el equipo ya ejecutó, crea una migración nueva; no edites migraciones aplicadas ni uses `migrate:fresh` en bases con información que se desea conservar.

## Pruebas y compilación

```powershell
php artisan test
npm run build
```

## Módulos base implementados

- Autenticación de Filament y control de roles/permisos.
- Empresas atendidas con acceso por usuario y rol por empresa.
- Catálogo maestro de productos y repuestos.
- Selección de catálogo y precio por empresa.
- Registro de cambios de empresas, membresías y productos.
- Clientes maestros asociados a cada empresa, sin importar los registros del Excel.
- Valorizaciones con historial, precio PEN/USD, IGV configurable, peso y bloqueo por cliente/producto.

## Probar la valorización

Después de actualizar el repositorio, aplica las migraciones y sincroniza los permisos:

```powershell
php artisan migrate
php artisan db:seed --class=AccessControlSeeder
```

En `/cotizacion`, prepara la empresa, sus productos y precios en **Catálogo por empresa**. Registra los clientes de la empresa desde **Clientes** y relaciona los repuestos con cada producto en **Productos y repuestos**. Luego entra a **Valorizar**: selecciona primero la empresa y el cliente, ingresa el tipo de cambio y agrega productos; los repuestos relacionados aparecen solo cuando corresponden. El formulario muestra los totales PEN/USD e IGV antes de guardar. Usa **Cotizaciones** para emitir documentos desde el historial y **Reportes** para revisar las operaciones recientes.

El IGV inicial es 18% y el bloqueo inicial es de 10 días; ambos se configuran en la ficha de cada empresa. Las valorizaciones guardadas bloquean cada producto para esa empresa y cliente. El rol `admin_empresa` puede forzar un uso durante el bloqueo y debe registrar un motivo; la acción queda auditada con usuario y fecha.

Esta primera pantalla reemplaza el flujo de valorización y su historial, pero no importa datos del `.xlsm`. La generación de cotizaciones y documentos PDF, además de inventario y abastecimiento, queda para una fase posterior.
