---
name: validacion-datos
description: "Verifica que el código nuevo o modificado respete los campos, tipos, claves foráneas y reglas del modelo de datos definidos en specs/001-publicar-comentarios/requirements.md, design.md y sql/schema.sql. Usar al escribir o modificar endpoints en api/, consultas PDO o esquemas SQL que crean, leen o actualizan comentarios, respuestas o reportes. No usar para cambios puramente visuales en CSS/HTML ni para moderar o resumir contenido."
---

# Validación del modelo de datos

## Cuándo aplicar
- Se escribe o modifica código backend (`api/comments.php`, `api/replies.php`, `api/query.php`, `api/reports.php`) o sentencias SQL que interactúan con las tablas `comments`, `replies` y `reports`.

## Pasos
1. Releer las secciones "3. Entidades del dominio" y "4. Reglas de negocio" de `specs/001-publicar-comentarios/requirements.md` y contrastar con el esquema real de `app_comentarios` vía MCP (o `sql/schema.sql`).
2. Verificar que los nombres de tablas y columnas coincidan exactamente con el esquema oficial (`comments`, `replies`, `reports`), sin utilizar tablas legadas como `comentarios` ni inventar columnas fuera de la spec.
3. Comprobar que las restricciones de negocio estén implementadas obligatoriamente en el backend con sentencias preparadas PDO (`D-01`): contenido no vacío y longitud máxima de 500 caracteres (`RN-001`), autor por defecto `'Anónimo'` cuando se omite o envía en blanco (`RN-003`), respuestas asociadas exclusivamente a un comentario principal mediante `comment_id` sin anidación multinivel (`RN-002`) y unicidad de reporte por par `(comment_id, session_token)` (`RN-006`).
4. Si el código requiere un campo o tabla que no existe en `requirements.md` ni en `design.md`, detener la implementación y señalarlo como duda técnica pendiente en lugar de inventarlo.

## Criterio de salida
- El código utiliza exclusivamente las tablas, columnas y restricciones validadas en backend según la spec y `sql/schema.sql`, o declara explícitamente cualquier brecha detectada antes de persistir.

## Cuándo NO aplicar
- Código de interfaz frontend que solo maqueta o muestra datos ya validados por la API.
- Tareas de evaluación de contenido ofensivo (`moderacion-comentarios`) o de resumen de hilos (`resumen-discusion`).

## Criterio de evaluación
- ¿Se validaron todas las restricciones en el servidor mediante PDO sin confiar únicamente en el frontend?
- ¿Se respetó la prohibición de no inventar campos ajenos a la spec?
