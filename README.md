# Directorio de Negocios Online

## Descripción
Sistema completo de directorio de negocios online con panel de administración y gestión de clientes.

## Características Principales
- ✅ Página principal con carrusel de negocios destacados
- ✅ Sistema de categorías y búsqueda
- ✅ Páginas individuales de negocios
- ✅ Sistema de reservas y contacto
- ✅ Panel de administración completo
- ✅ Panel de clientes para gestión de negocios
- ✅ Sistema de planes y suscripciones
- ✅ Subida múltiple de fotos
- ✅ Sistema de reseñas
- ✅ Gestión de mensajes y solicitudes



### Panel de Administración
- **URL:** `/admin/login_admin.php`

## Estructura del Proyecto

```
/
├── index.php                # Página principal
├── header.php               # Header común
├── footer.php               # Footer común
├── css/estilos.css          # Estilos generales
├── js/scripts.js            # Scripts JavaScript
├── img/                     # Imágenes de negocios
├── categorias.php           # Página de categorías
├── negocio.php              # Detalle de negocio
├── reserva.php              # Formulario de reserva
├── planes.php               # Página de planes
├── solicitud_plan.php       # Solicitudes de planes
├── login_cliente.php        # Login clientes
├── panel_cliente.php        # Panel de clientes
├── editar_negocio.php       # Edición de negocios
├── agregar_resena.php       # Sistema de reseñas
├── logout.php               # Cerrar sesión
├── admin/                   # Panel de administración
│   ├── login_admin.php
│   ├── panel_admin.php
│   ├── usuarios.php
│   ├── negocios.php
│   ├── solicitudes_planes.php
│   └── estadisticas.php
└── includes/                # Archivos de configuración
    ├── conexion.php
    ├── funciones.php
    └── auth.php
```

## Funcionalidades del Administrador
- Gestión completa de usuarios y clientes
- Gestión de negocios y categorías
- Visualización de estadísticas
- Gestión de solicitudes de planes
- Control de contenido destacado

## Funcionalidades de Clientes
- Registro automático al crear negocio
- Gestión de múltiples negocios
- Subida de fotos (según plan)
- Visualización de mensajes recibidos
- Edición de información de negocios
