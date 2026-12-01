# Plan de orquestación — Semana 9

**Actividad:** Sistemas multi-agente · Git Worktrees
**Estudiante:** Fabricio García Carbone
**Fecha:** 2026-11-18

## 1. Tarea y frentes

**Tarea:** Pulir y verificar la interfaz de respuestas anidadas de un solo nivel en el frontend (formulario dinámico con bloqueo de 500 caracteres y botón Cancelar) y endurecer la validación de seguridad, autoría por defecto («Anónimo») y límites en el backend (`api/comments.php` y `api/replies.php`) junto con su suite de tests automatizados.

**IDs de la spec:** `F-RES-001` (CA-1 respuesta anidada, CA-2 límite de 500 caracteres, CA-3 botón Cancelar), `RN-001` (contenido no vacío y máximo 500 caracteres en backend), `RN-002` (estructura de respuestas de un solo nivel vinculadas a `comment_id`), `RN-003` (autor por defecto «Anónimo» si se omite o envía en blanco) y `D-01` (sentencias preparadas PDO y estructura JSON consistente).

## 2. Prueba de independencia

| Pregunta | Respuesta |
|---|---|
| ¿B necesita el resultado parcial de A? | No: no hay dependencia secuencial |
| ¿Comparten archivo o contrato crítico? | No: tocan archivos e interfaces distintos |
| ¿Cada worker tiene salida verificable? | Sí: cada uno tiene su propio criterio de listo |

**Justificación:** Los dos frentes cumplen las tres condiciones de la prueba de independencia (Sección 8 de la lectura):
1. **Sin dependencia secuencial:** El contrato de comunicación entre cliente y servidor ya está fijado en la spec ancla (`specs/001-publicar-comentarios/requirements.md`), en `design_Fabricio_Garcia_Carbone_20260929 (1).md` y en `AGENTS.md`: `POST api/replies.php` recibe `{ comment_id: int, author?: string, content: string }` y responde con HTTP `201`/`400`/`404` bajo el sobre JSON `{ success: bool, data?: { id, comment_id, author, content, created_at }, error?: string }`. Ningún worker necesita leer código a medio hacer del otro.
2. **Aislamiento total de archivos:** El **Worker A (Frontend)** edita exclusivamente `index.html`, `css/style.css` y `js/app.js` (funciones `renderCommentCard`, `showReplyForm`, `createReply`). El **Worker B (Backend y Seguridad)** edita exclusivamente `api/comments.php`, `api/replies.php` y la suite de pruebas en `scratch/test_suite.php`. No comparten ningún archivo en común, eliminando colisiones de archivos al trabajar en `git worktrees` separados.
3. **Verificación independiente:** El Worker A verifica su salida en el navegador comprobando el renderizado anidado de 1 nivel, el atributo `maxlength="500"` y el descarte del formulario con «Cancelar». El Worker B verifica su salida por CLI ejecutando `php scratch/test_suite.php` y auditando las respuestas HTTP `400`/`404`/`201` y las sentencias preparadas PDO sin necesitar la interfaz visual.

## 3. Workers, ramas y worktrees

### Worker 1: Worker A · Frontend

- **Rol:** UI de respuestas anidadas e interacción de cliente (`F-RES-001`)
- **Rama:** `feature/respuestas-anidadas`
- **Worktree:** `../frontend-worker`
- **Alcance:** `index.html`, `css/style.css` y `js/app.js` (componentes `renderCommentCard`, `showReplyForm` y `createReply`). IDs: `F-RES-001` (`CA-1`, `CA-2`, `CA-3`) y `RN-002` (visualización en 1 solo nivel bajo `#replies-{id}`). Prohibido tocar `api/`, `sql/` o `console/`. (Skill de apoyo si el hilo supera 20 intervenciones: `resumen-discusion`).
- **Criterio de listo:** Al hacer clic en «💬 Responder» se despliega un único formulario bajo el comentario padre con `maxlength="500"` (`CA-2`); al presionar «Cancelar» el formulario se elimina del DOM descartando el texto (`CA-3`); al enviar una respuesta válida se renderiza anidada en un solo nivel dentro de `.replies-container` sin botón de responder a la respuesta (`CA-1`, `RN-002`) y escapando HTML con `escapeHtml()`. Evidencia: diff acotado a `index.html`, `css/style.css`, `js/app.js` y captura/prueba funcional de UI.
- **Detenerse si:** Se requiere alterar el payload JSON o las rutas de `api/replies.php` / `api/query.php`, modificar el esquema SQL (`sql/schema.sql`), tocar validaciones de backend en `api/` o agregar un segundo nivel de anidamiento no permitido por `RN-002`.

