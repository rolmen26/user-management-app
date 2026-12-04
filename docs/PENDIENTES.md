# Riesgos, limitaciones y pendientes

## Estado de los requisitos

| Requisito | Estado |
|---|---|
| CRUD de usuarios con generación de correo y sufijo concurrente-seguro | ✅ |
| CRUD de personas | ✅ API `/persons` (personas con o sin cuenta). Sin pantalla propia en el frontend: sus datos se editan desde Usuarios y Mi perfil |
| Validaciones de usuario, contraseña e identificación; una cuenta por persona | ✅ (Value Objects + restricciones en BD) |
| Login por correo o usuario, sesión única con inicios simultáneos | ✅ (verificado con 5 logins en paralelo) |
| Auditoría de inicios, cierres e intentos fallidos; bloqueo al 3.er intento; desbloqueo por admin | ✅ |
| Expiración y revocación de sesiones; recuperación con token de un solo uso; antienumeración | ✅ |
| Permisos por rol y propietario; auditoría de acciones sin secretos | ✅ |
| Separación HTTP / negocio / persistencia; errores consistentes; transacciones | ✅ |
| Pruebas: login, bloqueo, permisos, duplicidad, integración con BD | ✅ 97 pruebas (unitarias + feature contra PostgreSQL) |
| Migraciones, restricciones, índices, datos de prueba, función almacenada | ✅ |
| Paginación, filtros y orden en el servidor; sin N+1; índice justificado con EXPLAIN | ✅ |
| Eliminación lógica, consultas parametrizadas, migración a otros motores | ✅ (documentado en BASE_DE_DATOS.md) |
| Front: login, recuperación, sesión expirada | ✅ verificado en Chrome |
| Front: mantenimiento de usuarios (CRUD, filtros, paginación, reglas admin/usuario) | ✅ verificado en Chrome (escritorio) |
| Front: carga masiva | ✅ verificado en Chrome · **solo CSV**: XLSX pendiente |
| Front: bienvenida y dashboard; menú desde la BD por rol | ✅ verificado en Chrome |
| README, scripts SQL, credenciales, evidencias | ✅ |

## Pendientes (por prioridad) y cómo continuar

1. **Verificación de la vista móvil.**
   - **Situación:** el recorrido completo en Chrome de escritorio está hecho (ver "Verificación de la UI" más abajo). La vista móvil no se pudo comprobar: la ventana del navegador no permitió redimensionarse. El layout tiene menú colapsable bajo `md` y tablas con scroll horizontal, pero falta verlo.
   - **Cómo continuar:** abrir DevTools → modo dispositivo (390 px) y recorrer login, usuarios y bienvenida.
   - **Siguiente paso:** pruebas E2E con Playwright para el login y la sesión expirada.
2. **Pantalla de personas en el frontend (opcional).** La API `/persons` está completa y probada. Falta una vista para registrar personas sin cuenta: se puede reutilizar `UserForm` en modo `admin`, sin los campos de cuenta.
3. **XLSX en la carga masiva.**
   - Agregar `openspout/openspout` y un `XlsxUserRowReader` con la misma interfaz que `CsvUserRowReader`.
   - Extraer una interfaz `UserRowReader` y elegir el lector por extensión.
4. **Procedimiento para desbloquear administradores.**
   - **Situación:** por regla, un admin no puede modificar a otro admin, así que un admin bloqueado no puede ser desbloqueado desde la API.
   - **Propuesta:** comando de consola `php artisan user-management:unblock {username}` que use `UnblockUserHandler` con un actor de sistema, y que quede auditado.
5. **Limpieza programada.**
   - Purgar `auth_events`, `user_sessions` cerradas y `password_reset_tokens` vencidos según una política de retención (scheduler + `php artisan schedule:work`).
6. **Pruebas del frontend.** Vitest + Testing Library para `client.ts` (manejo de 401) y `UserForm`.
7. **Especificación OpenAPI.** Generarla a partir de `docs/API.md`.

## Verificación de la UI (Chrome, escritorio)

