# User Management — Prueba técnica Senior Laravel + React

API REST en **Laravel 13 / PHP 8.4** para autenticar y administrar usuarios, con frontend **React 19 + TypeScript** (SPA) y **PostgreSQL 17**. Todo corre en Docker.

El backend vive en `src/` (namespace `UserManagement\`) con **DDD** (Domain / Application / Infrastructure). Las decisiones de arquitectura, los riesgos y lo pendiente están en [`docs/`](docs).

| Documento | Contenido |
|---|---|
| [docs/DECISIONES.md](docs/DECISIONES.md) | Arquitectura y justificación de cada decisión técnica |
| [docs/API.md](docs/API.md) | Endpoints, contrato de respuestas y códigos HTTP |
| [docs/BASE_DE_DATOS.md](docs/BASE_DE_DATOS.md) | Modelo, restricciones, índices, función almacenada, EXPLAIN y migración a otros motores |
| [docs/PENDIENTES.md](docs/PENDIENTES.md) | Riesgos, limitaciones, requisitos pendientes y propuesta de commits |
| [docs/evidencias/](docs/evidencias) | Salidas de pruebas, concurrencia y planes de ejecución |

---

## 1. Requisitos

- Linux (probado en Ubuntu) con **Docker 24+** y **Docker Compose v2**.
- Puertos libres: `8000` (app), `5173` (Vite), `5432` (PostgreSQL), `1025`/`8025` (Mailpit). Se pueden cambiar en `.env` (`APP_PORT`, `VITE_PORT`, `FORWARD_DB_PORT`, ...).

No hace falta PHP, Composer ni Node en el equipo: todo se ejecuta en contenedores.

## 2. Instalación (desarrollo)

```bash
git clone <repo> user-management && cd user-management
cp .env.example .env

# Si su usuario no es UID/GID 1000, expórtelos para evitar problemas de permisos en el volumen:
export UID=$(id -u) GID=$(id -g)

docker compose up -d --build
```

En el primer arranque el contenedor `app` (ver `etc/entrypoint/dev.sh`):

1. Instala dependencias de Composer si falta `vendor/`.
2. Genera `APP_KEY` si está vacía.
3. Ejecuta las migraciones.

Después, cargue los datos de prueba:

```bash
docker compose exec app php artisan db:seed
```

| Servicio | URL |
|---|---|
| Aplicación (SPA + API) | http://localhost:8000 |
| API | http://localhost:8000/api/v1 |
| Mailpit (correos de recuperación) | http://localhost:8025 |
| Healthcheck | http://localhost:8000/up |

> La base de datos de pruebas `user_management_testing` se crea con `etc/postgres/init.sh` **solo al crear el volumen**. Si el volumen ya existía:
> `docker compose exec postgres psql -U laravel -d user_management -c "CREATE DATABASE user_management_testing"`

### Credenciales de prueba

| Rol | Usuario | Correo | Contraseña | Estado |
|---|---|---|---|---|
| Administrador | `Admin2026` | `atorresv@mail.com` | `Admin#2026` | Activo |
| Administrador | `Admin2027` | `lortegap@mail.com` | `Admin#2026` | Activo (para probar que un admin no puede modificar a otro) |
| Usuario | `JPiguave01` | `jpiguavel@mail.com` | `Usuario#2026` | Activo (ejemplo del enunciado) |
| Usuario | `JPiguave02` | `jpiguavel1@mail.com` | `Usuario#2026` | Activo (mismo correo base, con sufijo) |
| Usuario | `CMendoza01` | `cmendozar@mail.com` | `Usuario#2026` | Activo |
| Usuario | `MCastro01` | `mcastrod@mail.com` | `Usuario#2026` | **Bloqueado** (para probar el desbloqueo) |
| Usuario | `PVera2024` | `pveram@mail.com` | `Usuario#2026` | Inactivo |

Se puede iniciar sesión con el **usuario o el correo**.

## 3. Comandos frecuentes

```bash
# Migraciones
docker compose exec app php artisan migrate               # aplica migraciones pendientes
docker compose exec app php artisan migrate:fresh --seed  # recrea la BD con datos de prueba
docker compose exec app php artisan migrate:status

# Datos de volumen (50.000 usuarios, 200.000 eventos) para analizar planes de ejecución
docker compose exec app php artisan db:seed --class=VolumeSeeder

# Consola de la BD
docker compose exec postgres psql -U laravel -d user_management

# Frontend
docker compose logs -f vite                               # servidor de desarrollo (HMR)
docker run --rm -u node -w /app -v "$PWD":/app node:24-alpine npm run types   # chequeo de TypeScript
docker run --rm -u node -w /app -v "$PWD":/app node:24-alpine npm run build   # build de producción
```

## 4. Pruebas automatizadas

```bash
docker compose exec app php artisan test                   # todas (unitarias + feature/integración)
docker compose exec app php artisan test --testsuite=Unit  # dominio, sin BD
docker compose exec app php artisan test --filter=LoginTest
docker compose exec app vendor/bin/pint --test             # estilo de código
```

Las pruebas *feature* corren contra **PostgreSQL real** (`user_management_testing`), no contra SQLite. La función almacenada, los índices parciales, `FOR UPDATE` y los advisory locks forman parte de lo que se prueba.

| Caso crítico | Prueba |
|---|---|
| Login por correo/usuario, mensaje genérico, sesión única, expiración, logout | `tests/Feature/Auth/LoginTest.php` |
| Bloqueo al 3.er intento y desbloqueo por admin | `tests/Feature/Auth/LoginTest.php`, `tests/Unit/Domain/User/UserLockoutTest.php` |
| Recuperación de contraseña (antienumeración, un solo uso, vencimiento) | `tests/Feature/Auth/PasswordResetTest.php` |
| Permisos por rol y propietario | `tests/Feature/Users/UserPermissionsTest.php`, `tests/Unit/Domain/Service/UserAccessPolicyTest.php` |
| Duplicidad (sufijo de correo, identificación, usuario) | `tests/Feature/Users/UserDuplicatesTest.php` |
| CRUD de personas (con y sin cuenta, permisos, eliminación) | `tests/Feature/Persons/PersonsTest.php` |
| **Integración con BD y concurrencia** (dos conexiones reales) | `tests/Feature/Integration/ConcurrencyGuaranteesTest.php` |
| Carga masiva (errores por fila, idempotencia) | `tests/Feature/Users/ImportUsersTest.php` |
| Reglas de negocio (Value Objects) | `tests/Unit/Domain/ValueObject/*` |

### Evidencia de concurrencia contra el servidor real

```bash
docker compose exec app php artisan migrate:fresh --seed
scripts/concurrency-login.sh     # 5 logins simultáneos del mismo usuario -> 1 x 200, 4 x 409
scripts/concurrency-email.sh 8   # 8 altas simultáneas "Juan Alberto Piguave Loor" -> 8 correos distintos
```

Las salidas obtenidas están en [`docs/evidencias/`](docs/evidencias).

## 5. Linux: permisos y diagnóstico

### Permisos

Laravel necesita escribir en `storage/` y `bootstrap/cache/`.

- **Desarrollo:** el contenedor corre con su mismo UID/GID (argumentos `UID`/`GID` del `Dockerfile.dev`), así que los archivos creados en el volumen quedan a su nombre.
- **Si algo quedó con otro dueño** (por ejemplo, de una ejecución previa como root):

  ```bash
  sudo chown -R "$(id -u)":"$(id -g)" storage bootstrap/cache
  chmod -R ug+rwX storage bootstrap/cache
  ```

- **Producción:** la imagen corre como `www-data` y solo `storage/` y `bootstrap/cache/` son escribibles.

### Logs

```bash
docker compose ps                               # estado y healthcheck de cada servicio
docker compose logs -f app                      # servidor (FrankenPHP/Caddy) y entrypoint
docker compose logs --tail=100 postgres         # errores de la BD
tail -f storage/logs/laravel.log                # errores de la aplicación (desarrollo)
grep -n "local.ERROR" storage/logs/laravel.log | tail
docker compose exec app php artisan pail        # logs en vivo con filtros (desarrollo)
```

- **En producción** el log de Laravel va a `stderr` (`LOG_CHANNEL=stderr`): se lee con `docker logs <contenedor>`.
- **Errores de negocio** (credenciales inválidas, 403, 409...) **no se registran** como errores: son respuestas esperadas.
- **Auditoría funcional:** se consulta en la BD.

```sql
-- Últimos eventos de autenticación
SELECT occurred_at, event, successful, identifier, ip_address FROM auth_events ORDER BY id DESC LIMIT 20;
-- Acciones administrativas (sin secretos)
SELECT occurred_at, actor_user_id, action, target_id, changes FROM audit_logs ORDER BY id DESC LIMIT 20;
```

## 6. Producción

```bash
docker build -t user-management .
docker run -d -p 8080:8080 \
  -e APP_KEY=base64:... -e APP_URL=https://midominio \
  -e DB_HOST=... -e DB_DATABASE=... -e DB_USERNAME=... -e DB_PASSWORD=... \
  -e MAIL_HOST=... -e MAIL_PORT=... \
  user-management
docker exec <contenedor> php artisan migrate --force
```

La imagen se construye en varias etapas:

1. Dependencias de Composer sin las de desarrollo.
2. Build de Vite con Node 24.
3. Imagen final con FrankenPHP en el puerto 8080 y usuario `www-data`.

Al arrancar ejecuta `php artisan optimize` y tiene un healthcheck en `/up`.

## 7. Estructura

```
src/                              # PSR-4: UserManagement\ → src/
├── Shared/                       # Kernel compartido: errores de dominio, transacciones, reloj, contrato HTTP
├── Domain/                       # Entidades, Value Objects, reglas, puertos (interfaces) — sin Laravel
├── Application/                  # Casos de uso (Command + Handler) e interfaces de consultas
└── Infrastructure/               # HTTP (controladores, requests, middleware), Eloquent, SQL, correo, provider, rutas
resources/js/                     # SPA React + TypeScript
database/migrations · seeders · factories · sql/   # Migraciones, datos y scripts SQL entregables
etc/                              # Configuración de PHP, FrankenPHP, Postgres y entrypoints
tests/Unit · tests/Feature        # Pruebas de dominio y de API/integración
scripts/                          # Evidencias de concurrencia
```
