# Plan 003 — Narración visual distinta por pieza

## Orden por radio de refutación

1. **Slice A — Identidad visual común y no repetición reciente.** Si falla, el resto de estilos y animaciones no puede cumplir la promesa de unicidad para todos los canales. Debe cubrir Topic, selección determinista, historial, persistencia y props de Reel/Post.
2. **Slice B — Secuencia Canva de carrusel.** Depende de una identidad reutilizable; comprobar portada, explicación, conclusión/comparación y CTA con composición visual continua.
3. **Slice C — Metáforas procedurales y esquema compartido.** Comprueba que escenas tipadas describen relaciones visuales (nodos, conexiones, estados) y que MCP/Telegram/fallback producen el mismo contrato.
4. **Slice D — Movimiento narrativo del Reel.** Añade movimiento por acto, entrada de recursos al hablar y tres tempos, sujeto a evidencia de timing; respeta zonas seguras y duración real del audio.

## Slice A

**Pregunta:** ¿Puede cada `Topic` obtener y conservar una huella determinista que no coincida con las últimas cinco identidades visuales, sin importar el canal de entrada?

**Refuta:** Un mismo tema cambia de identidad al volver a renderizarse; MCP/Telegram usan asignaciones distintas; o una huella completa/tema+paleta colisiona con la ventana reciente aunque exista una alternativa válida.

**Evidencia:** La identidad serializada en el Topic se conserva tras cargar/guardar; se selecciona igual para la misma pieza; y dos temas sucesivos con historias compartidas obtienen huellas distintas y evitan tema+paleta recientes. Ejecutar una observación reproducible cuando el usuario autorice verificación.

**No ahora:** No construir todavía catálogo de iconos/metáforas, sincronía con subtítulos, nuevos estados editoriales ni publicación automática.

## Dependencias

Slice B depende de A. Slice C puede avanzar después de A y es independiente de B. Slice D depende de C y del resultado de la pregunta 3 de SDD-003. Todo lo posterior a A es provisional y se reordena según su evidencia.