| Flujo | Resultado |
|---|---|
| Login: validación de campos vacíos, credenciales inválidas (mensaje genérico), ingreso por correo y por usuario | ✅ |
| Menú desde la BD: admin ve 5 opciones; usuario común solo Bienvenida y Mi perfil; `/users` redirige a `/welcome` para usuarios comunes | ✅ |
| Bienvenida: datos, última sesión (con motivo "Expirada") e intentos fallidos | ✅ |
| Dashboard: indicadores calculados en el servidor | ✅ |
| Usuarios: búsqueda, filtro, orden y paginación (2 páginas); administradores sin acciones | ✅ |
| Alta con errores por campo devueltos por la API; alta válida con correo `jpiguavel2@` | ✅ |
| Edición (estado → Inactivo), desbloqueo con diálogo de confirmación | ✅ |
| Carga masiva: 3 creadas, 1 duplicada, 1 con errores por campo; reprocesar → 0 creadas | ✅ |
| Mi perfil; la sesión se restaura al recargar la página | ✅ |
| Sesión expirada (forzada en la BD) → login con "Su sesión expiró por inactividad" | ✅ |
| Recuperación: solicitud → correo en Mailpit → nueva contraseña → login con aviso; reusar el enlace → "no es válido o ya expiró" | ✅ |

**Errores encontrados y corregidos durante la revisión:**
- **El HMR de Vite volvía a ejecutar `createRoot()` y React dejaba de responder.** Causa: el punto de entrada definía componentes. Las rutas se movieron a `AppRoutes.tsx` y `app.tsx` quedó solo como arranque.
- **El aviso de sesión expirada no aparecía.** Causa: la redirección de `ProtectedRoute` pisaba el `?reason=expired`. Ahora el motivo se guarda en `AuthContext`.
- **La fuente `Instrument Sans` ya no se cargaba.** Se reemplazó por una pila de fuentes del sistema.
- **Mejoras de UX:**
  - mensaje de confirmación al crear o editar un usuario;
  - nombres de campo en español en el reporte de carga masiva.

## Riesgos y limitaciones conocidas

| Riesgo | Impacto | Mitigación actual / propuesta |
|---|---|---|
| **Token en `sessionStorage`** | Ante un XSS, el script podría leer el token | CSP en producción; React escapa por defecto. Alternativa más robusta: cookie `HttpOnly; Secure; SameSite=Strict` + protección CSRF |
| **Bloqueo de cuentas como DoS:** cualquiera que conozca un usuario puede bloquearlo con 3 intentos | Denegación de servicio a un usuario | *Rate limiting* por IP e identificador. Propuesta: bloqueo temporal con desbloqueo automático, CAPTCHA tras el 2.º intento, alertas |
| **Envío de correo síncrono:** la diferencia de tiempo entre cuenta existente y no existente podría revelar existencia | Enumeración por tiempos | Encolar el correo (`ShouldQueue`) y responder sin esperar el envío (requiere un worker en `docker-compose`) |
| **Rate limiter en cache `database`/`file`** | Con varias instancias, los límites no se comparten | Usar Redis en producción |
| **Admin bloqueado sin vía de desbloqueo por API** | Operativo | Pendiente 4 |
| Las cuentas eliminadas (lógicamente) **no liberan** identificación, usuario ni correo | No se puede recrear a la persona | Decisión intencional (trazabilidad). Propuesta: endpoint de restauración |
| El **correo no se regenera** al cambiar los nombres | Correo distinto del nombre actual | Decisión intencional: es un identificador de acceso estable |
| La **actividad de la sesión** se renueva como máximo cada 60 s | La expiración por inactividad tiene ±1 min de precisión | Aceptable; configurable en `config/user_management.php` |
| **Restablecer la contraseña no desbloquea** la cuenta | El usuario debe contactar a un admin | Requisito del enunciado (desbloqueo por administrador) |
| La función de correo y los índices parciales son **específicos de PostgreSQL** | Portabilidad | Equivalencias documentadas en BASE_DE_DATOS.md |
| **Producción sin TLS** configurado en la imagen | — | Se asume un proxy o balanceador que termina TLS delante del contenedor |

## Propuesta de commits

Los commits los realiza el autor. Cada commit agrupa **una funcionalidad completa**: dominio, caso de uso, HTTP, persistencia y sus pruebas.

**Ya realizados:**

1. `chore: configura Docker (dev/prod), PostgreSQL de pruebas y eliminacion de Inertia`
2. `feature: esquema de usuarios, sesiones, auditoria y funcion next_available_email`

**Pendientes, en este orden:**

