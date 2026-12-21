# SDD-004 — Minería y captura de ideas técnicas vía MCP desde proyectos externos

**Estado:** En implementación  
**Alcance:** `PinguinoContentPlugin` (`Topic`, `ProjectInsightMiner`, `TopicService`, `ContentOperations`) y `TelegramBotService` (producción desde guion precargado).

---

## 1. Problema y objetivo

Al desarrollar proyectos externos (por ejemplo, un SaaS en el *Proyecto A*), surgen decisiones técnicas, ADRs, cambios de arquitectura y aprendizajes valiosos para `@elpinguinoconsombrero`. Hoy, capturar esas ideas desde otro proyecto vía MCP requiere hacer la lectura manualmente y usar `topics:propose`, que no guarda la idea/ángulo a abordar, el guion borrador, ni la trazabilidad de **qué proyecto** originó la idea y **por qué**.

### Objetivo
Exponer dos operaciones MCP complementarias (enfoque híbrido) sobre el mismo núcleo editorial `PinguinoContentPlugin`:
1. **`topics:mine-project`** *(solo lectura)*: inspecciona un proyecto local externo (`project_path`) de forma segura (sin secretos ni archivos sensibles), extrae decisiones técnicas, ADRs, SDDs, documentación, stack y commits recientes, y devuelve ese contexto junto con los temas ya registrados en `pinguino-content` (para evitar duplicados) y las reglas editoriales del estudio.
2. **`topics:capture-from-project`** *(escritura persistente)*: guarda la idea propuesta en `var/app.sqlite` **siempre en estado `idea`** (respetando la frontera de aprobación humana de `.milpa/foundation.json`), persistiendo:
   - `title` (título del Reel o carrusel),
   - `ideaSummary` (`idea_summary`: la idea/ángulo técnico a abordar),
   - `script30s` (`script_30s`: guion borrador),
   - `sourceProject` (`source_project`: nombre del proyecto origen),
   - `sourceReason` (`source_reason`: por qué se extrajo esta idea y qué decisión o aprendizaje la motiva),
   - `sourceRef` (`source_ref`, opcional: archivo, ADR, SDD o commit de referencia),
   - además de `pillar`, `category`, `format`, `score`, `hook` y `sourceUrl`.

---

## 2. Invariantes

- **I1 (Frontera de `foundation`):** Ninguna idea capturada desde un proyecto externo se auto-aprueba, sintetiza voz ni renderiza automáticamente. Siempre entra en `TopicStatus::Idea` (`approvedBy = null`, `scriptSource = 'mcp-project'`).
- **I2 (Privacidad fail-closed al minar proyectos):** `ProjectInsightMiner` nunca lee archivos de secretos/credenciales (`.env*`, `secrets.json`, `*.pem`, `*.key`, `credentials*`, `.ssh/`, `vendor/`, `node_modules/`, `.git/` interno) y acota estrictamente el tamaño y número de fragmentos leídos.
- **I3 (Retrocompatibilidad de `Topic`):** Los nuevos campos (`ideaSummary`, `sourceProject`, `sourceReason`, `sourceRef`) son opcionales (`?string = null`) en `Topic::fromArray()`, preservando intactos los registros existentes en `var/app.sqlite`.
- **I4 (Aprovechamiento del guion precargado):** Cuando un humano aprueba posteriormente una idea capturada con `script30s` y la envía a producir en Telegram (`produceAndPreview()`), si ya tiene `script30s` precargado se conservan su guion y `hook` estructurando escenas con `ScriptSceneBuilder` en lugar de descartarlos.

---

## 3. Costuras (Seams)

- **Dominio (`Topic.php`):** Agrega `ideaSummary`, `sourceProject`, `sourceReason`, `sourceRef` inmutables con serialización completa en `toArray()` / `fromArray()`.
- **Extractor puro (`ProjectInsightMiner.php`):** Servicio sin efectos secundarios que inspecciona un directorio local (`ADRs`, `SDDs`, `decisions.md`, `CHANGELOG.md`, `README.md`, manifiestos de stack y `git log`) devolviendo evidencia acotada y segura.
- **Servicio (`TopicService.php`):**
  - `mineProject(string $projectPath, ?string $projectName, int $maxCommits, ?string $focus): array`
  - `captureFromProject(...): Topic` (siempre `TopicStatus::Idea`, validando campos obligatorios `title`, `ideaSummary`, `script30s`, `sourceProject`, `sourceReason`)
  - `list(..., ?string $sourceProject = null): array` para filtrar ideas por proyecto origen.
- **Superficie Command-as-Atom (`ContentOperations.php`):** Declara `topics:mine-project` (`EffectProfile::readOnly()`) y `topics:capture-from-project` (`Mutation::Persistent`, `Authority::WriteAsUser`), proyectándose automáticamente a CLI (`php bin/coa`) y MCP (`php bin/coa mcp`).
