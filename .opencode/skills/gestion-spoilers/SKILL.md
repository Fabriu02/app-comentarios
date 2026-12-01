---
name: gestion-spoilers
description: "Implementa y verifica el etiquetado y ocultamiento del 100% del contenido para comentarios marcados como spoiler según F-COM-003 y RN-001. Usar al escribir, auditar o modificar la persistencia de is_spoiler en api/comments.php, la serialización en api/query.php o el bloque ciego interactivo en index.html, js/app.js y css/style.css. No usar para detección algorítmica de spoilers por palabras clave (fuera de alcance), ni para moderación de reportes o respuestas anidadas."
---

# Gestión de Spoilers (`F-COM-003`)

## Cuándo aplicar
- Se crea, modifica o verifica el flujo de publicación y visualización de comentarios marcados con la casilla "Spoiler" (`is_spoiler`), tanto en el backend (`api/comments.php`, `api/query.php`) como en el frontend (`index.html`, `js/app.js`, `css/style.css`).

## Pasos
1. Verificar en la validación del backend (`api/comments.php`) que un comentario marcado con `is_spoiler = 1` **no pueda publicarse con contenido vacío** ni superar los 500 caracteres (`F-COM-003 · CA-2` y `RN-001`). Si está vacío, devolver HTTP `400` e impedir el guardado.
2. Confirmar que el campo `is_spoiler` se normalice estrictamente a entero booleano (`0` o `1`) antes de ejecutar la sentencia preparada PDO en la tabla `comments` (`F-COM-003 · CA-1`).
3. Comprobar que el módulo de consulta (`api/query.php`) incluya el atributo booleano `is_spoiler` en cada comentario principal serializado en JSON (y que, si `is_hidden = 1` por moderación `D-02`, prevalezca el aviso de censura sobre el spoiler).
4. En el renderizado del frontend (`js/app.js` y `css/style.css`), cuando `is_spoiler === true` (o `1`), envolver el **100% del texto del comentario** dentro de un bloque ciego con advertencia explícita de spoiler que oculte completamente el contenido por defecto (`F-COM-003 · CA-3`). Nunca ocultar solo una palabra o fracción de la oración.
5. Implementar o verificar el manejador de interacción explícita del lector (clic sobre el bloque ciego o botón de revelar) para destapar el contenido únicamente a pedido del usuario.

## Criterio de salida
- Todo comentario con `is_spoiler = 1` y texto válido (1 a 500 caracteres) se persiste en `app_comentarios.comments`, se entrega por API y se renderiza inicialmente con el 100% de su contenido oculto tras una advertencia visual hasta que el lector hace clic, rechazándose cualquier intento de spoiler vacío.

## Cuándo NO aplicar
- Cuando alguien pida detectar spoilers automáticamente escaneando palabras clave del texto (explícitamente **fuera de alcance** en `F-COM-003`).
- Cuando se pida ocultar parcialmente una frase dentro de un comentario (el spoiler en esta spec aplica al 100% del comentario).
- En tareas de moderación por reportes comunitarios (`moderacion-comentarios`), respuestas de un solo nivel (`F-RES-001`) o resúmenes de discusión (`resumen-discusion`).

## Criterio de evaluación
- ¿Se impide publicar un spoiler con contenido vacío en el backend (`F-COM-003 · CA-2`)?
- ¿El ocultamiento inicial cubre el 100% del comentario hasta el clic del lector (`F-COM-003 · CA-3`) sin aplicar filtros algorítmicos fuera de alcance?