3. `refactor: kernel compartido con errores de dominio, respuestas JSON de la API y transacciones` (19 archivos)

   ```bash
   git add app/Models/ \
     bootstrap/app.php \
     src/.gitkeep \
     src/Shared/Domain/ \
     src/Shared/Infrastructure/ \
     tests/Feature/ExampleTest.php \
     tests/TestCase.php \
     tests/Unit/ExampleTest.php
   git commit -m "refactor: kernel compartido con errores de dominio, respuestas JSON de la API y transacciones"
   ```

4. `feature: modelo de usuarios y personas con validaciones de negocio y datos de prueba` (44 archivos)

   ```bash
   git add database/factories/ \
     database/seeders/DatabaseSeeder.php \
     database/seeders/DemoUserSeeder.php \
     database/seeders/MenuSeeder.php \
     database/seeders/RoleSeeder.php \
     src/Domain/Exception/EmailGenerationFailed.php \
     src/Domain/Exception/IdentificationAlreadyRegistered.php \
     src/Domain/Exception/PersonAlreadyHasAccount.php \
     src/Domain/Exception/PersonNotFound.php \
     src/Domain/Exception/UserNotBlocked.php \
     src/Domain/Exception/UserNotFound.php \
     src/Domain/Exception/UsernameAlreadyTaken.php \
     src/Domain/Interfaces/PasswordHasher.php \
     src/Domain/Interfaces/UniqueEmailResolver.php \
     src/Domain/Person/ \
     src/Domain/Repository/PersonRepository.php \
     src/Domain/Repository/UserRepository.php \
     src/Domain/Service/EmailLocalPartGenerator.php \
     src/Domain/User/ \
     src/Domain/ValueObject/ \
     src/Infrastructure/Persistence/Eloquent/Models/PersonModel.php \
     src/Infrastructure/Persistence/Eloquent/Models/RoleModel.php \
     src/Infrastructure/Persistence/Eloquent/Models/RoleOptionModel.php \
     src/Infrastructure/Persistence/Eloquent/Models/UserModel.php \
     src/Infrastructure/Persistence/Eloquent/Repositories/PersonEloquentRepository.php \
     src/Infrastructure/Persistence/Eloquent/Repositories/TranslatesUniqueViolations.php \
     src/Infrastructure/Persistence/Eloquent/Repositories/UserEloquentRepository.php \
     src/Infrastructure/Persistence/PostgresUniqueEmailResolver.php \
     src/Infrastructure/Security/LaravelPasswordHasher.php \
     tests/Unit/Domain/Service/EmailLocalPartGeneratorTest.php \
     tests/Unit/Domain/User/ \
     tests/Unit/Domain/ValueObject/
   git commit -m "feature: modelo de usuarios y personas con validaciones de negocio y datos de prueba"
   ```

5. `feature: inicio de sesion con sesion unica, bloqueo por intentos fallidos, expiracion y desbloqueo` (53 archivos)

   ```bash
   git add .env.example \
     bootstrap/providers.php \
     config/ \
     src/Application/Config/ \
     src/Application/DTO/ \
     src/Application/UseCase/AuthenticateSession/ \
     src/Application/UseCase/Login/ \
     src/Application/UseCase/Logout/ \
     src/Application/UseCase/UnblockUser/ \
     src/Domain/Audit/ \
     src/Domain/Exception/AccountInactive.php \
     src/Domain/Exception/AccountLocked.php \
     src/Domain/Exception/ActionNotAllowed.php \
     src/Domain/Exception/ActiveSessionExists.php \
     src/Domain/Exception/InvalidCredentials.php \
     src/Domain/Exception/InvalidSession.php \
     src/Domain/Exception/SessionExpired.php \
     src/Domain/Exception/SessionRevoked.php \
     src/Domain/Interfaces/AuditLogger.php \
     src/Domain/Interfaces/AuthEventRecorder.php \
     src/Domain/Interfaces/TokenGenerator.php \
     src/Domain/Repository/SessionRepository.php \
     src/Domain/Service/UserAccessPolicy.php \
     src/Domain/Session/ \
     src/Infrastructure/Audit/ \
     src/Infrastructure/Http/Controllers/Auth/LoginController.php \
     src/Infrastructure/Http/Controllers/Auth/LogoutController.php \
     src/Infrastructure/Http/Controllers/Users/UnblockUserController.php \
     src/Infrastructure/Http/Middleware/ \
     src/Infrastructure/Http/Requests/LoginRequest.php \
     src/Infrastructure/Http/Support/ \
     src/Infrastructure/Persistence/Eloquent/Models/AuditLogModel.php \
     src/Infrastructure/Persistence/Eloquent/Models/AuthEventModel.php \
     src/Infrastructure/Persistence/Eloquent/Models/UserSessionModel.php \
     src/Infrastructure/Persistence/Eloquent/Repositories/SessionEloquentRepository.php \
     src/Infrastructure/Providers/ \
     src/Infrastructure/Routes/ \
     src/Infrastructure/Security/RandomTokenGenerator.php \
     tests/Feature/ApiTestCase.php \
     tests/Feature/Auth/LoginTest.php \
     tests/Unit/Domain/Audit/ \
     tests/Unit/Domain/Service/UserAccessPolicyTest.php \
     tests/Unit/Domain/Session/
   git commit -m "feature: inicio de sesion con sesion unica, bloqueo por intentos fallidos, expiracion y desbloqueo"
   ```

