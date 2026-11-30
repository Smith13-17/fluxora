<p align="center">
  <img src="public/favicon.svg" width="72" alt="Logo de Fluxora">
</p>

<h1 align="center">Fluxora</h1>

<p align="center">
  <b>El flujo de tu inventario, en tiempo real.</b><br>
  Sistema de inventario multibodega y punto de venta para pequeños comercios.
</p>

<p align="center">
  <img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white">
  <img alt="Vue 3" src="https://img.shields.io/badge/Vue-3-42b883?logo=vuedotjs&logoColor=white">
  <img alt="Tailwind CSS 4" src="https://img.shields.io/badge/Tailwind_CSS-4-38BDF8?logo=tailwindcss&logoColor=white">
  <img alt="PHP 8.3+" src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white">
  <img alt="Tests" src="https://img.shields.io/badge/tests-18%20pasando-22c55e">
</p>

![Panel de Fluxora](docs/screenshots/panel.png)

## ¿Qué es?

Fluxora resuelve un problema muy común en tiendas y minimercados: **no saber cuánta mercancía hay en cada punto**, vender productos que ya no existen y descubrir tarde que algo se agotó.

Con Fluxora el negocio puede:

- Llevar el **stock por bodega** (bodega principal y tiendas) con historial completo de cada movimiento.
- **Vender desde un punto de venta** rápido que descuenta el inventario automáticamente.
- Recibir **alertas de stock bajo** antes de que un producto se agote.
- Ver en un **panel** las ventas del día, el valor del inventario y las ventas de la última semana.

## Funcionalidades

| Módulo | Qué hace |
| --- | --- |
| **Autenticación y roles** | Inicio de sesión con token (Laravel Sanctum). Rol **admin** (gestiona todo) y **vendedor** (solo vende y consulta). |
| **Panel** | Indicadores clave, gráfica de ventas de los últimos 7 días, productos con stock bajo y últimos movimientos. |
| **Productos** | CRUD con búsqueda, filtro por categoría y por stock bajo, paginación y detalle del stock en cada bodega. Si un producto ya tiene historial, se **desactiva** en vez de borrarse para no perder trazabilidad. |
| **Movimientos** | Entradas (compras), salidas (daños o ajustes) y **traslados entre bodegas**, con historial filtrable. |
| **Punto de venta** | Catálogo táctil, carrito con control de cantidades según el stock disponible, cliente, medio de pago y **recibo** al finalizar. |
| **Ventas** | Historial con búsqueda por número o cliente y detalle de cada venta. |

## Capturas

| Punto de venta | Recibo |
| --- | --- |
| ![Punto de venta](docs/screenshots/punto-de-venta.png) | ![Recibo de venta](docs/screenshots/recibo.png) |

| Productos | Movimientos |
| --- | --- |
| ![Productos](docs/screenshots/productos.png) | ![Movimientos](docs/screenshots/movimientos.png) |

| Ventas | Inicio de sesión |
| --- | --- |
| ![Ventas](docs/screenshots/ventas.png) | ![Inicio de sesión](docs/screenshots/login.png) |

## Decisiones técnicas

- **Sin sobreventa ni stock negativo.** Cada venta y movimiento corre dentro de una **transacción de base de datos** y bloquea la fila de stock (`lockForUpdate`). Si dos cajeros venden el último producto al mismo tiempo, solo una venta pasa y la otra recibe un mensaje claro: *"Stock insuficiente…"*.
- **Lógica de negocio en servicios.** `InventoryService` y `SaleService` concentran las reglas; los controladores solo reciben la petición y responden. Así la lógica se puede probar y reutilizar.
- **Validación y permisos con Form Requests**, y respuestas JSON consistentes con **API Resources**.
- **Precios tomados del servidor.** El total de la venta se calcula en el backend con el precio vigente, nunca con lo que envía el navegador.
- **Trazabilidad.** Toda variación de stock queda registrada en `inventory_movements` (quién, cuándo, de qué bodega a cuál y por qué).
- **SPA con Vue 3 + Vue Router** servida por Laravel, con carga diferida de páginas e interceptores de Axios para el token y la sesión expirada.
- **Pruebas automatizadas** de autenticación, permisos, productos, movimientos, ventas y panel.

