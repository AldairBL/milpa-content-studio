# 0001 · Founding acta — pinguino-content (@elpinguinoconsombrero)

**When**: 2026-12-16T19:21:29Z.
**What**: this app was founded through `foundation:found` — the domain was named by the human and the write passed the operation's consent gate.

**Declared**:

```json
{
    "schema": "milpa.foundation/v1",
    "domain": "pinguino-content (@elpinguinoconsombrero)",
    "objective": "Orquestar de forma gobernada la generación de guiones, voz en Python (edge-tts), Reels e imágenes en Remotion para Instagram.",
    "boundaries": [
        "Nunca publicar o aprobar un tema sin aprobación humana explícita (approvedBy).",
        "Nunca modificar ni borrar storage/data/topics.json fuera de TopicService y TopicStateMachine.",
        "Nunca ejecutar renders o síntesis de voz saltándose las guardas de la máquina de estados."
    ],
    "authorities": {
        "product": "human",
        "destructive_changes": "human"
    },
    "founded_at": "2026-12-16T19:21:29Z"
}
```

Amending this constitution is a recorded decision in this directory — never a silent edit of `foundation.json`.
