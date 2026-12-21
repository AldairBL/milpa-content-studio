# SDD-001 — Persistencia SQLite/MySQL, Listado por Estado Editorial y Publicación Automática en Instagram

**Estado:** Discovery / SDD (D³ Station 2 — `governed-sdd`)  
**Alcance:** `pinguino-content` (`PinguinoContentPlugin`, `config/app.php`, `TopicStateMachine`, `ContentOperations`)

---

## 1. Hallazgos de base (`governed-scout`)

- `PinguinoContentPlugin::boot()` instancia `new FileRepository($root . '/storage/data/topics.json', Topic::class)` de forma fija, ignorando la configuración `storage` de `config/app.php` ([PinguinoContentPlugin.php:36-39](../../src/Plugins/PinguinoContentPlugin/PinguinoContentPlugin.php#L36-L39)).
- `Milpa\Data\RepositoryFactory::fromConfig()` ya soporta `'file'`, `'sqlite'`, `'mysql'` y `'memory'` sobre `RepositoryInterface` ([RepositoryFactory.php:76-105](../../vendor/milpa/data/src/RepositoryFactory.php#L76-L105)), y el entorno PHP tiene activos `PDO`, `pdo_sqlite`, `sqlite3`, `pdo_mysql`, `curl` y `openssl`.
- `storage/data/topics.json` (18 KB) contiene los temas actuales; no existe migración ni importación automática hacia SQLite/MySQL.
- `TopicStatus` define 8 estados (`idea`, `prioritized`, `approved`, `scripted`, `audio_ready`, `rendered`, `published`, `discarded`); **no existe el estado `paused`** ni transiciones para pausar/reanudar ([TopicStatus.php:7-16](../../src/Plugins/PinguinoContentPlugin/Domain/TopicStatus.php#L7-L16), [TopicStateMachine.php:20-28](../../src/Plugins/PinguinoContentPlugin/Domain/TopicStateMachine.php#L20-L28)).
- `topics:list` solo acepta un `status` único exacto, `pillar`, `format` y `limit` ([ContentOperations.php:70-96](../../src/Plugins/PinguinoContentPlugin/Operations/ContentOperations.php#L70-L96)); no existe filtro por grupo operativo (*publicado*, *pendiente*, *listo para publicar*, *pausado*).
- `topics:publish` solo ejecuta la transición local `publish` sin cliente HTTP ni evidencia externa ([decisions.md:23](../../docs/decisions.md#L23), [TopicService.php:402-405](../../src/Plugins/PinguinoContentPlugin/Service/TopicService.php)).

---

## 2. Filtro de preguntas (Reorder Test)

> Regla: una pregunta solo es arquitectónica si su respuesta cambia el **orden de construcción**.

### Preguntas que SOBREVIVEN (reordenan la construcción)
- **Q1 (Motor y esquema de persistencia):** ¿La migración a `sqlite`/`mysql` vía `RepositoryFactory` conserva intactas las consultas de `EntityQuery` y los datos existentes de `topics.json` (incluida la nueva columna/campo `pausedAt` o `publishedAt` e `igMediaId`)?
  - *Reorden:* Si `SqliteRepository` / `MysqlRepository` requiere esquema o adaptación en `EntityQuery` / `Topic::fromArray()`, hay que resolver el backend y la migración de datos **antes** de agregar estados (`paused`) y registros de publicación (`igMediaId`, `igPermalink`, `publishedAt`).
- **Q2 (Publicación automática en Instagram — entrega de media pública):** ¿Cómo obtendrá Instagram Graph API las URLs HTTPS públicas de los `.mp4` y `.png` que hoy viven localmente en `storage/renders/` (túnel/CDN/bucket S3/R2 vs servidor propio)?
  - *Reorden:* Instagram Graph API (`/{ig-user-id}/media`) no acepta subida binaria directa desde `localhost`. Si no existe almacenamiento público HTTPS ni credenciales de cuenta Business/Creator, la publicación automática debe quedar detrás de un puerto (`InstagramPublisherInterface`) y validarse antes de conectar `topics:publish` a producción.
- **Q3 (Semántica de `paused` y confirmación humana de publicación):** ¿Un tema `paused` recuerda el estado previo al pausarse (para reanudarlo exactamente ahí) o vuelve a `approved`/`scripted`, y qué evidencia exige `publish` tras tu confirmación explícita?
  - *Reorden:* Cambia el contrato de `Topic`, las guardas de `TopicStateMachine` y los filtros de `topics:list` (*listo para publicar* vs *pausado* vs *pendiente*).

### Preguntas CORTADAS (no cambian el orden de construcción)
- *¿Usamos SQLite o MySQL primero?* → **Cortada.** `RepositoryFactory::fromConfig()` usa la misma `RepositoryInterface` para ambos; probar primero con SQLite (`var/app.sqlite`) valida el seam y permite cambiar a MySQL con una línea en `config/app.php`.
- *¿Qué nombres exactos tienen los parámetros de `topics:list`?* → **Cortada.** Es un detalle de esquema en `ContentOperations` que no altera el orden entre persistencia, máquina de estados y publicador IG.

---

## 3. Forma del sistema (Seams, Invariantes y Huecos Abiertos)

### Seams (costuras donde el sistema puede cambiar)
1. **Seam de Persistencia (`PinguinoContentPlugin::boot()` → `RepositoryFactory`):**
   - Leer `config/app.php` (`storage`) con fallback explícito a `sqlite` o `file` (`storage/data/topics.json`) y comando/ruta de migración única desde `topics.json`.
2. **Seam Editorial (`TopicStateMachine` + `ContentOperations`):**
   - Nuevo estado no terminal `paused` (y registro de estado previo `pausedFrom` o regla de reanudación) + filtros por grupo en `topics:list` (`published`, `pending`, `ready`, `paused`, `all`).
3. **Seam de Publicación Externa (`InstagramPublisherInterface`):**
   - Contrato desacoplado de `TopicService::publish()`: recibe un `Topic` en `rendered` (con confirmación humana explícita) + media pública y devuelve comprobante (`igMediaId`, `igPermalink`, `publishedAt`).

### Invariantes (siempre verdaderas)
- **I1:** `TopicService` depende únicamente de `RepositoryInterface`, nunca de `FileRepository`, `SqliteRepository` o `MysqlRepository` directamente.
- **I2:** Ningún tema pasa a `published` en automático sin: (a) estar en `rendered`, (b) confirmación explícita del humano en la operación de publicación, y (c) respuesta exitosa con `igMediaId` (en modo real) o falla cerrada (`GuardRefused`) sin cambiar de estado si falla la API.
- **I3:** Un tema `paused` no puede renderizarse ni publicarse hasta reanudarse (`resume`).

### Huecos abiertos (Answer-shaped holes)
- Credenciales de Meta/Instagram Graph API (`provider:declare`) y estrategia de hosting público HTTPS para `storage/renders/*`.
- Decisión final de producción: SQLite local (`var/app.sqlite`) vs servidor MySQL externo.

---

## 4. Decisiones diferidas a propósito
- **Publicación programada por cron / colas (`milpa/jobs`):** diferida hasta que exista al menos una publicación manual confirmada y exitosa contra Instagram Graph API.
- **Dashboard web de analíticas/métricas de IG:** diferido; no hay evidencia de métricas ni tokens con permisos `instagram_manage_insights`.

---

## 5. Orden de construcción propuesto (`governed-plan` — por radio de impacto)

1. **Slice 1 — Persistencia configurable (`RepositoryFactory` + SQLite) y migración de `topics.json`:**
   - *Target de refutación:* ¿`PinguinoContentPlugin` + `TopicService` + `EntityQuery` operan sobre `SqliteRepository` (`var/app.sqlite`) migrando los registros actuales de `topics.json` sin romper ningún test ni operación CLI/MCP?
2. **Slice 2 — Estado `paused` y vistas operativas en `topics:list` (`published`, `pending`, `ready`, `paused`):**
   - *Target de refutación:* ¿`TopicStateMachine` permite pausar/reanudar con guardas fail-closed y `topics:list` devuelve exactamente los subconjuntos esperados sobre SQLite?
3. **Slice 3 — Confirmación explícita y puerto `InstagramPublisherInterface` (con adaptador Graph API + modo dry-run/sandbox):**
   - *Target de refutación:* ¿Al confirmar un tema `rendered`, el sistema valida hosting público HTTPS + credenciales, publica en IG (o falla cerrado sin marcar `published`), y persiste `igMediaId`, `igPermalink` y `publishedAt` en SQLite?