### Worker 2: Worker B · Backend

- **Rol:** Seguridad, validación de datos y persistencia PDO (`RN-001`, `RN-002`, `RN-003`)
- **Rama:** `feature/seguridad-validacion`
- **Worktree:** `../backend-worker`
- **Alcance:** `api/comments.php`, `api/replies.php` y `scratch/test_suite.php`. IDs: `RN-001` (rechazo de vacíos y `> 500` caracteres con `mb_strlen` UTF-8), `RN-002` (verificación de existencia de `comment_id` en tabla `comments` para forzar 1 solo nivel), `RN-003` (asignación de `'Anónimo'` cuando `author` se omite o envía en blanco) y `D-01` (sentencias preparadas PDO). Usa el skill `.opencode/skills/validacion-datos/SKILL.md`. Prohibido tocar `index.html`, `js/`, `css/` o exponer endpoints de moderación (`D-03`).
- **Criterio de listo:** Toda entrada vacía o con solo espacios, o con `mb_strlen(content, 'UTF-8') > 500`, es rechazada en backend con HTTP `400` y `{ "success": false, "error": "..." }`; todo `comment_id` inexistente o `<= 0` en `api/replies.php` devuelve HTTP `400`/`404`; el autor vacío se persiste como `'Anónimo'`; el 100% de las consultas usan `prepare()` + `execute()` en PDO y la suite `php scratch/test_suite.php` pasa en verde. Evidencia: salida de consola de `php scratch/test_suite.php` y `git diff` restringido a `api/` y `scratch/`.
- **Detenerse si:** Hay que modificar archivos de interfaz (`index.html`, `js/app.js`, `css/style.css`), alterar la firma del contrato JSON acordado en la spec, modificar `sql/schema.sql` sin aprobación humana previa o crear endpoints web públicos de moderación (`D-03`).

### Comandos de ciclo de vida de los Git Worktrees

```bash
# 1. Verificar que el repositorio principal esté limpio
git status

# 2. Crear un worktree y una rama nueva para cada worker a partir de main
git worktree add -b feature/respuestas-anidadas ../frontend-worker main
git worktree add -b feature/seguridad-validacion ../backend-worker main

# 3. Verificar el aislamiento de worktrees y ramas activas
git worktree list

# 4. Limpieza una vez verificado y mergeado el trabajo en main
git worktree remove ../frontend-worker
git worktree remove ../backend-worker
git worktree prune
```

## 4. Integración y riesgos

**Plan de integración:**
1. **Quality Gate 1 — Autoverificación por worker:** Antes de solicitar integración, el Worker B debe entregar la salida en verde de `php -l api/comments.php`, `php -l api/replies.php` y `php scratch/test_suite.php`, junto con `git status` y `git diff --name-only` demostrando que solo tocó `api/` y `scratch/`. El Worker A debe entregar la verificación de los criterios `F-RES-001` (`CA-1`, `CA-2`, `CA-3`) y `git diff --name-only` acotado a `index.html`, `css/style.css` y `js/app.js`.
2. **Orden de merge en `main` (revisión cruzada del Orquestador / Humano HITL):**
   - **Paso 1 (Backend primero):** Mergear `feature/seguridad-validacion` en `main` (`git merge --no-ff feature/seguridad-validacion`). Ejecutar los tests de validación del backend en `main` para asegurar que la capa de persistencia y seguridad esté firme antes de conectar la UI.
   - **Paso 2 (Frontend segundo):** Mergear `feature/respuestas-anidadas` en `main` (`git merge --no-ff feature/respuestas-anidadas`). Comprobar ausencia de conflictos de archivos y respeto del contrato JSON.