## Stack

- **Backend:** PHP 8.3+, Laravel 13, Laravel Sanctum, Eloquent ORM, SQLite (compatible con MySQL/PostgreSQL)
- **Frontend:** Vue 3 (Composition API), Vue Router, Axios, Tailwind CSS 4, Vite
- **Pruebas:** PHPUnit

## Estructura principal

```
app/
├── Http/
│   ├── Controllers/Api/   # Auth, Dashboard, Catalog, Product, Movement, Sale
│   ├── Requests/          # Validación y permisos (ProductRequest, MovementRequest, SaleRequest)
│   └── Resources/         # Formato de las respuestas JSON
├── Models/                # Product, Stock, Warehouse, Category, InventoryMovement, Sale, SaleItem
└── Services/              # InventoryService y SaleService (reglas de negocio)
resources/js/
├── pages/                 # Login, Dashboard, Products, Movements, Pos, Sales
├── components/            # Modal, Receipt, Logo
├── api.js · auth.js · router.js · format.js
tests/Feature/             # Pruebas de la API
```

## Instalación local

Requisitos: **PHP 8.3+**, **Composer** y **Node.js 20+**.

```bash
git clone https://github.com/Smith13-17/fluxora.git
cd fluxora

composer install
cp .env.example .env          # En Windows PowerShell: copy .env.example .env
php artisan key:generate

# Base de datos SQLite con datos de demostración
touch database/database.sqlite   # En Windows PowerShell: New-Item database/database.sqlite
php artisan migrate --seed

npm install
npm run build

php artisan serve
```

Abre <http://localhost:8000>.

### Usuarios de demostración

| Rol | Correo | Contraseña |
| --- | --- | --- |
| Administrador | `admin@fluxora.test` | `password` |
| Vendedor | `vendedor@fluxora.test` | `password` |

Los datos de ejemplo incluyen 3 bodegas, 5 categorías, 20 productos y ventas repartidas en la última semana.

## Pruebas

```bash
php artisan test
```

## API

Todas las rutas (excepto `login`) requieren el encabezado `Authorization: Bearer <token>`.

| Método | Ruta | Descripción |
| --- | --- | --- |
| `POST` | `/api/login` | Inicia sesión y devuelve el token |
| `GET` | `/api/me` | Usuario autenticado |
| `POST` | `/api/logout` | Cierra la sesión |
| `GET` | `/api/dashboard` | Indicadores del panel |
| `GET` / `POST` | `/api/categories` | Listar / crear categorías (crear: admin) |
| `GET` / `POST` | `/api/warehouses` | Listar / crear bodegas (crear: admin) |
| `GET` | `/api/products` | Listar con filtros `search`, `category_id`, `low_stock`, `only_active` |
| `POST` / `PUT` / `DELETE` | `/api/products/{id}` | Crear, editar, eliminar o desactivar (admin) |
| `GET` / `POST` | `/api/movements` | Historial / registrar entrada, salida o traslado (registrar: admin) |
| `GET` | `/api/sales` | Historial de ventas |
| `GET` | `/api/sales/{id}` | Detalle de una venta |
| `POST` | `/api/sales` | Registrar una venta |

## Próximas mejoras

- Reportes exportables a Excel/PDF.
- Lector de código de barras en el punto de venta.
- Gestión de proveedores y órdenes de compra.
- Despliegue con Docker.

## Autor

**Marlon Sandino** · Desarrollador Full Stack (Laravel · Vue · React)
[LinkedIn](https://www.linkedin.com/in/marlon-smith-sandino-serrato-13053a335/) · [GitHub](https://github.com/Smith13-17)

## Licencia

Distribuido bajo la licencia MIT. Ver [LICENSE](LICENSE).
