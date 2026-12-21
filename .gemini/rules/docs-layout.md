---
description: Organización obligatoria de ADRs y SDDs en docs/
---

# Regla de estructura de `docs/adr/` y `docs/sdd/`

- **`docs/adr/` es exclusivo para ADRs.** Solo puede contener archivos Markdown con formato `ADR-NNN-slug-en-minusculas.md`. Nunca colocar `README.md`, notas, subcarpetas, `.gitkeep` ni ningún otro archivo dentro de `docs/adr/`.
- **`docs/sdd/` aloja todos los SDDs del proyecto.** Todo SDD nuevo o existente debe vivir exclusivamente en `docs/sdd/` con formato `SDD-NNN-slug-en-minusculas.md`. Nunca crear archivos `SDD-*.md` en la raíz de `docs/` ni en otra subcarpeta.
- Esta estructura está verificada automáticamente por `scripts/gates/verify-docs-layout.php` (en `.githooks/pre-commit` y `scripts/ci/run-gates.sh`) y por `tests/Framework/DocsLayoutTest.php`.
