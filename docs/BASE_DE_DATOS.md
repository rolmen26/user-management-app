# Base de datos (PostgreSQL 17)

| Fuente | Contenido |
|---|---|
| `database/migrations/` | Fuente de verdad del esquema |
| `database/sql/schema.sql` | Esquema completo generado con `pg_dump --schema-only` (equivale a `php artisan migrate`) |
| `database/sql/seed_demo.sql` | Roles, menú y cuentas de prueba |
| `database/sql/functions/next_available_email.sql` | Función almacenada; la migración la carga desde este archivo para tener una sola versión |

## Modelo

Se tomó como base el diagrama del enunciado, con estos cambios:

| Diagrama | Implementación | Motivo |
|---|---|---|
| `Persona` | `persons` | Nombres en inglés y snake_case, como el resto del código |
| `usuarios` | `users` + `person_id UNIQUE` | "Una persona solo puede tener una cuenta" |
| `usuarios.SessionActive` | **Se eliminó** | Se deriva de `user_sessions` (`ended_at IS NULL`): guardarla duplicaría la verdad |
| `usuarios.Status` | `status` `enum` (`ACTIVE`/`INACTIVE`/`BLOCKED`) + `failed_attempts` | Bloqueo por intentos |
| `Sessions` | `user_sessions` (+ `token_hash`, `expires_at`, `end_reason`, IP, agente) | Es también el almacén de tokens (ver DECISIONES §4) |
| `Rol`, `rol_usuarios` | `roles`, `role_user` | — |
| `RolOpciones`, `rol_rolOpciones` | `role_options` (+ `path`, `icon`, `sort_order`), `role_role_option` | Menú cargado desde la BD según el rol |
| — | `auth_events`, `audit_logs` | Auditoría de autenticación y de acciones administrativas |
| — | `password_reset_tokens` (hash, vencimiento, `used_at`) | Recuperación con token de un solo uso |

Todas las fechas son `timestamptz`. `persons` y `users` usan **eliminación lógica** (`deleted_at`).

## Restricciones e índices

### Unicidad

| Restricción / índice | Garantiza |
|---|---|
| `persons.identification UNIQUE` | Identificación única (el formato lo valida el dominio) |
| `users.person_id UNIQUE` | Una cuenta por persona |
| `UNIQUE (lower(username))`, `UNIQUE (email)` | Unicidad sin distinguir mayúsculas (el correo se guarda siempre en minúsculas); aplica también a registros eliminados, para que nunca se reutilicen |
| `status`, `end_reason` como `enum` | PostgreSQL crea la restricción `CHECK` con los valores permitidos |
| `user_sessions (user_id) WHERE ended_at IS NULL` — **único parcial** | Una sola sesión abierta por usuario, aun con carreras |
| `user_sessions.token_hash UNIQUE`, `password_reset_tokens.token_hash UNIQUE` | Búsqueda del token por índice |

### Consultas

| Índice | Consulta que acelera |
|---|---|
| `users (status, created_at)` | Listado filtrado por estado y ordenado por fecha |
| `user_sessions (user_id, started_at)` | Última sesión (bienvenida) |
| `auth_events (user_id, event, occurred_at)` | Intentos fallidos de un usuario (bienvenida) |
| `auth_events (event, occurred_at)` | Indicadores del dashboard |

Las FK usan `RESTRICT` desde `users` hacia `persons`, `CASCADE` en las tablas pivote y de sesiones, y `SET NULL` en la auditoría (el historial no se pierde).

## Migraciones: Schema Builder y las tres excepciones

Las tablas se crean con **migraciones de Laravel (Schema Builder)**: `Schema::create`, `foreignId()->constrained()`, `unique()`, `index()`, `enum()`, `softDeletesTz()`… El archivo `database/sql/schema.sql` no crea nada: es la exportación del esquema resultante que pide la entrega.

Solo tres cosas usan SQL, porque el Schema Builder de Laravel 13 no las soporta, y las tres tienen una razón de negocio:

| SQL en migración | Por qué no puede ser Schema Builder | Para qué |
|---|---|---|
| `CREATE UNIQUE INDEX ... ON user_sessions (user_id) WHERE ended_at IS NULL` | No existen índices parciales (`WHERE`) | Garantiza en la BD **una sola sesión activa por usuario**, aun con logins simultáneos |
| `CREATE UNIQUE INDEX ... ON users (lower(username))` | No existen índices únicos sobre expresiones | Usuario **único sin distinguir mayúsculas** (`JPiguave01` = `jpiguave01`) sin perder cómo lo escribió la persona |
| `CREATE FUNCTION next_available_email(...)` | Laravel no crea funciones | Requisito del enunciado (al menos una función o procedimiento) y correo único ante concurrencia |

Las reglas de formato (identificación, usuario, contraseña) **no** se repiten en la BD: viven en los Value Objects del dominio (fuente única) y tienen sus propias pruebas.

## Función almacenada: `next_available_email(local, domain)`

1. Valida que la parte local sea `[a-z]+`; así no se puede inyectar nada en la expresión regular.
2. Toma `pg_advisory_xact_lock(hashtext(local@domain))`, que serializa las altas con el mismo nombre base hasta el fin de la transacción.
3. Si el correo base está libre, lo devuelve. Si no, calcula `max(sufijo) + 1` entre los correos `^local[0-9]+@`.

**Debe llamarse en la misma transacción que inserta el usuario**, y así ocurre en `CreateUserHandler`.

**Prueba:** `ConcurrencyGuaranteesTest::test_concurrent_email_generation_is_serialized_and_gets_a_suffix`. Mientras la conexión A tiene el lock, B recibe `lock_timeout` (55P03); cuando A confirma, B obtiene `...1@`.

