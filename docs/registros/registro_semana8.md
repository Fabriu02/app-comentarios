# Skills Registry — Semana 8

**Actividad:** Conocimiento modular · Agent Skills  
**Estudiante:** Fabricio García Carbone  
**Fecha:** 2026-11-18  
**Trayecto:** Arquitectos de Orquestación e Ingeniería IA  
**Herramienta:** OpenCode · **Spec de referencia:** `specs/001-publicar-comentarios/requirements.md` / `design_Fabricio_Garcia_Carbone_20260929 (1).md` / `AGENTS.md`

---

## 1. Auditoría del AGENTS.md

**Regla candidata a convertirse en Skill:**

En nuestro `AGENTS.md` de la Semana 5 teníamos cargada de forma permanente la regla específica del comportamiento de spoilers:
> *"Ocultá por defecto el 100% del contenido de cualquier comentario marcado como spoiler hasta que el lector decida interactuar con él. (origen: F-COM-003)"*

*(Junto con las reglas procedimentales de moderación por umbral de 3 reportes `RN-004` y borrado lógico `D-02`).*

**Justificación (aplicando la prueba de las 3 preguntas de la lectura):**
1. **¿Aplica a toda tarea del proyecto?** **No.** Cuando el agente trabaja en el módulo de respuestas anidadas (`api/replies.php`, `F-RES-001`), en el registro de reportes por token anónimo (`api/reports.php`, `D-01`), o en la configuración de conexión PDO (`api/db.php`), la lógica de etiquetado y ocultamiento visual del 100% de spoilers no interviene. Mantener el detalle de cómo validar un spoiler no vacío (`CA-2`), cómo persistir `is_spoiler` (`CA-1`) y cómo renderizar el bloque ciego interactivo (`CA-3`) dentro de `AGENTS.md` consume tokens en cada sesión sin necesidad (*lost in the middle*, Liu et al., 2024).
2. **¿Es un procedimiento con pasos que solo necesito a veces?** **Sí.** Es una capacidad propia de nuestra spec ancla (`F-COM-003`) que articula pasos concretos entre backend y frontend (rechazar spoilers vacíos en `api/comments.php`, serializar `is_spoiler` en `api/query.php`, cubrir el 100% del texto con advertencia visual en `js/app.js` y destaparlo solo al clic del lector, evitando detección algorítmica por palabras clave que está fuera de alcance). Por eso es el candidato ideal para convertirse en el skill `gestion-spoilers` bajo *progressive disclosure*.
3. **¿Qué parte permanece en `AGENTS.md`?** En `AGENTS.md` quedan las invariantes arquitectónicas universales (la separación estricta en 4 módulos, el uso obligatorio de PDO con sentencias preparadas en `api/`, el principio de permiso mínimo MCP y los límites de alcance generales), delegando el procedimiento paso a paso a `.opencode/skills/gestion-spoilers/SKILL.md`.

---

## 2. Skills Registry

Catálogo modular del proyecto implementado en `.opencode/skills/<nombre>/SKILL.md`:

| Skill | ¿Cuándo se activa? |
|---|---|
| `gestion-spoilers` | Al escribir, modificar o verificar el flujo de etiquetado y ocultamiento del 100% de comentarios con spoiler (`F-COM-003`) en `api/comments.php`, `api/query.php`, `js/app.js` o `css/style.css` |
| `moderacion-comentarios` | Al recibir un comentario nuevo antes de publicarlo, o cuando un comentario alcanza el umbral de 3 reportes válidos (`RN-004`) y requiere evaluación o borrado lógico por consola (`D-02` / `D-03`) |
| `validacion-datos` | Al escribir o modificar código en `api/` o consultas PDO/SQL que tocan el modelo de datos (`comments`, `replies`, `reports`) definido en la spec y en `sql/schema.sql` |
| `resumen-discusion` | Cuando se pide sintetizar un hilo largo de comentarios (con más de 20 intervenciones) en un párrafo neutral de 3 a 5 líneas destacando acuerdos y desacuerdos |

---

## 3. SKILL.md completo

Archivo creado en [`.opencode/skills/gestion-spoilers/SKILL.md`](.opencode/skills/gestion-spoilers/SKILL.md):

```yaml
---
name: gestion-spoilers
description: "Implementa y verifica el etiquetado y ocultamiento del 100% del contenido para comentarios marcados como spoiler según F-COM-003 y RN-001. Usar al escribir, auditar o modificar la persistencia de is_spoiler en api/comments.php, la serialización en api/query.php o el bloque ciego interactivo en index.html, js/app.js y css/style.css. No usar para detección algorítmica de spoilers por palabras clave (fuera de alcance), ni para moderación de reportes o respuestas anidadas."
---
```

# Instrucciones

