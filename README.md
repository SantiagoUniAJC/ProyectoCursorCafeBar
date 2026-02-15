# Café Bar — Panel de administración

Aplicación web para administrar un café bar, desarrollada con **Laravel 12**, **Livewire 4** y **Laravel Breeze** (autenticación).

## Requisitos

- PHP 8.2+
- Composer
- Node.js y npm
- SQLite (por defecto), MySQL o PostgreSQL

## Instalación

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed --class=CafeBarSeeder   # Datos de ejemplo (categorías, productos, mesas)
npm install && npm run build
```

## Autenticación

El panel está protegido con **Laravel Breeze**. Para acceder:

1. **Registrar un usuario**: http://localhost:8000/register  
2. **O usar el usuario de prueba** (si ejecutaste `php artisan db:seed` sin `--class`):  
   - Email: `test@example.com`  
   - Contraseña: la que definas al ejecutar el seeder (revisa `DatabaseSeeder`).

Tras iniciar sesión serás redirigido al dashboard. Cerrar sesión está disponible en el menú lateral.

## Ejecutar la aplicación

```bash
php artisan serve
```

Abre **http://localhost:8000**. Si no estás autenticado, se redirige a la página de login.

## Estructura del proyecto

- **Dashboard**: resumen de mesas, pedidos y productos.
- **Mesas**: listado y formularios para **crear** y **editar** mesas (nombre, capacidad, estado).
- **Pedidos**: listado de pedidos y **crear/cerrar cuentas**:
  - **Nuevo pedido**: elegir mesa (solo mesas sin pedido abierto), se crea el pedido y la mesa pasa a ocupada.
  - **Gestionar**: en pedidos abiertos, ver líneas, añadir productos (cantidad), quitar líneas y **Cerrar mesa / Liquidar** (pedido cerrado, mesa libre y **se descuenta del inventario** las cantidades vendidas).
- **Compras**: órdenes de compra. **Nueva orden** con líneas (producto, cantidad, costo unitario). Al **Ejecutar** una orden pendiente, sus ítems **suman al Stock actual** del inventario.
- **Inventario**: **Stock actual** por producto. Sube al ejecutar compras y baja al cerrar mesa (liquidar pedido).
- **Categorías**: listado y formularios para **crear** y **editar** categorías (nombre, slug, descripción, orden, activa).
- **Productos**: listado y formularios para **crear** y **editar** productos (categoría, nombre, precio, disponible, orden).

En Categorías, Mesas y Productos hay un botón **"Nueva..."** y en cada fila **"Editar"**; se abre un modal para guardar sin recargar la página.

## Base de datos

- `users` — Usuarios (Breeze + Laravel)
- `categories` — Categorías del menú
- `products` — Productos con precio y categoría
- `mesas` — Mesas del local
- `orders` — Pedidos (asociados a mesa y usuario)
- `order_items` — Líneas de cada pedido
- `purchases` — Órdenes de compra (pendiente / ejecutada)
- `purchase_items` — Líneas de cada compra
- `stocks` — Stock actual por producto (product_id, quantity)

## Tecnologías

- Laravel 12
- Livewire 4
- Laravel Breeze (Blade) — login, registro, recuperación de contraseña
- Tailwind CSS 4 (Vite)
- SQLite por defecto

## Próximos pasos sugeridos

- Cambiar a MySQL/PostgreSQL en producción y configurar `.env`.