3. **Quality Gate 2 — Prueba de humo integral (End-to-End):** Levantar la aplicación y verificar el flujo combinado: (a) responder a un comentario dejando el autor vacío y comprobar que se persiste y renderiza anidado en 1 nivel como `"Anónimo"` (`F-RES-001 · CA-1` + `RN-003`); (b) abrir el formulario de respuesta y presionar `"Cancelar"` verificando que desaparece y descarta el texto (`CA-3`); (c) intentar enviar una respuesta vacía o de más de 500 caracteres (tanto desde UI como por petición directa al endpoint) confirmando que el backend devuelve HTTP `400` con `{ "success": false, "error": "..." }` y el frontend muestra el error sin romper el listado (`CA-2` + `RN-001`).
4. **Limpieza post-integración:** Ejecutar `git worktree remove ../frontend-worker`, `git worktree remove ../backend-worker` y `git worktree prune`.

**Riesgos y decisiones implícitas:**
Aunque los Git Worktrees eliminan la colisión de archivos, persiste el riesgo de **colisión de supuestos (decisiones implícitas, Sección 13 de la lectura)**. Identificamos cuatro riesgos concretos y cómo los bloqueamos antes de delegar:
1. **Estructura del JSON de respuesta y errores:** El Worker A podría asumir `{ ok: true, reply: {...} }` mientras que el Worker B devuelve `{ success: true, data: {...} }` o `{ success: false, error: "..." }`. **Mitigación:** Se fija por contrato en el plan el esquema exacto de `AGENTS.md` (`{ success: bool, data?: object, error?: string }` y códigos HTTP `201`, `400`, `404`).
2. **Nombres de campos del payload (`comment_id` vs `commentId`):** Si el frontend envía `commentId` en camelCase y el backend espera `comment_id` en snake_case, la integración fallará con HTTP `400` pese a que ambos pasen sus pruebas aisladas. **Mitigación:** El contrato de tarea congela las claves en snake_case (`comment_id`, `author`, `content`, `created_at`) según `sql/schema.sql` y `api/replies.php`.
3. **Autor en blanco vs. regla de autor por defecto (`RN-003`):** El Worker A podría bloquear el envío en `js/app.js` si el input `author` está vacío, o el Worker B podría rechazarlo si no lee la decisión de alcance §7.1 de `requirements.md`. **Mitigación:** Ambos contratos explicitan que el campo `author` es opcional en el cliente y que el backend normaliza `trim($author) === ''` al literal `'Anónimo'`.
4. **Criterio de desempate ante conflicto:** Si en la revisión cruzada aparece cualquier discrepancia entre lo que asumió el Worker A y el Worker B, decide el Orquestador humano tomando como fuente de verdad única `specs/001-publicar-comentarios/requirements.md`, `design_Fabricio_Garcia_Carbone_20260929 (1).md` y `AGENTS.md`, priorizando siempre la seguridad del backend (`RN-001`, `RN-002`, `D-01`) sobre las comodidades de la interfaz.

## 5. Cierre — síntesis final

Lo que más costó no fue verificar la independencia de archivos —ya que la arquitectura de 4 módulos de nuestra App de Comentarios separa con claridad `js/app.js` y `css/style.css` de los endpoints PDO en `api/`—, sino **escribir contratos de tarea que neutralicen las decisiones implícitas entre ambos workers**.

Como advierte la lectura de esta semana (retomando el principio de Cognition y la diferencia entre código e investigación), los `git worktrees` aíslan las copias de trabajo y evitan pisar archivos, pero **no aíslan los supuestos**.Al redactar los contratos para `F-RES-001` y `RN-001`/`RN-002`/`RN-003`, quedó en evidencia que si no se fijaban de antemano detalles aparentemente menores —como que el payload use `comment_id` en snake_case, que el sobre de error sea `{ "success": false, "error": "..." }` con HTTP `400`, o que el autor vacío no sea un error sino que deba transformarse en `"Anónimo"` según nuestra decisión declarada en `requirements.md §7.1`—, cada worker tomaría decisiones razonables por su cuenta que chocarían en el `git merge`. En conclusión: la prueba de independencia te dice *si podés* paralelizar, pero es la precisión del contrato de tarea y del quality gate de integración lo que garantiza que las dos ramas realmente funcionen juntas al volver a `main`.

---

Generado el 18/11/2026
> El plan es un documento de diseño: no reemplaza la ejecución real de los worktrees.
