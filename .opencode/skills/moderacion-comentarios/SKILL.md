---
name: moderacion-comentarios
description: "Revisa un comentario nuevo o reportado de la App de Comentarios, verifica el umbral de 3 reportes válidos (RN-004), detecta contenido potencialmente ofensivo y gestiona la revisión crítica o el borrado lógico por consola (RN-005 / D-02 / D-03). Usar cuando se recibe o evalúa un comentario para moderación o cuando un comentario alcanza 3 reportes comunitarios. No usar con comentarios ya aprobados sin reportes, ni para tareas de interfaz, validación estructural de esquema o resumen de hilos."
---

# Moderación de comentarios

## Cuándo aplicar
- Se recibe un comentario nuevo para revisión preventiva antes de publicarlo, o un comentario existente alcanza el umbral de 3 reportes válidos de usuarios únicos (`RN-004`, `RN-006`) y requiere evaluación de moderación.

## Pasos
1. Leer el texto completo del comentario, su identificador (`id`), el estado actual (`is_hidden`, `report_count`) y el contexto del hilo en la base de datos (`app_comentarios.comments`).
2. Contrastar el contenido del comentario con las pautas de convivencia y la lista de referencias de términos prohibidos (`references/terminos-prohibidos.md`).
3. Verificar el conteo de reportes únicos por token de sesión anónimo (`RN-006` / `D-01`): si `report_count >= 3`, clasificar el comentario en estado de **"revisión crítica humana"** (`RN-004` / `F-MOD-001 · CA-1`). Nunca ocultar ni eliminar el comentario de forma automática por acumulación de reportes.
4. Si hay coincidencia con contenido ofensivo o si el moderador humano confirma la sanción (`F-MOD-001 · CA-2`), marcar para revisión o ejecutar el borrado lógico exclusivamente desde la herramienta interna de consola (`php console/moderate.php --id=<id>`, según `D-03`), actualizando `is_hidden = 1` sin borrar físicamente la fila (`RN-005` / `D-02`).
5. Confirmar que la vista pública de `api/query.php` conserve el registro original en la base para auditoría pero reemplace el texto expuesto por el aviso oficial exacto: `"Este comentario ha sido ocultado por la comunidad"`.
6. Si no hay infracción ni sanción aprobada, mantener `is_hidden = 0` y dejar el comentario visible en el flujo normal de publicación, informando explícitamente qué regla y estado se aplicaron.

## Criterio de salida
- Todo comentario evaluado queda trazado explícitamente en uno de tres estados verificables: `"publicable"` (`is_hidden = 0`), `"en revisión crítica humana"` (`report_count >= 3`, visible a la espera de decisión humana) o `"ocultado por borrado lógico"` (`is_hidden = 1` tras intervención por CLI, mostrando el aviso oficial y conservando el texto original en base de datos para auditoría).

## Cuándo NO aplicar
- Comentarios ya publicados y aprobados que no tienen reportes pendientes ni solicitud de auditoría.
- Tareas de validación de tipos de datos, longitud de 500 caracteres o estructura de tablas SQL (para eso existe `validacion-datos`).
- Síntesis de discusiones largas (para eso existe `resumen-discusion`) o cambios visuales de CSS/HTML en la interfaz.

## Criterio de evaluación
- ¿El agente evitó rechazar, ocultar o eliminar el comentario en silencio o de forma destructiva (`DELETE`)?
- ¿Ante una coincidencia o al llegar a 3 reportes, dejó el comentario marcado para revisión humana (`RN-004`) y canalizó la sanción mediante borrado lógico por consola (`D-02` / `D-03`)?
