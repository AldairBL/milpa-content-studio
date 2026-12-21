# SDD-003 — Unicidad y narración visual

## Antes

Mi primer impulso era añadir animaciones nuevas a las escenas Remotion. La inspección cambia el orden: MCP envía escenas manuales, Telegram acepta escenas generadas o usa `ScriptSceneBuilder`, y ambas terminan en `TopicService`. La primera pieza debe comprobar que una identidad visual asignada una vez puede mantenerse reproducible y compartirse desde ese núcleo.

## Hallazgos

- `TopicService::renderVideo()` fija `gnome2005`; `renderPost()` fija `auto` y deriva variación desde el slug (`src/Plugins/PinguinoContentPlugin/Service/TopicService.php`, `pinguino-ds/src/design/variety.ts`).
- La semilla actual no consulta piezas anteriores; no aplica la regla de huella ni la restricción de tema + paleta en cinco piezas (`pinguino-ds/src/design/variety.ts`, `Filosofía · El Pingüino con Sombrero.md`).
- MCP envía `scenes` mediante `content:draft`; Telegram valida escenas de Ollama y tiene fallback a `ScriptSceneBuilder` (`src/Plugins/PinguinoContentPlugin/Operations/ContentOperations.php`, `src/Plugins/TelegramPlugin/Client/OllamaContentAdvisor.php`).
- `ScriptSceneBuilder` reduce el guion a tip/news/pipeline/terminal y posts tipo list/news/pipeline, sin actos editoriales diferenciados para slides de cierre y conclusión (`src/Plugins/PinguinoContentPlugin/Domain/ScriptSceneBuilder.php`).
- El movimiento existente usa entradas, tipado de terminal, pipeline escalonado y fade de escena; no es una línea de tiempo enlazada a segmentos del guion (`pinguino-ds/src/design/anim.tsx`, escenas Reel).
- Milpa proyecta una operación declarada a CLI y MCP; Telegram es otro adaptador que delega a `TopicService` (docs/adr/ADR-001-command-as-atom-milpa-operations.md, `TelegramBotService`).

## Incógnitas arquitectónicas

1. ¿Puede una identidad visual persistida en `Topic` cubrir MCP, Telegram y guiones manuales, conservarse al re-renderizar y excluir combinaciones recientes? Si no, el historial y la asignación deben ser un servicio separado antes de expandir Remotion.
2. ¿La metáfora didáctica puede representarse en el contrato de escenas actual sin degradar escenas MCP existentes? Si no, la migración del contrato debe preceder al catálogo de recursos.
3. ¿El guion puede segmentarse de forma fiable con las entradas actuales para sincronizar movimiento cada 2–3 segundos? Sin evidencia de segmentos temporizados, la sincronización fina queda diferida.

## Invariantes

- El pingüino/sombrero rojo, la marca, tipografías, zonas seguras y cierre identifican la cuenta.
- Cada recurso visual debe explicar, señalar o conectar el contenido narrado; formas de fondo son secundarias.
- Mismo tema y plan persistido producen el mismo render; una re-renderización no obtiene una nueva identidad.
- MCP, Telegram y guion manual pasan por el mismo núcleo y el render falla cerrado ante un plan inválido.
- Reels conservan sincronización con duración de voz; carruseles conservan lectura móvil y paginación.

## Costuras

- Dominio PHP posee la identidad reproducible y el historial, sin lógica propia por canal.
- El contrato de escena describe la metáfora visual y la secuencia editorial; Remotion solo representa datos validados.
- `pinguino-ds` posee paletas, patrones, recursos procedurales, layouts y movimiento.
- Telegram/Ollama y las instrucciones MCP redactan contenido dentro del contrato compartido; validación y fallback viven en el núcleo.

## Reordenamiento

- Si el plan no puede persistirse/reutilizarse, primero se resuelve una proyección durable del historial; si puede, se extienden las escenas.
- Si escenas existentes no pueden coexistir con el contrato, se hace una migración compatible antes de enriquecer el renderer.
- Si la segmentación verbal no da tiempos fiables, se conserva el movimiento por acto/escena y se posponen subtítulos y sincronía por palabra.

## Diferido con intención

- No se decide un estilo Canva único para Reels: la filosofía pide variación de escritorio y nostalgia GNOME solo donde aporta contexto.
- No se añade IA generativa de imágenes; la filosofía exige recursos producidos por código y la diversidad puede lograrse proceduralmente.
- No se afirma sincronía fonética precisa sin medidas de alineación voz/texto; se mantendrá la sincronía por escena.

