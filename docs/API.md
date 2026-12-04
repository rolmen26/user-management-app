# API REST — `/api/v1`

## Generalidades

- **Autenticación:** header `Authorization: Bearer <token>`. El token se obtiene en `POST /auth/login`.
- **Formato:** JSON (`Accept: application/json`). La carga masiva usa `multipart/form-data`.
- **Respuesta exitosa:** `{"data": ..., "meta": {...}}` (`meta` solo en listados).
- **Respuesta de error:**

```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Los datos enviados no son válidos.",
    "details": { "fields": { "username": ["El usuario debe tener entre 8 y 20 caracteres..."] } }
  }
}
```

### Códigos HTTP y de error

| HTTP | `error.code` | Cuándo |
|---|---|---|
| 401 | `INVALID_CREDENTIALS` | Usuario inexistente o contraseña incorrecta (mismo mensaje en ambos casos) |
| 401 | `UNAUTHENTICATED` | Falta el token o no existe |
| 401 | `SESSION_EXPIRED` | La sesión venció por inactividad o duración máxima |
| 401 | `SESSION_REVOKED` | La sesión se cerró: logout, revocada por un admin o por un cambio de contraseña |
| 403 | `FORBIDDEN` | Sin permiso por rol o por propietario |
| 403 | `ACCOUNT_INACTIVE` | Cuenta inactiva (solo con la contraseña correcta) |
| 404 | `USER_NOT_FOUND`, `PERSON_NOT_FOUND`, `NOT_FOUND` | Recurso inexistente |
| 409 | `ACTIVE_SESSION_EXISTS` | Ya hay una sesión activa para el usuario |
| 409 | `PERSON_HAS_ACCOUNT`, `IDENTIFICATION_TAKEN`, `USERNAME_TAKEN` | Duplicados |
| 409 | `PERSON_HAS_ACTIVE_ACCOUNT` | Se intentó eliminar una persona que tiene una cuenta vigente |
| 409 | `USER_NOT_BLOCKED` | Se intentó desbloquear una cuenta que no está bloqueada |
| 422 | `VALIDATION_ERROR`, `INVALID_RESET_TOKEN` | Datos inválidos (detalle por campo) |
| 423 | `ACCOUNT_LOCKED` | Cuenta bloqueada por intentos fallidos (solo con la contraseña correcta) |
| 429 | `TOO_MANY_REQUESTS` | Límite de intentos (login: 5/min por usuario e IP y 10/min por IP; recuperación: 5/min por IP) |
| 500 | `INTERNAL_ERROR` | Error inesperado (sin detalles internos) |

## Endpoints

### Autenticación (públicos)

| Método | Ruta | Cuerpo | Respuesta |
|---|---|---|---|
| POST | `/auth/login` | `identifier` (correo o usuario), `password` | 200 `{token, token_type, expires_at}` |
| POST | `/auth/password/forgot` | `email` | 202 (siempre el mismo mensaje) |
| POST | `/auth/password/reset` | `token`, `password`, `password_confirmation` | 200 |

El enlace del correo tiene la forma `/reset-password#token=...`. El token va en el fragmento (`#`), así que no viaja al servidor ni queda en logs de acceso. Vence a los 30 minutos y sirve una sola vez.

### Usuario autenticado

| Método | Ruta | Descripción |
|---|---|---|
| POST | `/auth/logout` | Cierra la sesión actual (204) |
| GET | `/me` | Datos de la cuenta + `activity` (última sesión anterior e intentos fallidos) |
| PATCH | `/me` | Edita los datos permitidos: `names`, `last_names`, `birth_date`, y `password` + `password_confirmation` + `current_password`. Cualquier otro campo → 403 |
| GET | `/me/menu` | Opciones de menú de sus roles (desde la tabla `role_options`) |
| GET | `/users/{id}` | El propio usuario; un administrador puede ver cualquiera |

### Solo administrador

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/users` | Listado paginado. Ver parámetros abajo |
| POST | `/users` | Alta: `names`, `last_names`, `identification`, `birth_date?`, `username`, `password`, `password_confirmation`. El correo se genera solo. 201 |
| PATCH | `/users/{id}` | Edición parcial de un usuario **común**: `names`, `last_names`, `birth_date`, `identification`, `username`, `status` (`ACTIVE`/`INACTIVE`) |
| DELETE | `/users/{id}` | Eliminación lógica de un usuario común; revoca sus sesiones. 204 |
| POST | `/users/{id}/unblock` | Desbloquea una cuenta bloqueada |
| POST | `/users/{id}/sessions/revoke` | Cierra las sesiones activas del usuario |
| POST | `/users/import` | Carga masiva CSV (campo `file`). Devuelve un reporte por fila |
| GET | `/dashboard/metrics` | Indicadores de cuentas, sesiones e intentos fallidos |

Ninguna acción de administración se puede aplicar sobre otro administrador ni sobre uno mismo (403).

### Personas (solo administrador)

Una persona puede existir sin cuenta. Su cuenta se crea después con `POST /users` usando la misma identificación: la persona se reutiliza y sigue valiendo "una persona, una cuenta".

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/persons` | Listado paginado. Cada persona incluye `account` (`null` si no tiene cuenta vigente) |
| POST | `/persons` | Alta: `names`, `last_names`, `identification`, `birth_date?`. 201 |
| GET | `/persons/{id}` | Detalle con su cuenta |
| PATCH | `/persons/{id}` | Edición parcial: `names`, `last_names`, `birth_date`, `identification`. Si la persona tiene cuenta, rigen las reglas de usuarios: no se editan los datos de otro administrador y, sobre los propios, no la identificación |
| DELETE | `/persons/{id}` | Eliminación lógica. 409 `PERSON_HAS_ACTIVE_ACCOUNT` si tiene una cuenta vigente: primero `DELETE /users/{id}` |

Parámetros de `GET /persons`:

| Parámetro | Valores |
|---|---|
| `search` | Nombre completo o identificación |
| `has_account` | `1` (con cuenta) o `0` (sin cuenta) |
| `sort` | `created_at`, `last_names`, `names`, `identification` |
| `direction` | `asc`, `desc` |
| `page`, `per_page` | Paginación; `per_page` máximo 100 |

Parámetros de `GET /users`:

| Parámetro | Valores |
|---|---|
| `search` | Texto libre: nombre, usuario, correo o identificación |
| `status` | `ACTIVE`, `INACTIVE`, `BLOCKED` |
| `role` | `ADMIN`, `USER` |
| `sort` | `created_at`, `username`, `email`, `status`, `last_login_at`, `last_names` |
| `direction` | `asc`, `desc` |
| `page`, `per_page` | Paginación; `per_page` máximo 100 |

## Ejemplo con curl

```bash
TOKEN=$(curl -s -H 'Content-Type: application/json' -X POST localhost:8000/api/v1/auth/login \
  -d '{"identifier":"Admin2026","password":"Admin#2026"}' | sed -E 's/.*"token":"([0-9a-f]+)".*/\1/')

curl -s -H "Authorization: Bearer $TOKEN" "localhost:8000/api/v1/users?search=piguave&sort=username&per_page=5"

curl -s -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' -X POST localhost:8000/api/v1/users \
  -d '{"names":"Juan Alberto","last_names":"Piguave Loor","identification":"0923456789","username":"JPiguave03","password":"Clave#2026","password_confirmation":"Clave#2026"}'
# => "email": "jpiguavel2@mail.com"

curl -s -H "Authorization: Bearer $TOKEN" -F file=@docs/samples/usuarios.csv localhost:8000/api/v1/users/import
```
