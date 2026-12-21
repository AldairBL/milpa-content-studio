# Feedback verificado del ecosistema Milpa (`pinguino-content`)

> **Contexto:** Construí una aplicación real sobre **Milpa Framework (`0.55.4`)** (`pinguino-content`), un estudio editorial con dos plugins propios (`PinguinoContentPlugin` y `TelegramPlugin`), persistencia en SQLite vía `milpa/data`, consultas filtradas con `milpa/filtered-queries`, máquina de estados con `milpa/state-machine`, panel `milpa/admin` con Passkeys y operación simultánea por CLI (`bin/coa`), MCP (`bin/coa mcp`) y un bot de Telegram.
>
> Este documento incluye **únicamente fricciones validadas contra el código y la documentación oficial de los repositorios de Milpa** (excluyendo capacidades que ya existen y están documentadas en el framework).

---

## 1. `milpa/state-machine`: doble persistencia en transiciones con datos y ausencia de destinos dinámicos

**Paquete:** `milpa/state-machine` (`v0.1.2`)

### Qué me pasó
Al modelar mi flujo editorial en `TopicStateMachine` y ejecutarlo con `StateRunner`, encontré dos limitaciones no cubiertas por la API ni por su documentación (`README.md` / `skills/state-machine/SKILL.md`):

1. **Doble escritura en cada transición que actualiza datos de dominio:** En `StateRunner::applyToEntity()`, el callback `withState` únicamente recibe `($entity, string $next)` (sin `$context`) y enseguida llama a `$this->repository->save($updated)`. Cuando una transición necesita persistir datos propios del evento (`score`, `approvedBy`, `igCaption`, `audioPath`, `pausedFrom`, `pauseReason`), me vi obligado a hacer **dos guardados consecutivos** en cada método de `TopicService`: primero `$this->runner->apply(...)` y luego un segundo `save()` con el payload de dominio, dejando una ventana de estado parcial si el segundo fallo ocurre.
2. **Transiciones con estado destino dinámico (`pause` → `resume`):** `StateMachine::transition()` exige un destino estático (`string|BackedEnum $to`). Cuando agregué un estado `paused` que debe reanudar exactamente al estado previo guardado en la entidad (`pausedFrom`), tuve que declarar un destino *placeholder* (`to: TopicStatus::Idea`) en `TopicStateMachine`, restaurar el estado real fuera de `StateRunner` (`withResumed()`), volver a guardar y reconstruir manualmente `TransitionResult::applied(...)`.

### Cómo lo resolví
Envolví cada llamada a `$this->runner->apply(...)` en `TopicService` con un helper `saveAndReload()` para persistir los datos asociados tras la transición, y en `resume()` sobrescribí el estado destino con `pausedFrom` reconstruyendo el `TransitionResult`.

### Sugerencia para Milpa
- Permitir que `withState` (o un callback opcional `mutate` por transición) reciba `($entity, string $next, array $context)` para que `StateRunner` persista estado + datos asociados en **un único `save()` atómico**.
- Soportar un destino dinámico en `transition()` (por ejemplo, `to: callable`) o documentar un patrón oficial para transiciones tipo `pause/resume`.

---

## 2. `milpa/app-runtime`: falta de un bootstrap(arranque/inicialización) público reutilizable para workers o scripts CLI propios

**Paquetes:** `milpa/app-runtime` (`v0.235.1`), `milpa/runtime` (`v0.17.0`)

### Qué me pasó
Necesité un proceso *long-running* propio (`bin/telegram-worker.php`) para *long polling* y ejecución desacoplada en segundo plano. Al revisar cómo arranca `bin/coa` (`Milpa\AppRuntime\Console\Application::boot()`, que es `private`) y `public/index.php`, no encontré ningún helper público ni guía documentada para bootear la app desde un script propio.

Tuve que replicar a mano toda la secuencia de inicialización del framework:

1. Cargar `config/app.php`.
2. Aplicar `MachineOverlay::sobre($config, $root)`.
3. Aplicar `SecretOverlay::sobre($config, $root)`.
4. Requerir `config/boot.php`.
5. Llamar a `Kernel::boot([...])` y volver a registrar `Kernel::class` en el contenedor.

Si Milpa añade un nuevo overlay o paso en `Application::boot()` (como ya ocurrió históricamente con `bin/mcp-server.php` antes de delegar a `coa mcp`), cualquier script/worker propio del usuario queda silenciosamente desincronizado.