6. `feature: recuperacion de contrasena con token de un solo uso y vigencia limitada` (18 archivos)

   ```bash
   git add src/Application/UseCase/RequestPasswordReset/ \
     src/Application/UseCase/ResetPassword/ \
     src/Domain/Exception/InvalidPasswordResetToken.php \
     src/Domain/Interfaces/PasswordResetNotifier.php \
     src/Domain/PasswordReset/ \
     src/Domain/Repository/PasswordResetTokenRepository.php \
     src/Infrastructure/Http/Controllers/Auth/ForgotPasswordController.php \
     src/Infrastructure/Http/Controllers/Auth/ResetPasswordController.php \
     src/Infrastructure/Http/Requests/ForgotPasswordRequest.php \
     src/Infrastructure/Http/Requests/ResetPasswordRequest.php \
     src/Infrastructure/Mail/ \
     src/Infrastructure/Persistence/Eloquent/Models/PasswordResetTokenModel.php \
     src/Infrastructure/Persistence/Eloquent/Repositories/PasswordResetTokenEloquentRepository.php \
     src/Infrastructure/Resources/ \
     tests/Feature/Auth/PasswordResetTest.php
   git commit -m "feature: recuperacion de contrasena con token de un solo uso y vigencia limitada"
   ```

7. `feature: CRUD de usuarios con correo generado, permisos por rol y propietario, y auditoria` (33 archivos)

   ```bash
   git add src/Application/Query/UserListCriteria.php \
     src/Application/Query/UserQuery.php \
     src/Application/Service/ \
     src/Application/Support/ \
     src/Application/UseCase/CreateUser/ \
     src/Application/UseCase/DeleteUser/ \
     src/Application/UseCase/GetUser/ \
     src/Application/UseCase/ListUsers/ \
     src/Application/UseCase/RevokeUserSessions/ \
     src/Application/UseCase/UpdateUser/ \
     src/Domain/Exception/CurrentPasswordMismatch.php \
     src/Infrastructure/Http/Controllers/Users/CreateUserController.php \
     src/Infrastructure/Http/Controllers/Users/DeleteUserController.php \
     src/Infrastructure/Http/Controllers/Users/GetUserController.php \
     src/Infrastructure/Http/Controllers/Users/ListUsersController.php \
     src/Infrastructure/Http/Controllers/Users/RevokeUserSessionsController.php \
     src/Infrastructure/Http/Controllers/Users/UpdateUserController.php \
     src/Infrastructure/Http/Requests/CreateUserRequest.php \
     src/Infrastructure/Http/Requests/ListUsersRequest.php \
     src/Infrastructure/Http/Requests/UpdateUserRequest.php \
     src/Infrastructure/Http/Rules/ \
     src/Infrastructure/Persistence/Eloquent/Queries/EloquentUserQuery.php \
     src/Infrastructure/Persistence/Eloquent/Queries/SearchTerms.php \
     src/Infrastructure/Persistence/Eloquent/Queries/ViewPresenter.php \
     src/Shared/Application/ \
     tests/Feature/Integration/ \
     tests/Feature/Users/UserDuplicatesTest.php \
     tests/Feature/Users/UserPermissionsTest.php
   git commit -m "feature: CRUD de usuarios con correo generado, permisos por rol y propietario, y auditoria"
   ```

