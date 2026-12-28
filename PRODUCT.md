# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Empleados comerciales (ventas/cotizaciones):** Operan principalmente desde escritorio en oficina (con consultas puntuales en móvil) para valorizar productos y repuestos, emitir cotizaciones, consultar clientes/productos asignados y hacer seguimiento comercial.
- **Encargados de área:** Supervisan la actividad comercial, valorizaciones, cotizaciones y desbloqueos de los empleados de su área.
- **Administradores:** Configuran empresas, usuarios, roles, permisos, catálogos maestros y parámetros globales (tipo de cambio, IGV, días de bloqueo).

## Product Purpose

JUNOVA es una plataforma interna de gestión multiempresa. Su módulo **Cotización** permite a los equipos comerciales calcular valorizaciones de productos y repuestos en soles (PEN) y dólares (USD), emitir cotizaciones formales con control de versiones, exportar documentos (PDF y Excel) y evitar duplicidad comercial entre vendedores de una misma empresa sobre un mismo cliente y producto.

## Positioning

Control comercial multiempresa con bloqueo compartido por empresa, cliente y producto, trazabilidad obligatoria de desbloqueos forzados y separación de registros por empleado y área supervisada.

## Operating Context

- **Módulos del sistema:** Cotización (`cotizacion`), Administración (`administracion`), Marketing (`marketing`) y Sistemas (`sistemas`), construidos sobre Laravel, Filament, Livewire y Tailwind CSS.
- **Flujo comercial:** Selección de empresa y cliente → valorización de productos y repuestos (borradores automáticos o registro definitivo) → creación y seguimiento de cotizaciones (borrador, emitida, enviada, en negociación, aprobada, rechazada, vencida, reemplazada) → exportación PDF/Excel y reportes.
- **Uso habitual:** Trabajo diario en oficina desde escritorio, con consultas puntuales en dispositivos móviles.

## Capabilities and Constraints

- **Bloqueo compartido por empresa-cliente-producto:** Plazo configurable por empresa (10 días por defecto). Cualquier desbloqueo forzado requiere un motivo obligatorio (10 a 2 000 caracteres) y queda registrado en `product_unlocks` con usuario, motivo y fecha/hora.
- **Límite de formato de cotización:** Cada cotización admite hasta **20 líneas** (incluidos los repuestos). Las valorizaciones pueden superar las 20 líneas, mostrando advertencia previa.
- **Separación por empleado y supervisión por área (en implementación):** Cada empleado gestiona sus propios registros; los encargados supervisan su área y los administradores operan según permisos.
- **Moneda e impuestos:** Conversión entre PEN y USD usando el tipo de cambio configurado e IGV por empresa, conservando instantáneas de precios, cliente y parámetros en cada valorización y cotización.
- **Copia de interfaz:** Español claro y operativo, sin exponer nombres internos de modelos o tablas al usuario final (reglas en `.agents/skills/orbit-ui-copy/SKILL.md`).

## Brand Commitments

- **Nombre:** JUNOVA (módulo Cotización).
- **Idioma:** Español.
- **Identidad visual existente:** Tipografía Plus Jakarta Sans, acento cian JUNOVA (`--orbit-cyan`) sobre superficies claras/oscuras (`--panel-*`), preservando la consistencia del panel existente.

## Evidence on Hand

- Repositorio Laravel + Filament en `c:\Users\Usuario\juse` con módulos activos, catálogos maestro/empresa, exportadores PDF/Excel y suite de pruebas automatizadas (`tests/Feature/ValuationWorkflowTest.php`, `tests/Feature/QuotationWorkflowTest.php`).
- Reglas de redacción de interfaz en `.agents/skills/orbit-ui-copy/SKILL.md`.

## Product Principles

1. **Claridad operativa sobre densidad:** Mostrar primero los datos, estados y acciones que el empleado necesita para decidir su siguiente paso.
2. **Prevención antes del error:** Advertir límites (como el tope de 20 líneas) y bloqueos antes de que el usuario intente guardar o cotizar.
3. **Trazabilidad sin fricción:** Registrar fechas comerciales, fechas reales de sistema, responsables y motivos de desbloqueo de forma transparente.
4. **Aislamiento y control:** Respetar los límites por empresa, empleado y área en cada lista, detalle y reporte.

## Accessibility & Inclusion

- Soporte para modo claro y oscuro (`--panel-*`), contraste legible en etiquetas/estados y diseño adaptable para consultas puntuales en pantallas móviles.