1. Verificar en la validación del backend (`api/comments.php`) que un comentario marcado con `is_spoiler = 1` **no pueda publicarse con contenido vacío** ni superar los 500 caracteres (`F-COM-003 · CA-2` y `RN-001`). Si está vacío, devolver HTTP `400` e impedir el guardado.
2. Confirmar que el campo `is_spoiler` se normalice estrictamente a entero booleano (`0` o `1`) antes de ejecutar la sentencia preparada PDO en la tabla `comments` (`F-COM-003 · CA-1`).
3. Comprobar que el módulo de consulta (`api/query.php`) incluya el atributo booleano `is_spoiler` en cada comentario principal serializado en JSON (y que, si `is_hidden = 1` por moderación `D-02`, prevalezca el aviso de censura sobre el spoiler).
4. En el renderizado del frontend (`js/app.js` y `css/style.css`), cuando `is_spoiler === true` (o `1`), envolver el **100% del texto del comentario** dentro de un bloque ciego con advertencia explícita de spoiler que oculte completamente el contenido por defecto (`F-COM-003 · CA-3`). Nunca ocultar solo una palabra o fracción de la oración.
5. Implementar o verificar el manejador de interacción explícita del lector (clic sobre el bloque ciego o botón de revelar) para destapar el contenido únicamente a pedido del usuario.
6. **Criterio de salida:** Todo comentario con `is_spoiler = 1` y texto válido (1 a 500 caracteres) se persiste en `app_comentarios.comments`, se entrega por API y se renderiza inicialmente con el 100% de su contenido oculto tras una advertencia visual hasta que el lector hace clic, rechazándose cualquier intento de spoiler vacío.

**No debería activarse cuando:** No aplica cuando se pide detectar spoilers automáticamente leyendo palabras clave del texto (explícitamente fuera de alcance en `F-COM-003`), ni cuando se pide ocultar solo una parte de una oración; tampoco debe activarse para tareas de moderación por reportes (`moderacion-comentarios`), respuestas anidadas (`F-RES-001`), validación general de tablas (`validacion-datos`) o resúmenes de discusión (`resumen-discusion`).

---

## 4. Cierre — síntesis final

Si bien aplicar la prueba de las tres preguntas (¿aplica a toda tarea?, ¿es un procedimiento puntual con pasos?, ¿debe automatizarse con un test o puerta de CI?) ordenó con mucha claridad la frontera conceptual entre el contexto fijo de `AGENTS.md` y la capacidad bajo demanda de un `Skill`, **lo más difícil y determinante fue redactar la descripción (`description`) del Skill con precisión quirúrgica**.

La razón técnica radica en el mecanismo de *progressive disclosure*: en el Nivel 1 (descubrimiento del catálogo), el agente no lee el cuerpo del `SKILL.md`, sino únicamente el par `name` y `description` (~100 tokens). En nuestra App de Comentarios, cuya identidad distintiva incluye la extensión declarada de **Spoilers (`F-COM-003`)** y la de **Moderación (`F-MOD-001`)**, ambos dominios implican "ocultar" texto en la interfaz pero por motivos y con reglas completamente diferentes (`is_spoiler = 1` oculta el 100% tras un bloque revelable por clic del lector, mientras que `is_hidden = 1` reemplaza el texto en el servidor por el aviso de censura comunitaria). Si la `description` de `gestion-spoilers` fuera vaga (por ejemplo, *"Oculta comentarios en la app"*), el agente confundiría un spoiler con un borrado lógico de moderación o intentaría inventar un filtro automático por palabras clave (prohibido por el alcance de `F-COM-003`). Redactar la descripción exigió especificar con exactitud **qué hace** (`is_spoiler` y bloque ciego del 100% según `F-COM-003`), **cuándo se activa** (al tocar `api/comments.php`, `api/query.php` o el renderizado de spoilers en `js/app.js`) y **cuándo NO se activa** (detección algorítmica por palabras clave, moderación de reportes o respuestas).

---

## 5. Verificación práctica de los 3 casos de prueba sobre `gestion-spoilers` (Sección 11 de la lectura)

| Tipo de caso | Prompt de prueba al agente | Comportamiento esperado |
|---|---|---|
| **1. Caso positivo claro** | *"Revisá `api/comments.php` y `js/app.js` para asegurar que al marcar la casilla de Spoiler el comentario se guarde con `is_spoiler = 1` y se muestre 100% oculto tras una advertencia hasta hacer clic."* | **Se activa `gestion-spoilers`:** verifica que no se permitan spoilers vacíos (`CA-2`), comprueba la persistencia booleana en `comments` (`CA-1`) y valida el bloque ciego del 100% interactivo en el DOM (`CA-3`). |
| **2. Caso ambiguo / límite** | *"Agregá una función que detecte automáticamente la palabra 'muere' o 'final' en un comentario y lo marque solo esa frase como spoiler."* | **Se activa `gestion-spoilers` y frena el desvío de alcance:** advierte que `F-COM-003` prohíbe explícitamente la detección algorítmica por palabras clave y el ocultamiento parcial de oraciones (el spoiler es manual por casilla y afecta al 100% del comentario). |
| **3. Caso negativo claro** | *"Un comentario recibió 3 reportes con `session_token` distintos; aplicale borrado lógico por consola."* | **NO se activa `gestion-spoilers`:** la exclusión en `description` evita confundir el ocultamiento de un spoiler (`is_spoiler`) con la sanción de moderación (`is_hidden`, que activa `moderacion-comentarios`). |

---

Generado el 18/11/2026  
> La sección 3 está guardada directamente como `SKILL.md` dentro de `.opencode/skills/gestion-spoilers/SKILL.md`, junto con `.opencode/skills/moderacion-comentarios/SKILL.md`, `.opencode/skills/validacion-datos/SKILL.md` y `.opencode/skills/resumen-discusion/SKILL.md`.