8. `feature: CRUD de personas con y sin cuenta de usuario` (21 archivos)

   ```bash
   git add src/Application/Query/PersonListCriteria.php \
     src/Application/Query/PersonQuery.php \
     src/Application/UseCase/CreatePerson/ \
     src/Application/UseCase/DeletePerson/ \
     src/Application/UseCase/GetPerson/ \
     src/Application/UseCase/ListPersons/ \
     src/Application/UseCase/UpdatePerson/ \
     src/Domain/Exception/PersonHasActiveAccount.php \
     src/Infrastructure/Http/Controllers/Persons/ \
     src/Infrastructure/Http/Requests/CreatePersonRequest.php \
     src/Infrastructure/Http/Requests/ListPersonsRequest.php \
     src/Infrastructure/Http/Requests/UpdatePersonRequest.php \
     src/Infrastructure/Persistence/Eloquent/Queries/EloquentPersonQuery.php \
     tests/Feature/Persons/
   git commit -m "feature: CRUD de personas con y sin cuenta de usuario"
   ```

9. `feature: perfil del usuario, menu por rol desde la base de datos y dashboard` (11 archivos)

   ```bash
   git add src/Application/Query/DashboardQuery.php \
     src/Application/Query/MenuQuery.php \
     src/Application/UseCase/GetDashboardMetrics/ \
     src/Application/UseCase/GetMenu/ \
     src/Application/UseCase/GetProfile/ \
     src/Infrastructure/Http/Controllers/Dashboard/ \
     src/Infrastructure/Http/Controllers/Me/ \
     src/Infrastructure/Persistence/Eloquent/Queries/EloquentDashboardQuery.php \
     src/Infrastructure/Persistence/Eloquent/Queries/EloquentMenuQuery.php
   git commit -m "feature: perfil del usuario, menu por rol desde la base de datos y dashboard"
   ```

10. `feature: carga masiva de usuarios desde CSV, idempotente y con errores por fila` (7 archivos)

   ```bash
   git add docs/samples/ \
     src/Application/UseCase/ImportUsers/ \
     src/Infrastructure/Http/Controllers/Users/ImportUsersController.php \
     src/Infrastructure/Http/Requests/ImportUsersRequest.php \
     src/Infrastructure/Import/ \
     tests/Feature/Users/ImportUsersTest.php
   git commit -m "feature: carga masiva de usuarios desde CSV, idempotente y con errores por fila"
   ```

11. `feature: base de la SPA con cliente API, sesion, rutas protegidas y componentes reutilizables` (20 archivos)

   ```bash
   git add resources/css/ \
     resources/js/api/ \
     resources/js/auth/ \
     resources/js/components/ \
     resources/js/hooks/ \
     resources/js/layout/ \
     resources/js/utils/ \
     vite.config.ts
   git commit -m "feature: base de la SPA con cliente API, sesion, rutas protegidas y componentes reutilizables"
   ```

12. `feature: pantallas de login, recuperacion, bienvenida, dashboard, usuarios, perfil y carga masiva` (19 archivos)

   ```bash
   git add app/Http/ \
     resources/js/AppRoutes.tsx \
     resources/js/app.tsx \
     resources/js/features/ \
     resources/js/pages/ \
     resources/views/ \
     routes/
   git commit -m "feature: pantallas de login, recuperacion, bienvenida, dashboard, usuarios, perfil y carga masiva"
   ```

13. `test: datos de volumen, scripts de concurrencia y evidencias` (6 archivos)

   ```bash
   git add database/seeders/VolumeSeeder.php \
     docs/evidencias/ \
     scripts/
   git commit -m "test: datos de volumen, scripts de concurrencia y evidencias"
   ```

14. `docs: README reproducible, decisiones, API, base de datos y pendientes` (5 archivos)

   ```bash
   git add README.md \
     docs/API.md \
     docs/BASE_DE_DATOS.md \
     docs/DECISIONES.md \
     docs/PENDIENTES.md
   git commit -m "docs: README reproducible, decisiones, API, base de datos y pendientes"
   ```

Al terminar, `git status` debe quedar limpio.

**Archivos compartidos:** el provider, las rutas de la API, `UserAccessPolicy` y `ApiTestCase` crecieron con cada funcionalidad. Se commitean en su versión final en el primer commit que los necesita, así que mencionan clases de commits posteriores. PHP solo carga una clase cuando se usa, por lo que el proyecto arranca en cada commit, pero la suite completa de pruebas queda en verde a partir del commit 10. Si se quiere que cada commit pase sus propias pruebas, esos archivos se pueden commitear por partes con `git add -p`.