## Justificación de un índice con el plan de ejecución

**Consulta** (pantalla de bienvenida, intentos fallidos recientes de un usuario), con datos de volumen (`VolumeSeeder`: 50.015 usuarios, 200.002 eventos, 150.001 sesiones):

```sql
SELECT occurred_at, ip_address FROM auth_events
 WHERE user_id = 25000 AND event = 'LOGIN_FAILED'
 ORDER BY occurred_at DESC LIMIT 5;
```

| | Con `auth_events(user_id, event, occurred_at)` | Sin el índice |
|---|---|---|
| Plan | `Index Scan Backward` (filtra y entrega ya ordenado) | `Bitmap Heap Scan` por `event` + `Filter user_id` + `Sort` |
| Filas descartadas | 0 | **49.999** |
| Buffers | **8** | 691 |
| Tiempo | **0,081 ms** | 4,779 ms (~59× más) |

**Conclusión:** el orden de columnas `(user_id, event, occurred_at)` resuelve la igualdad de las dos primeras y aprovecha la tercera para el `ORDER BY ... DESC LIMIT` sin ordenar. Sin él, el costo crece con el total de eventos del sistema, no con los del usuario.

El listado de usuarios filtrado por estado usa `users_status_created_at_index` (0,13 ms).

Salida completa: [`evidencias/explain-analyze.txt`](evidencias/explain-analyze.txt). Para reproducirla:

```bash
docker compose exec app php artisan db:seed --class=VolumeSeeder
docker compose exec postgres psql -U laravel -d user_management
```

## Transacciones, eliminación lógica y consultas parametrizadas

- **Transacciones** (vía el puerto `TransactionManager`, con reintento ante *deadlock*): login, alta, edición, eliminación, desbloqueo, revocación, emisión y consumo del token de recuperación. Cada fila de la carga masiva usa su propia transacción.
- **Bloqueos pesimistas** (`lockForUpdate`) sobre el usuario y el token de recuperación.
- **Eliminación lógica** en `persons` y `users`. Las consultas de lectura filtran `deleted_at IS NULL`. Los índices únicos incluyen los eliminados a propósito.
- **Consultas parametrizadas:** todo valor viaja como *binding* (Eloquent y `?` en las pocas consultas con SQL). Las columnas del `ORDER BY` salen de una lista blanca. En la búsqueda con `LIKE` se escapan `%` y `_`.

## Migración a MySQL 8 o SQL Server

El dominio y la aplicación no cambian: solo los adaptadores de `Infrastructure/Persistence` y las migraciones con SQL específico.

| Característica PostgreSQL | MySQL 8 | SQL Server |
|---|---|---|
| Índice único **parcial** `WHERE ended_at IS NULL` | No existe. Columna generada `open_marker = IF(ended_at IS NULL, user_id, NULL)` + `UNIQUE(open_marker)` (los NULL no colisionan) | **Índice filtrado**: `CREATE UNIQUE INDEX ... WHERE ended_at IS NULL` |
| Índice por expresión `lower(username)` | Índice funcional `((lower(username)))` (8.0.13+) o colación `_ci` (insensible a mayúsculas por defecto) | Columna calculada persistida + índice, o colación `CI` |
| `enum` de Laravel (`varchar` + `CHECK`) | `ENUM` nativo | `NVARCHAR` + `CHECK` (Laravel lo genera) |
| `pg_advisory_xact_lock` | `GET_LOCK('email:jpiguavel', 5)` / `RELEASE_LOCK` (por sesión, no por transacción: liberar en `finally`) | `sp_getapplock @Resource=..., @LockOwner='Transaction'` (equivalente exacto) |
| Función PL/pgSQL | `CREATE PROCEDURE ... OUT p_email` (o `FUNCTION` con `READS SQL DATA`) | `CREATE PROCEDURE` con `OUTPUT` (las funciones no pueden tomar locks) |
| `regexp_match` para el sufijo | `REGEXP_SUBSTR(email, '[0-9]+(?=@)')` o `SUBSTRING` + `CAST` | `SUBSTRING`/`PATINDEX` + `TRY_CAST` |
| `timestamptz` | `DATETIME(6)` guardando UTC (convención de la app) o `TIMESTAMP` | `DATETIMEOFFSET` o `DATETIME2` en UTC |
| `jsonb` | `JSON` | `NVARCHAR(MAX)` + `ISJSON()` en un `CHECK` |
| `LIMIT/OFFSET` | Igual | `OFFSET ... FETCH NEXT` (Laravel lo genera) |
| `SELECT ... FOR UPDATE` | Igual (InnoDB) | `WITH (UPDLOCK, ROWLOCK)` (Laravel lo genera con `lockForUpdate`) |
| Booleanos | `TINYINT(1)` | `BIT` |
| Código de error de unicidad (`23505`) | `1062` | `2627` / `2601` (Laravel lo normaliza en `UniqueConstraintViolationException`; los nombres de índice usados para traducir errores se mantienen) |

**Estrategia de migración:**

1. Migraciones específicas por motor para las tres piezas con SQL propio: el índice parcial, el índice sobre `lower(username)` y la función. El resto de las migraciones usa el Schema Builder y funciona igual en los tres motores.
2. Una implementación de `UniqueEmailResolver` por motor (MySQL `GET_LOCK` + procedimiento; SQL Server `sp_getapplock`).
3. Las consultas de lectura usan Eloquent (`whereLike`, `withExists`, `paginate`), que Laravel traduce a cada motor: no requieren cambios.
4. Ejecutar la misma suite de pruebas contra el nuevo motor.
