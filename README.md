# Brosteria Ceci

Sistema web para la gestión y venta online de una broastería. Incluye una tienda para clientes (catálogo, carrito, pedidos) y un panel de administración para gestionar productos, categorías, pedidos y ventas.

![Vista previa del sistema](./brosteria1.jpeg)
![Vista previa del sistema](./brosteria2.jpeg)
![Vista previa del sistema](./brosteria3.jpeg)
![Vista previa del sistema](./brosteria4.jpeg)

## Descripción

Brosteria Ceci es una aplicación web desarrollada en **PHP** con base de datos **MySQL**, estructurada en dos módulos principales:

- **Cliente (`client/`)**: tienda online donde el cliente puede registrarse, ver el menú por categorías, agregar productos al carrito, realizar el checkout y consultar el historial de sus pedidos.
- **Administración (`admin/`)**: panel privado para gestionar el catálogo de productos y categorías, dar seguimiento a los pedidos y registrar ventas.

## Características

### Módulo cliente
- Registro e inicio de sesión (`auth_register.php`, `auth_login.php`)
- Home y menú de productos, general y por categoría (`home.php`, `menu_all.php`, `menu_category.php`)
- Vista rápida de producto (`quick_view.php`)
- Carrito de compras: agregar/quitar productos y ver el carrito (`cart_actions.php`, `cart_view.php`)
- Checkout de pedido (`cart_checkout.php`)
- Perfil de cuenta y edición de datos (`account_profile.php`, `update_profile.php`)
- Historial de pedidos del cliente (`account_orders.php`)

### Módulo administración
- Login independiente para administradores (`auth_admin_login.php`)
- Dashboard general (`dashboard.php`)
- CRUD de categorías (`categorias/`: nuevo, editar, eliminar, guardar, listar)
- CRUD de productos (`productos/`: nuevo, editar, eliminar, guardar, listar)
- Gestión de pedidos: creación, edición, cambio de estado y detalle (`pedidos/`)
- Registro y listado de ventas (`ventas/`)

## Arquitectura

```
brosteria-ceci/
├── admin/              # Panel de administración
│   ├── categorias/     # CRUD de categorías
│   ├── pedidos/        # Gestión de pedidos
│   ├── productos/      # CRUD de productos
│   ├── ventas/         # Registro y listado de ventas
│   ├── dashboard.php
│   ├── header.php / footer.php
│   ├── auth_admin_login.php
│   └── logout_admin.php
├── client/              # Tienda para clientes
│   ├── home.php
│   ├── menu_all.php / menu_category.php
│   ├── quick_view.php
│   ├── cart_view.php / cart_actions.php / cart_checkout.php
│   ├── account_profile.php / update_profile.php / account_orders.php
│   └── auth_login.php / auth_register.php
├── includes/            # Núcleo compartido de la aplicación
│   ├── config.php       # Configuración de BD y de la app
│   ├── database.php     # Conexión PDO a MySQL
│   ├── functions.php    # Funciones auxiliares
│   ├── validate_admin.php
│   ├── login.php / logout.php
│   ├── header.php / footer.php
│   └── about.php / contact.php / alerts.php
├── assets/              # Recursos estáticos
│   ├── css/
│   ├── js/
│   └── images/
└── database/
    └── brosteria.sql    # Script de creación de la base de datos
```

## Base de datos

El script `database/brosteria.sql` crea la base de datos `brosteria` en MySQL, con las siguientes tablas:

`usuario`, `rol`, `permiso`, `cliente`, `categoria`, `producto`, `carrito`, `item_carrito`, `pedido`, `item_pedido`, `venta`.

## Tecnologías

- **Backend:** PHP (con PDO para acceso a datos)
- **Base de datos:** MySQL (charset `utf8mb4`)
- **Frontend:** HTML, CSS y JavaScript (`assets/css`, `assets/js`)
- **Sesiones:** manejo de sesión seguro (`cookie_httponly`, `use_strict_mode`)
- **Zona horaria:** `America/Lima`

## Requisitos

- PHP 7.4+ con extensión PDO MySQL habilitada
- MySQL / MariaDB
- Servidor local tipo XAMPP, WAMP o Laragon (el proyecto está pensado para correr en `http://localhost/BROSTERIA-CECI`)

## Instalación

1. Clona el repositorio dentro de tu carpeta de servidor local (por ejemplo, `htdocs` en XAMPP):
   ```bash
   git clone https://github.com/MerDark0/brosteria-ceci.git
   ```
2. Crea la base de datos `brosteria` en MySQL y ejecuta el script `database/brosteria.sql` para generar las tablas.
3. Revisa `includes/config.php` y ajusta las credenciales de conexión si no usas las de un entorno local por defecto (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`).
4. Levanta tu servidor local (Apache/MySQL) y accede a la carpeta del proyecto desde el navegador, por ejemplo:
   ```
   http://localhost/brosteria-ceci/client/home.php
   ```
   Para el panel de administración:
   ```
   http://localhost/brosteria-ceci/admin/auth_admin_login.php
   ```

## Autor

Proyecto desarrollado por [MerDark0](https://github.com/MerDark0).