### Cómo lo resolví
Repliqué manualmente la cadena de overlays + `config/boot.php` + `Kernel::boot()` en `bin/telegram-worker.php`, y encapsulé el despacho en segundo plano detrás de `ProductionDispatcherInterface` (`DetachedCliProductionDispatcher`) para migrar después a `milpa/jobs`.

### Sugerencia para Milpa
- Exponer un punto de entrada público y estable (por ejemplo, `Milpa\AppRuntime\AppBootstrap::boot($root)`) reutilizado por `Application`, `public/index.php` y cualquier worker/script CLI de la app.
- Documentar en `GUIDE.md` cómo escribir y ejecutar un worker/proceso propio sobre una app Milpa.

---

## 3. `milpa/app-runtime`: `php bin/coa serve --port=<N>` no inyecta `MILPA_PASSKEY_ORIGINS` aunque `PasskeyPlugin` ya lo soporta

**Paquete:** `milpa/app-runtime` (`v0.235.1`)

### Qué me pasó
Al proteger `/milpa/admin` con `PasskeyGateMiddleware` y levantar el servidor en un puerto distinto al default (`php bin/coa serve --port=8080`, porque el `8000` estaba ocupado), tuve que agregar manualmente `http://localhost:8080` en `passkey.origins` dentro de `config/app.php`.

Revisando el código vi que `PasskeyPlugin` ya implementa `MILPA_PASSKEY_ORIGINS` (`SERVED_ORIGINS_ENV`) justamente para que *"the process serving this house"* declare los orígenes en los que escucha, y que `AgentOperations::serve()` incluso reescribe `127.0.0.1` a `localhost` pensando explícitamente en Passkeys. Sin embargo, al hacer `pcntl_exec()`, `AgentOperations::serve()` solo pasa `PHP_CLI_SERVER_WORKERS` en `$env` y **no pasa `MILPA_PASSKEY_ORIGINS`**.

### Cómo lo resolví
Declaré manualmente múltiples puertos locales (`http://localhost:8080`, `http://localhost:8000`, `http://localhost`) en `passkey.origins` dentro de `config/app.php`.

### Sugerencia para Milpa
- Que `AgentOperations::serve()` inyecte `MILPA_PASSKEY_ORIGINS` (o la concatene si ya viene definida) con el origen efectivo `http://localhost:<port>` cuando sirve en loopback, cerrando el bucle que `PasskeyPlugin` ya dejó preparado.

---

## 4. `milpa/data`: cambio de backend sin migración de datos existentes ni guía para concurrencia *read-compute-write*

**Paquete:** `milpa/data` (`v0.4.0`)

### Qué me pasó
1. **Migrar datos al cambiar de driver:** La documentación de `milpa/data` destaca que cambiar `'file'` a `'sqlite'` o `'mysql'` en `config/app.php` es una sola línea (`RepositoryFactory::fromConfig()`). En código eso se cumplió perfecto, pero al pasar mi app real de `storage/data/topics.json` (`FileRepository`) a `var/app.sqlite` (`SqliteRepository`) no existe un comando ni guía oficial para migrar los registros que ya estaban guardados en el backend anterior.
2. **Operaciones compuestas *read-compute-write* bajo concurrencia:** `milpa/data/README.md` documenta bien la atomicidad de cada `save()` individual (`flock` en file, transacción inmediata en SQLite, `SELECT ... FOR UPDATE` en MySQL), pero cuando necesité leer las últimas 5 entidades, calcular una identidad visual sin colisiones y guardar el resultado de forma segura entre procesos, `RepositoryInterface` no expone transacciones ni bloqueos, ni la doc señala el límite exacto para pasar a `milpa/sql`.

### Cómo lo resolví
- Escribí `TopicService::migrateFromJsonIfEmpty()` en el arranque del plugin para importar `topics.json` hacia SQLite de forma idempotente una sola vez.
- Implementé un lock file manual (`flock` sobre `var/.visual-plan.lock`) alrededor de la asignación de identidad visual.

### Sugerencia para Milpa
- Agregar un comando oficial (p. ej. `php bin/coa data:migrate --from=file --to=sqlite`) o receta documentada para migrar entidades existentes entre drivers de `RepositoryFactory`.
- Documentar en `milpa/data/README.md` la frontera de concurrencia para operaciones compuestas *read-compute-write* (y si conviene añadir `transaction(callable)` o recomendar `milpa/sql` en esos casos).

