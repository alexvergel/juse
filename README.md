# JUSE Sistema Centralizado

Sistema interno de JUSE Consultoría Integral para administrar empresas atendidas, catálogo maestro y operaciones comerciales.

## Requisitos para desarrollo local

- PHP 8.3+ con `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `intl`, `zip` y `gd`.
- Composer 2.
- MariaDB o MySQL.
- Node.js LTS y npm.
- Git.

Laragon o XAMPP pueden facilitar PHP y MariaDB en Windows; no son requisitos del framework. Laravel, Filament y los paquetes PHP se instalan localmente por Composer.

## Primera instalación

Después de clonar el repositorio, desde su carpeta:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm ci
npm run build
```

Crea la base de datos configurada en `.env` (por defecto `juse_system`) y ajusta usuario/contraseña para tu instalación local. Luego:

```powershell
php artisan migrate --seed
php artisan storage:link
```

Inicia el servidor con `php artisan serve` y abre `http://127.0.0.1:8000/cotizacion`.

Si ya existe el usuario con el que iniciarás sesión, no vuelvas a crearlo. Inicia Tinker y asígnale el rol inicial después de migrar y sembrar permisos:

```powershell
php artisan tinker
```

En la consola interactiva de Tinker:

```php
$user = App\Models\User::where('email', 'tu-correo@example.com')->firstOrFail();
$user->assignRole('super_admin');
```

Solo asigna `super_admin` a cuentas internas autorizadas. Para una base local de desarrollo, puedes hacerlo a tu usuario existente; no agregues una cuenta con contraseña al repositorio.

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
