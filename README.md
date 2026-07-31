# PROFIT GYM

Sistema de gestión integral para el gimnasio **PROFIT GYM**. Administra socios, pagos, asistencias y más desde una interfaz web moderna con tema oscuro.

## Funcionalidades

- **Dashboard** — Estadísticas en tiempo real: socios activos, pagos pendientes, asistencia diaria, gráficos de ingresos y horarios concurridos
- **Gestión de Socios** — Alta, baja, edición y búsqueda de miembros. Tipos de membresía: regular ($30.000) y universitario ($25.000)
- **Control de Pagos** — Registro de pagos en efectivo o MercadoPago. Actualización automática del estado de membresía
- **Sistema de Asistencia** — Check-in por kiosk autogestionado (DNI) o por recepcionista
- **Panel de Recepción** — Interfaz optimizada para recepcionistas: búsqueda por DNI, renovación de membresías, registro rápido
- **Kiosk de Autoatención** — App React con animaciones GSAP para que los socios se registren ingresando su DNI
- **Exportación CSV** — Exportar socios, pagos y asistencias a formato CSV
- **Registro de Auditoría** — Toda acción queda registrada con usuario, fecha y detalles
- **Seguridad** — CSRF, rate limiting, headers de seguridad, hashing bcrypt, sesiones seguras

## Stack Tecnológico

| Capa | Tecnología |
|------|------------|
| Backend | PHP 8.x (vanilla, sin framework) |
| Base de datos | MySQL / MariaDB |
| Frontend Admin/Recepción | HTML, SCSS, Chart.js, Tabler Icons |
| Kiosk | React 19, TypeScript, Vite 8, Tailwind CSS 4, GSAP |

## Estructura del Proyecto

```
GYM/
├── admin/              # Panel de administración (dueño)
│   ├── dashboard.php   # Panel principal con estadísticas
│   ├── socios.php      # ABM de socios
│   ├── socio.php       # Perfil de un socio
│   ├── pagos.php       # Registro de pagos
│   ├── asistencias.php # Registro de asistencias
│   ├── auditoria.php   # Log de auditoría
│   └── exportar.php    # Exportación CSV
├── api/                # Endpoints JSON para el kiosk
│   ├── checkin.php     # API de check-in por DNI
│   └── logout.php      # Cierre de sesión
├── assets/             # Estilos CSS/SCSS
├── config/             # Configuración y conexión a BD
├── includes/           # Login y componentes compartidos
├── kiosk/              # App React de autoatención
├── recepcion/          # Panel de recepción
└── sql/                # Schema de BD e instalador
```

## Requisitos

- PHP 8.x con extensión PDO MySQL
- MySQL o MariaDB
- Servidor web (Apache o Nginx)
- Node.js (para desarrollo del kiosk)

## Instalación

### 1. Configurar la base de datos

Crear un archivo `.env` en la raíz del proyecto:

```env
DB_HOST=localhost
DB_NAME=profit_gym
DB_USER=profit
DB_PASS=tu_password
DB_SOCKET=/ruta/al/socket/mysql.sock
APP_DEBUG=false
```

### 2. Ejecutar el instalador

```bash
php sql/install.php
```

Esto crea la base de datos, las tablas y un usuario admin por defecto.

### 3. Configurar el servidor web

Apuntar el document root al directorio del proyecto. Las rutas esperadas son:
- `/includes/login.php` — Login principal
- `/admin/dashboard.php` — Panel de administración
- `/recepcion/` — Panel de recepción
- `/kiosk/` — Kiosk de autoatención

### 4. Kiosk (desarrollo)

```bash
cd kiosk/
npm install
npm run dev      # Servidor de desarrollo
npm run build    # Build de producción
```

### 5. Primer ingreso

Acceder al login y usar las credenciales por defecto:

| Usuario | Contraseña |
|---------|------------|
| `admin` | `admin123` |

**Cambiar la contraseña inmediatamente después del primer ingreso.**

## Roles

| Rol | Acceso |
|-----|--------|
| **Dueño** | Acceso completo: dashboard, socios, pagos, asistencias, auditoría, exportación |
| **Recepcionista** | Panel de recepción: búsqueda, registro de asistencia, renovación de membresías |

## Base de datos

- `usuarios` — Usuarios del sistema (dueño y recepcionistas)
- `socios` — Miembros del gimnasio
- `pagos` — Registro de pagos
- `asistencias` — Check-ins diarios
- `audit_log` — Registro de auditoría