---

## 5. Documentación de onboarding: brecha en el flujo MCP + `MILPA_TOKEN`

**Área:** `GUIDE.md`, `milpa/mcp-server`, `milpa/app-runtime`

### Qué me pasó
Aunque el mensaje de rechazo `UNSIGNED_LASTING_CHANGE` en `UnsignedTerminal.php` sí menciona `token:new` y `MILPA_TOKEN`, ni `GUIDE.md` (que cubre `--sign` y `identity:seat`) ni `milpa/mcp-server/README.md` muestran el flujo completo de extremo a extremo para configurar un cliente MCP externo en una casa con identidad enrolada (`.mcp.json` + `php bin/coa token:new --actor=... --sign` + `env.MILPA_TOKEN`). Incluso la salida de `token:new` (`TokenOperations.php`) solo menciona uso por HTTP (`Authorization: Bearer`) y terminal, sin mencionar MCP.

### Cómo lo resolví
Documenté el flujo MCP + `MILPA_TOKEN` paso a paso en el `README.md` del proyecto junto con un `.mcp.json.example`.

### Sugerencia para Milpa
- Agregar una sección breve en `GUIDE.md` cubriendo la conexión de un cliente MCP externo en una casa con identidad enrolada (`token:new` → `MILPA_TOKEN` en `.mcp.json`), y mencionar MCP en el campo `use` de `token:new`.

---

## 6. Sugerencia de ergonomía (DX) para `milpa/admin`: vista genérica opcional para plugins con `CommandProvider`

**Paquete:** `milpa/admin` (`v0.38.1`)

### Qué me pasó
Aunque `milpa/admin/README.md` documenta muy bien que cada plugin declara su UI explícitamente con `AdminSectionProvider` (`AdminSection` / `DeclaredView`), al registrar mi primer plugin propio (`PinguinoContentPlugin`, con 14 operaciones declaradas y `inputSchema` completo), esperaba poder verlo o inspeccionar sus operaciones desde el menú lateral de `/milpa/admin` sin tener que construir una `AdminSection` desde cero; únicamente apareció listado en `/milpa/admin/s/plugins`.

### Sugerencia para Milpa
- Mantener `AdminSectionProvider` para UIs a medida, pero ofrecer (de forma opt-in o como vista secundaria en `/milpa/admin/s/plugins`) un explorador/catálogo de las operaciones declaradas por cada plugin `CommandProvider` aprovechando que el contrato (`inputSchema` + `EffectProfile`) ya existe.

---

## Resumen priorizado por impacto

| Prioridad | Paquete / Área | Fricción verificada | Mejora propuesta |
| :--- | :--- | :--- | :--- |
| **Alta** | `milpa/state-machine` | `withState` no recibe `$context` (doble `save()`) y `transition()` no soporta `to` dinámico (`pause/resume`). | Pasar `$context` a `withState`/callback `mutate` atómico + soporte para destino dinámico. |
| **Alta** | `milpa/app-runtime` | Sin bootstrap público reutilizable para workers/scripts CLI propios (duplicación de overlays + `Kernel::boot()`). | Exponer `AppBootstrap::boot($root)` y documentar workers propios. |
| **Media** | `milpa/app-runtime` | `coa serve --port=<N>` no inyecta `MILPA_PASSKEY_ORIGINS` pese a que `PasskeyPlugin` ya lo lee. | Inyectar `MILPA_PASSKEY_ORIGINS` en `AgentOperations::serve()`. |
| **Media** | `milpa/data` | Sin comando/guía para migrar datos al cambiar de driver (`file` → `sqlite`/`mysql`) ni guía de concurrencia *read-compute-write*. | `coa data:migrate` y sección explícita de límites de concurrencia en `README.md`. |
| **Media** | Docs / `GUIDE.md` | Falta receta *end-to-end* de MCP + `MILPA_TOKEN` (y `token:new` solo menciona HTTP/terminal). | Sección MCP + `MILPA_TOKEN` en `GUIDE.md` y mencionarlo en `token:new`. |
| **Baja (DX)** | `milpa/admin` | Plugins con `CommandProvider` solo aparecen en `/milpa/admin/s/plugins` hasta escribir `AdminSectionProvider`. | Vista/catálogo opcional de operaciones por plugin a partir de `CommandProvider`. |
