# Decisiones de arquitectura

Cada decisión indica el problema, lo que se eligió y por qué. Los principios guía fueron SOLID, DRY, KISS, YAGNI, separación de responsabilidades (SoC) y fuente única de verdad (SST).

## 1. DDD por capas dentro de `src/` (en lugar de MVC)

La estructura sigue el estilo de un servicio existente del equipo (`enrollment-services`): capas `Domain`, `Application` e `Infrastructure`, casos de uso con `Command` + `Handler` invocable, controladores de una sola acción, repositorios detrás de interfaces del dominio y un `ServiceProvider` por contexto.

| Capa | Responsabilidad | Depende de |
|---|---|---|
| **Domain** | Reglas de negocio: entidades (`User`, `Person`, `UserSession`, `PasswordResetToken`), Value Objects, `UserAccessPolicy`, `EmailLocalPartGenerator`, puertos (interfaces) | Nada (PHP puro) |
| **Application** | Orquesta casos de uso: transacciones, autorización, auditoría | Domain |
| **Infrastructure** | HTTP, Eloquent/SQL, correo, seguridad, rutas, inyección de dependencias | Application y Domain |

**Por qué:**
- Las reglas críticas (bloqueo, sesión única, permisos, generación de correo) se prueban sin HTTP ni BD (`tests/Unit`).
- Cambiar de motor de BD o de mecanismo de correo afecta un solo adaptador.
- **Costo asumido:** más archivos que un MVC clásico. Para mitigarlo se usó un solo *bounded context* más un kernel `Shared` (KISS), y no un contexto por módulo.
- **Namespace:** PSR-4 `UserManagement\` → `src/`. Como el proyecto es un único contexto, las capas viven directo en `src/` (`UserManagement\Domain\...`, `UserManagement\Application\...`, `UserManagement\Infrastructure\...`, `UserManagement\Shared\...`), sin repetir el nombre del contexto. Si apareciera un segundo contexto, se movería a `src/<Contexto>/`.

**Diferencia con el proyecto de referencia:** allí los controladores capturan `Throwable` y devuelven `$e->getMessage()` (riesgo de filtrar detalles internos). Aquí **los controladores no capturan excepciones**: un único `ApiExceptionRenderer` traduce los errores al contrato de la API.

## 2. Errores de dominio tipados y contrato único

- `DomainError` es la base; sus categorías son `ValidationError` (422), `NotFoundError` (404), `ConflictError` (409), `ForbiddenError` (403), `UnauthenticatedError` (401) y `LockedError` (423).
- Cada error concreto expone un **código estable** (`ACCOUNT_LOCKED`, `ACTIVE_SESSION_EXISTS`...) que el frontend usa para decidir qué hacer.
- El mapeo categoría → HTTP existe en **un solo lugar** (`ApiExceptionRenderer`). Los errores inesperados devuelven un mensaje genérico; el detalle queda en el log.
- Formato de éxito: `{"data": ..., "meta": ...}`. Formato de error: `{"error": {"code", "message", "details"}}`.

## 3. Validación: las reglas viven solo en los Value Objects (SST)

- `Username`, `Password`, `Identification` y `PersonName` contienen las reglas del enunciado.
- Los `FormRequest` no repiten expresiones regulares: usan `ValueObjectRule`, un adaptador que construye el VO y convierte su error en un error de campo de Laravel. Así se reportan **todos** los campos inválidos a la vez (422) y la regla existe una sola vez.
- La carga masiva valida cada fila con los **mismos** VOs, y la regla de fecha futura con `Person::ensureValidBirthDate`.
- La BD no repite las reglas de formato: solo garantiza lo que la aplicación no puede asegurar sola ante concurrencia (unicidad). Ver "Migraciones" en [BASE_DE_DATOS.md](BASE_DE_DATOS.md).

## 4. Sesiones: token propio en lugar de Sanctum

`user_sessions` es a la vez el registro de sesiones del diagrama y el almacén de tokens de acceso.

- **Por qué no Sanctum:** habría dos fuentes de verdad para "¿está activa esta sesión?" (`personal_access_tokens` y la tabla de sesiones), que podrían desincronizarse.
- **Token:** 256 bits aleatorios. En BD solo se guarda su **SHA-256**: un volcado de la BD no permite suplantar sesiones. No se usa bcrypt porque el token ya tiene alta entropía y hace falta buscarlo por índice.
- **Expiración:** por inactividad (30 min) y absoluta (8 h); gana la que ocurra primero. La actividad se renueva como máximo una vez por minuto para no escribir en cada request.
- **Revocación:**
  - logout;
  - un admin revoca las sesiones de un usuario;
  - restablecer la contraseña cierra todas las sesiones;
  - desactivar, bloquear o eliminar la cuenta revoca la sesión en el siguiente request.
- **Mensajes:** el frontend distingue `SESSION_EXPIRED` de `SESSION_REVOKED` para mostrar el mensaje adecuado.
- **Almacenamiento en el cliente:** el token va en `sessionStorage` (se borra al cerrar la pestaña). El riesgo frente a XSS se documenta en [PENDIENTES.md](PENDIENTES.md).

## 5. Sesión única incluso con inicios simultáneos

Se garantiza en tres niveles:

1. **Serialización:** `LoginHandler` ejecuta todo en una transacción que bloquea la fila del usuario (`SELECT ... FOR UPDATE`). Dos logins simultáneos del mismo usuario se ejecutan uno detrás del otro, y el segundo ve la sesión del primero → **409 `ACTIVE_SESSION_EXISTS`**.
2. **Respaldo en BD:** índice único parcial `user_sessions(user_id) WHERE ended_at IS NULL`. Aunque fallara el nivel 1, es imposible tener dos sesiones abiertas. El repositorio traduce esa violación al mismo error de dominio.
3. **Sesión vencida:** si la sesión abierta ya expiró, se cierra (`EXPIRED`) y se permite el nuevo inicio, para que un usuario que cerró el navegador sin logout no quede bloqueado.

**Evidencia:** `scripts/concurrency-login.sh` (1×200, 4×409) y `ConcurrencyGuaranteesTest`.

**Decisión de negocio:** ante un segundo inicio se **rechaza el nuevo** en lugar de cerrar el anterior. El enunciado pide "garantizar una única sesión activa… devolver un mensaje adecuado", y rechazar evita que un atacante con la contraseña expulse silenciosamente al dueño.

## 6. Bloqueo por intentos fallidos y antienumeración

- El contador vive en el agregado `User` (`registerFailedLogin`). Al 3.er fallo consecutivo pasa a `BLOCKED`; un login exitoso reinicia el contador. Lo hace la misma transacción con `FOR UPDATE`, así que intentos simultáneos no pierden incrementos.
- El rechazo se **devuelve** desde la transacción (no se lanza) para que el contador y la auditoría se confirmen; luego se lanza.
- **Antienumeración:**
  - Usuario inexistente y contraseña incorrecta producen la **misma respuesta** (`INVALID_CREDENTIALS`).
  - Con usuario inexistente se ejecuta un hash *dummy* para igualar los tiempos de respuesta.
  - El estado de la cuenta (bloqueada, inactiva, con sesión activa) **solo se revela si la contraseña es correcta**.
  - La recuperación responde siempre 202 con el mismo mensaje. Si falla el servidor de correo, el error se registra pero no se propaga: de lo contrario solo fallarían las cuentas existentes.
- Además hay *rate limiting* por IP y por identificador (`throttle:auth-login`, `throttle:auth-password`).
- **Desbloqueo:** solo un administrador. Restablecer la contraseña **no** desbloquea; así lo pide el enunciado.

## 7. Correo único ante solicitudes concurrentes

- **Generación (dominio):** `EmailLocalPartGenerator` arma la parte local (`jpiguavel`). Normaliza tildes y ñ y deja solo `[a-z]`.
- **Sufijo (BD):** lo resuelve la función almacenada `next_available_email()`. Toma un **advisory lock transaccional por parte local**, de modo que dos altas con el mismo nombre base se serializan y la segunda ve el correo confirmado por la primera.
- **Última barrera:** índice único de `email` (los correos se guardan siempre en minúsculas).
- **Por qué en la BD y no con "SELECT max + reintento" en PHP:** el lock garantiza la serialización exactamente donde existe la carrera, y además cumple el requisito de función almacenada con un uso real.
- **Evidencia:** `scripts/concurrency-email.sh` (8 altas simultáneas → 8 correos distintos) y una prueba con dos conexiones reales.
- **El correo no cambia** si luego se editan los nombres: es un identificador de acceso y debe ser estable.

## 8. Autorización por rol y propietario en el servidor

- `UserAccessPolicy` (dominio, sin Laravel) define las reglas:
  - el administrador gestiona usuarios comunes, pero **no a otros administradores ni a sí mismo**;
  - el usuario común solo edita **sus datos permitidos** (nombres, apellidos, fecha de nacimiento y contraseña, con la contraseña actual);
  - solo el dueño o un admin pueden ver un usuario.
- **Dónde se aplica:** la invocan siempre los casos de uso. El middleware `RequireAdmin` es una barrera temprana, no la única.
- **Por qué no Policies de Laravel:** una política pura del dominio es un "mecanismo equivalente" que se prueba sin framework y no puede saltarse llamando al caso de uso desde otro punto (consola, carga masiva).

### Personas

- Una persona puede existir sin cuenta (`/persons`). El alta de usuario la reutiliza por identificación.
- `PersonWriter` (capa Application) concentra el alta y la edición de los datos de la persona. Lo usan los casos de uso de personas y de usuarios (DRY): la unicidad de la identificación y el mapeo de cambios existen una sola vez.
- Si la persona tiene cuenta, `UserAccessPolicy::ensureCanEditPerson` aplica las mismas reglas que al usuario.
- **Concurrencia:** editar, eliminar o vincular una cuenta bloquea la fila de la persona (`FOR UPDATE`), así una eliminación no compite con el alta de su cuenta.
- **Eliminación:** solo se permite si no hay una cuenta vigente (409 `PERSON_HAS_ACTIVE_ACCOUNT`).

## 9. Auditoría sin secretos

- `auth_events`: inicios, cierres, intentos fallidos, rechazos, expiraciones y revocaciones, con fecha, resultado, IP y agente.
- `audit_logs`: acciones administrativas y cambios de estado (`diff` anterior/nuevo en `jsonb`).
- `AuditChanges` contiene la **única lista** de claves sensibles (`password`, `token`, ...), que se reemplazan por `[REDACTED]`. La contraseña se audita como hecho (`USER_PASSWORD_CHANGED`), nunca como valor.

## 10. Lecturas con Eloquent y SQL solo donde hace falta

- **Escrituras:** usan agregados del dominio y repositorios implementados con modelos Eloquent.
- **Lecturas** (listado, detalle, bienvenida, menú, dashboard): usan consultas Eloquent dedicadas (`EloquentUserQuery`, `EloquentPersonQuery`, `EloquentMenuQuery`, `EloquentDashboardQuery`). Devuelven arreglos listos para la API sin pasar por las entidades del dominio, porque solo se muestran datos.
- **Sin N+1:** se usa carga anticipada (`with(['person', 'roles'])`, `withExists`). Un listado ejecuta siempre **4 consultas**, sea cual sea el tamaño de la página: conteo, usuarios, personas (`IN`) y roles (`IN`).
- El `ORDER BY` sale de una lista blanca (`UserListCriteria::SORTABLE`), compartida por la validación HTTP y la consulta.
- **SQL escrito a mano**, solo en tres lugares:
  1. la llamada a la función almacenada `next_available_email` (`PostgresUniqueEmailResolver`);
  2. `whereRaw('lower(username) = ?')`, para comparar el usuario sin distinguir mayúsculas usando su índice;
  3. `VolumeSeeder`, que genera 50 000 filas con `generate_series` en segundos (es una herramienta de datos de prueba, no código de la aplicación).

## 11. Transacciones y puertos de infraestructura

- `TransactionManager` y `Clock` son puertos de `Shared`. Así los casos de uso definen sus límites transaccionales sin depender de Laravel, y las pruebas pueden fijar el tiempo (expiraciones).
- La sesión de PostgreSQL se fija en **UTC** (`config/database.php`): Laravel envía fechas sin offset y el servidor estaba en `America/Guayaquil`, lo que habría desfasado fechas en 5 horas.

## 12. Frontend: SPA que consume la API REST

- React 19 + TypeScript + react-router.
- **Se descartó Inertia:** el enunciado pide una API REST consumida por React.
- `api/client.ts` es el **único** cliente HTTP: agrega el token, interpreta el contrato de errores y avisa cuando la sesión expira o es revocada (redirige al login con el mensaje adecuado).
- El menú se obtiene de `GET /me/menu`, que lee de la tabla `role_options` por rol.
- **Componentes reutilizables:** `FormField`, `SelectField`, `Button`, `Alert`, `Spinner`, `EmptyState`, `Pagination`, `ConfirmDialog` y `StatusBadge`.
- `UserForm` es un solo formulario para alta, edición del admin y perfil propio (DRY).
- **Accesibilidad básica:** etiquetas asociadas, `aria-invalid`/`aria-describedby`, `role="alert"`, enlace "saltar al contenido", `<dialog>` nativo, tablas con `caption`/`scope` y foco visible.

## 13. Carga masiva: estrategia de persistencia

- **Formato:** CSV leído en streaming, máximo 1000 filas y 2 MB. Si el archivo es inválido (columnas, tamaño) no se procesa ninguna fila.
- **Una transacción por fila**, reutilizando `CreateUserHandler` (DRY): una fila con error no revierte las demás y el reporte informa el resultado de cada una (`created`, `skipped_duplicate`, `error` con mensajes por campo).
- **Idempotencia:** la clave natural es la identificación. Si ya tiene cuenta, la fila se omite. Reprocesar el mismo archivo (o filas repetidas dentro de él) no crea duplicados.
- **Sin contraseñas en el archivo:** se asigna una aleatoria y el usuario la define con "Olvidé mi contraseña". Así no viajan ni se almacenan contraseñas en planillas.
- **Evolución:** para archivos grandes, procesar en una cola (`ShouldQueue`) con una tabla `imports` que guarde el reporte y el hash del archivo.

## 14. Docker

- **Imagen:** FrankenPHP sirve PHP y estáticos con un solo `Caddyfile` para desarrollo y producción; el puerto se define con `SERVER_PORT`.
- **Desarrollo:** usa el UID del host. El entrypoint prepara dependencias, `APP_KEY` y migraciones.
- **Producción:** build multi-etapa, `www-data`, `php artisan optimize` al arrancar y healthcheck en `/up`.
