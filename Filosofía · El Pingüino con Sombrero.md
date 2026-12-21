# El Pingüino con Sombrero: filosofía de la cuenta

*Dev Studio · Code • Architecture • Tips*

## Esencia

Enseñamos código como se lo explicaría un amigo que sabe: con un buen ejemplo, algo que se pueda **ver** y una idea que se quede. Nuestra mascota es Tux con sombrero rojo: lo libre y técnico (Linux) con carácter propio.

**Mantra:** *Un sombrero, mil escritorios.*

**Promesa:** cada publicación te enseña una idea y no se parece a ninguna de las anteriores.

## Los 5 principios

### 1. Un sombrero, mil escritorios

La identidad es constante y la forma es variable.

- **Constante:** el pingüino con sombrero, el cian neón del anillo, el rojo del sombrero, Montserrat para títulos y JetBrains Mono para código, el cierre con el @.
- **Variable:** el tema (GNOME 2005, neón, editor, plano), la paleta de acentos, el patrón de fondo, el layout, el ritmo de animación y las transiciones.

Si alguien ve la pieza sin el logo, debe reconocer la cuenta por el sombrero rojo, el código y el cuidado visual.

### 2. Se ve lo que se explica

Cada concepto tiene una metáfora visual. Si un elemento no ayuda a entender, no entra.

- El problema N+1 se muestra como decenas de cápsulas de consulta frente a una sola.
- Una petición HTTP es un paquete que viaja entre iconos: navegador, servidor, base de datos.
- Una arquitectura en capas se construye pieza por pieza, y la capa que se explica se ilumina.

El adorno sin significado se queda fuera.

### 3. Una idea, un ejemplo, una conclusión

Una pieza enseña una sola cosa. Estructura: gancho, ejemplo concreto, conclusión que se pueda aplicar hoy.

### 4. Nostalgia con propósito

GNOME 2005 es el escritorio de una época en la que el software se hacía con oficio. Es nuestro lenguaje visual de herencia, no un disfraz. Lo usamos sobre todo para Linux, kernel y noticias de sistema, donde el contexto lo pide.

### 5. Hecho con código

Los iconos, diagramas, fondos y animaciones los genera Remotion. La cuenta enseña a programar y predica con el ejemplo: cada pieza sale de una especificación y una semilla, y se puede reproducir.

## Voz

- Cercana y directa, con humor ligero. Hablamos de tú.
- Frases cortas. Técnica sin ser críptica y sin hacer sentir tonto a nadie.
- Español claro: los términos técnicos en inglés se mantienen cuando así se usan en el trabajo (query, commit, deploy).

Ejemplos de gancho:

- «Tu consulta se está ejecutando 100 veces y no lo sabes.»
- «Este comando de Linux te ahorra media hora al día.»
- «Llegó Linux 7.3: lo que sí cambia para ti.»

## Regla de unicidad

Cada pieza tiene una **huella**: tema + paleta + patrón + layout + ritmo.

- Ninguna pieza repite huella con una anterior.
- No se repite la combinación tema + paleta dentro de las últimas 5 piezas.
- Cada pieza usa una semilla propia, por ejemplo fecha-tema (`2026-12-17-n-mas-1`).
- **Regla del sombrero:** en toda pieza aparece al menos un acento rojo. Es lo único que nunca se quita.

El sistema lo comprueba con `npm run check`.

## Principios de movimiento

1. **El movimiento explica.** Cada animación debe señalar, conectar o transformar algo. Si solo decora, es suave y de fondo.
2. **Algo cambia cada 2 o 3 segundos** para sostener la atención.
3. **Tres tempos:** rápido en el gancho (0 a 2 s), medio en la explicación, calmado en el cierre.
4. **Lo que se dice, se ve:** el elemento visual aparece justo cuando se menciona.
5. **Zonas seguras:** nada importante bajo la interfaz de Instagram (220 px arriba, 380 px abajo).

## Carrusel estilo Canva

- **Slide 1:** gancho con título grande y un icono-sticker.
- **Slides 2 a 5:** una idea visual por slide, con un máximo de unas 30 palabras.
- **Penúltimo:** resumen o comparación (antes / después).
- **Último:** llamada a la acción (guardar, compartir, seguir).
- **Fondo panorámico continuo:** las formas cruzan de un slide al siguiente para invitar a deslizar.
- Numeración (1/6), flecha de deslizar e iconos propios hechos con código.

## Pilares de contenido (sugerencia de reparto)

| Pilar | Qué es | Peso |
| --- | --- | --- |
| Tips | Un truco de PHP, Doctrine, Alpine, Tailwind o Linux | 60 % |
| Noticias | Lo que pasó en el mundo Linux/dev, explicado en 30 s | 20 % |
| Arquitectura | Cómo se organiza un sistema, con diagramas animados | 15 % |
| Terminal | Comandos y trucos en vivo | 5 % |

## Checklist antes de publicar

- [ ] ¿Enseña una sola idea?
- [ ] ¿Hay algo que se ve y que ilustra la explicación?
- [ ] ¿El gancho funciona en el primer segundo?
- [ ] ¿La huella es nueva (`npm run check`)?
- [ ] ¿Aparece el rojo del sombrero?
- [ ] ¿Está dentro de las zonas seguras?
- [ ] ¿Cierra con una llamada a la acción?
