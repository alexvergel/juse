# Fase 1 de rendimiento

## Consultas por operación

Medición local con PHPUnit, Livewire y SQLite en memoria. El escenario utiliza un empleado, una empresa y un cliente. Se actualizan diez líneas de productos distintos de una misma categoría. El conteo del formulario empieza después de elegir empresa y cliente. Los paneles se abren sin documentos previos.

| Operación | Antes | Después |
| --- | ---: | ---: |
| Actualizar la valorización | 512 | 24 |
| Abrir el resumen comercial | 27 | 20 |
| Reportes de resumen | 28 | 10 |
| Reportes de actividad | 28 | 8 |
| Reportes de desbloqueos | 28 | 12 |

Para comprobar los límites de consultas, ejecutar `php vendor/bin/phpunit --filter=test_commercial_query_budget`. La prueba admite un margen para cambios menores. Para verificar también permisos, cálculos, repuestos y vencimientos, ejecutar `php vendor/bin/phpunit --filter="Quotation|Valuation|AdministrationDashboardTest|ProductBlocker|Commercial"`.

Las lecturas de valorización se reutilizan dentro de la petición del empleado. Al guardar, el sistema mantiene las comprobaciones del servidor. El número de consultas puede variar con las categorías, repuestos y documentos presentes.

## Base de datos

La migración `2027_01_01_000004_index_frequent_commercial_queries.php` agrega cinco índices. En el despliegue se aplica con las migraciones de Laravel. Se probó la reversión en SQLite en memoria.

En MariaDB local, EXPLAIN para la consulta siguiente pasó de 5817 a 76 filas estimadas. Es una estimación para este filtro concreto.

```sql
SELECT id FROM master_products
WHERE type = 'product' AND is_active = 1
AND rubro = 'ferreteria' AND product_category = 'GENERAL';
```

El motor también utilizó los índices nuevos para productos activos de empresa, borradores recientes y notificaciones sin leer. En la muestra de diez valorizaciones conservó el índice anterior para ordenar las últimas por empresa. Conviene repetir esta comprobación con datos representativos del VPS.

## Capacidad pendiente de medir

Para evaluar 150 empleados simultáneos falta una prueba de carga en un entorno equivalente al VPS con sesiones independientes, lectura, escritura y exportaciones. Registrar tiempos de respuesta del percentil 95, errores, uso de CPU y memoria, conexiones y esperas de la base de datos.


## Fase 2 — Edición concurrente

Los once formularios de edición de recursos en Filament usan `ChecksConcurrentEdits`. Al abrir el formulario se calcula una versión a partir del registro y, cuando corresponde, de los roles, permisos, repuestos o empresas vinculadas. Al guardar se bloquea la fila dentro de la transacción y se compara su versión antes de modificar los datos. Si cambió, se cancela el guardado y se pide al empleado que recargue el formulario. El bloqueo dura solo durante el guardado.

Para ejecutar las pruebas específicas, usar `php vendor/bin/phpunit --filter=ConcurrencyProtectionTest`. Incluyen ediciones en el mismo segundo, cambios de relaciones, desbloqueos y estados de cotizaciones. En MariaDB local se comprobó con dos conexiones que la misma fila queda bloqueada, otra empresa sigue disponible y el bloqueo se libera al terminar la transacción.

Esta comprobación cubre los formularios indicados. Las importaciones, tareas externas y otros procesos que escriban directamente tienen sus propias reglas. La capacidad para 150 usuarios requiere una prueba de carga.

## Fase 3 — Caché, sesiones y colas

En local, `composer dev` inicia los procesos de Laravel para la cola general y la de respaldos. Con `php artisan serve` se inician por separado como indica el README. La configuración local usa la base de datos. Con `QUEUE_CONNECTION=sync`, el respaldo se ejecuta en la misma petición.

En el VPS, usar los valores de `.env.production.example` con Redis independiente en modo clásico, la extensión phpredis y tres bases lógicas. La base 0 guarda colas, la 1 caché y la 2 sesiones. Así, limpiar la caché de Laravel no elimina las sesiones ni los trabajos. Si se utiliza una URL para la sesión, definir `REDIS_SESSION_URL` con su base correspondiente. Antes de cambiar de motor, comprobar que se hayan procesado los trabajos pendientes en el anterior.

Configurar dos procesos separados bajo Supervisor, con reinicio automático. Usar un solo proceso para respaldos, con un tiempo de espera de parada de al menos 3700 segundos.

```sh
php artisan queue:work --queue=default --sleep=2 --timeout=60 --tries=1
php artisan queue:work backups --queue=backups --sleep=2 --timeout=3600 --tries=1
```

La conexión dedicada `backups` selecciona Redis o base de datos según la configuración. Su reserva es de al menos 3700 segundos para un trabajo de 3600 segundos. Evitar que el proceso de la cola general consuma también la cola de respaldos, porque tiene una reserva distinta. Tras cambiar la configuración, regenerar la caché de configuración y reiniciar los procesos.

La configuración de cotizaciones se guarda en caché y se invalida al guardar o eliminar. Los paneles de Administración y Cotización consultan las notificaciones cada 60 segundos. La entrega de avisos de respaldo se comprueba en `BackupManagerTest`.

Para validar el despliegue, comprobar los controladores con `php artisan about --only=drivers`, abrir una sesión, solicitar un respaldo y verificar el ZIP, la notificación y `php artisan queue:failed`. La capacidad de 150 usuarios queda pendiente de la prueba de carga.
