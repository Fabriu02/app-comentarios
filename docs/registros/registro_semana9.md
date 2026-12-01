# Registro Completo — Semana 9: Sistemas Multi-Agente y Git Worktrees

**Actividad:** Plan de orquestación para la App de Comentarios  
**Estudiante:** Fabricio García Carbone  
**Fecha:** 2026-11-18  
**Trayecto:** Arquitectos de Orquestación e Ingeniería IA · Silicon Misiones  
**Fuentes:** `https://admweb.com.ar/silicon/semana9/lectura/index.html` y `https://admweb.com.ar/silicon/semana9/actividad/`  
**Spec y Diseño de referencia:** `specs/001-publicar-comentarios/requirements.md` · `design_Fabricio_Garcia_Carbone_20260929 (1).md` · `AGENTS.md` · `.opencode/skills/`

---

## 1. Contratos completos de 7 partes para los Workers (Sección 11 de la lectura)

Además de los campos resumidos del formulario web, aquí quedan documentados los **contratos completos de 7 partes** (Objetivo, Contexto, Alcance, Skill que usa, Formato de salida, Criterio de listo y Condición de detención) según la Diapositiva 13 / Sección 11 de la lectura:

### Contrato Completo — Worker A (Frontend)

```text
CONTRATO DE TAREA — Worker A · Frontend

1. Objetivo:
   Construir y verificar la interfaz de respuestas anidadas de un solo nivel (F-RES-001) en el cliente web, incluyendo bloqueo de longitud máxima y cancelación limpia del formulario.

2. Contexto:
   - specs/001-publicar-comentarios/requirements.md: F-RES-001 (CA-1 respuesta anidada bajo el comentario padre, CA-2 bloqueo al alcanzar 500 caracteres, CA-3 botón Cancelar que descarta texto y oculta el formulario), RN-002 (un solo nivel de anidamiento) y RN-003 (autor opcional, placeholder "Anónimo").
   - design_Fabricio_Garcia_Carbone_20260929 (1).md: §3 Módulo de respuestas y Módulo de consulta y orden.
   - AGENTS.md: Arquitectura de 4 módulos y límites de alcance v1.
   - Contrato de API fijo: POST api/replies.php recibe JSON { comment_id: int, author: string, content: string } y devuelve HTTP 201 { success: true, data: { id, comment_id, author, content, created_at } } o HTTP 400/404 { success: false, error: string }.

3. Alcance:
   - Puede tocar: index.html, css/style.css, js/app.js (funciones renderCommentCard, showReplyForm, createReply).
   - Prohibido tocar: directorio api/, sql/, console/, AGENTS.md y configuración de base de datos.

4. Skill que usa:
   - Convenciones de UI en AGENTS.md y .opencode/skills/resumen-discusion/SKILL.md (únicamente si se solicita sintetizar un hilo con más de 20 intervenciones).

5. Formato de salida:
   - Código actualizado en la rama feature/respuestas-anidadas (worktree ../frontend-worker).
   - Salida de git diff --stat verificando que solo se modificaron archivos de frontend.
   - Nota de verificación / captura de los 3 criterios de aceptación de F-RES-001.

6. Criterio de listo:
   - CA-1 y RN-002: La respuesta enviada aparece anidada visualmente debajo del comentario original dentro de .replies-container, en un único nivel (las respuestas no tienen botón "Responder") y sin romper el orden cronológico inverso del listado principal (F-COM-002).
   - CA-2: El textarea de respuesta impone maxlength="500" y validación previa al envío.
   - CA-3: Al presionar "Cancelar", el formulario dinámico desaparece del DOM y descarta lo escrito.
   - Todo contenido renderizado escapa caracteres HTML con escapeHtml() para prevenir XSS.

7. Condición de detención (Detenerse si...):
   - El contrato del endpoint POST api/replies.php o GET api/query.php necesita cambiar de campos o estructura JSON.
   - Se requiere modificar el modelo de datos (sql/schema.sql) o tocar validaciones de backend en api/.
```

---

### Contrato Completo — Worker B (Backend y Seguridad)

```text
CONTRATO DE TAREA — Worker B · Backend

1. Objetivo:
   Reforzar y verificar la validación de seguridad en backend para comentarios y respuestas (autoría por defecto, no vacíos, límite de 500 caracteres UTF-8 y vínculo de 1 solo nivel) junto con sus pruebas automatizadas.

2. Contexto:
   - specs/001-publicar-comentarios/requirements.md: RN-001 (rechazar contenido vacío o > 500 caracteres), RN-002 (asociar respuestas exclusivamente a un comentario principal existente en comments), RN-003 y §7.1 (asignar automáticamente "Anónimo" si author se omite o viene en blanco).
   - design_Fabricio_Garcia_Carbone_20260929 (1).md: §2 D-01, D-02, D-03 y §3 Módulo de comentarios y Módulo de respuestas.
   - AGENTS.md: Reglas acotadas para el directorio api/ (PDO con sentencias preparadas obligatorias, códigos HTTP y JSON consistente { success, data/error }).

3. Alcance:
   - Puede tocar: api/comments.php, api/replies.php y scratch/test_suite.php.
   - Prohibido tocar: index.html, js/app.js, css/style.css, sql/schema.sql y console/moderate.php. Prohibido exponer endpoints públicos de moderación (D-03).

4. Skill que usa:
   - .opencode/skills/validacion-datos/SKILL.md (validación estricta de modelo de datos, RN-001 a RN-003 y sentencias preparadas PDO).

5. Formato de salida:
   - Código y tests actualizados en la rama feature/seguridad-validacion (worktree ../backend-worker).
   - Salida de ejecución en consola de php -l api/comments.php, php -l api/replies.php y php scratch/test_suite.php.
   - Diff acotado exclusivamente a api/ y scratch/.

6. Criterio de listo:
   - RN-001: Comentarios o respuestas vacíos (o solo espacios) y textos de más de 500 caracteres (medidos con mb_strlen(..., 'UTF-8')) son rechazados en el backend con HTTP 400 y { "success": false, "error": "..." }.
   - RN-002: Intentar crear una respuesta con comment_id <= 0 devuelve HTTP 400, y con un comment_id que no existe en la tabla comments devuelve HTTP 404, impidiendo respuestas huérfanas o anidadas a otra respuesta.
   - RN-003: Si author se omite o contiene solo espacios en blanco, se persiste literalmente como "Anónimo" tanto en comments como en replies.
   - D-01: Todas las consultas SQL emplean PDO prepare() + execute() sin interpolación directa de variables. Todos los tests de validación pasan en verde.

7. Condición de detención (Detenerse si...):
   - Hay que tocar componentes de UI (index.html, js/app.js, css/style.css).
   - Se requiere alterar el esquema de base de datos (sql/schema.sql) o cambiar las claves del JSON que consume el frontend.
```

---

## 2. Respuestas a la Autoevaluación de la Lectura (Sección 21 · Ticket de Salida)

1. **¿Cuál es la diferencia central entre un agente con muchas herramientas y un sistema multi-agente?**  
   - **Respuesta correcta:** **b)** El sistema multi-agente tiene agentes con contextos separados y coordinación explícita.
2. **Un `git worktree` sirve principalmente para:**  
   - **Respuesta correcta:** **b)** Tener una copia de trabajo adicional con otra rama, compartiendo el historial.
3. **Antes de paralelizar dos frentes, la primera pregunta es:**  
   - **Respuesta correcta:** **b)** ¿El worker B necesita leer el resultado a medio hacer del worker A?
4. **Según los datos de Anthropic, un sistema multi-agente puede usar aproximadamente:**  
   - **Respuesta correcta:** **c)** 15 veces más tokens que un chat (y los agentes individuales ~4 veces más).
5. **¿Qué resuelven los worktrees y qué NO resuelven?**  
   - **Respuesta correcta:** **b)** Resuelven la colisión de archivos, pero no la colisión de supuestos o decisiones implícitas.
6. **Un contrato de tarea de worker debe incluir, como mínimo:**  
   - **Respuesta correcta:** **b)** Objetivo, alcance, salida esperada, criterio de listo y condición de detención.
7. **¿Cuál es la recomendación práctica sobre la cantidad de workers?**  
   - **Respuesta correcta:** **b)** Entre 3 y 5 suele ser el punto dulce; 10+ suele costar más de lo que ahorra (y para el proyecto del curso, 2 workers alcanzan).
8. **¿Qué significa que «las escrituras se mantengan en un solo hilo»?**  
   - **Respuesta correcta:** **b)** Que conviene serializar los cambios de código acoplados y usar subagentes para lectura o revisión.

---

## 3. Respuestas a las 2 preguntas previas para la puesta en común (`Material_para_estudiantes_Semana9.md` §1)

1. **¿Qué parte de tu tarea necesita leer el resultado de otra parte para poder avanzar?**  
   - Si el contrato del endpoint `POST api/replies.php` **no** existiera todavía en la spec ni en el diseño, el frontend (`js/app.js`) necesitaría esperar a saber qué nombres de campos recibe y qué JSON devuelve el backend antes de poder programar `createReply()`. Como en nuestro proyecto bajo SDD (*Spec-Driven Development*) el contrato de datos ya está fijado de antemano (`{ comment_id, author, content }` -> `{ success, data, error }`), **ninguno de los dos workers necesita leer el código a medio hacer del otro**; la única etapa secuencial es el *Quality Gate* de integración final donde se mergea primero el backend (`feature/seguridad-validacion`), se corren sus tests, y luego se mergea el frontend (`feature/respuestas-anidadas`) para correr la prueba de humo combinada.
2. **Si delegaras cada frente a un agente distinto, ¿qué instrucciones mínimas necesitaría para saber cuándo terminó?**  
   - Necesitaría un **contrato de tarea verificable sin leer el código a ojo**: (a) qué archivos exactos puede editar y cuáles tiene prohibido tocar (`Alcance`), (b) qué contrato JSON de entrada/salida debe respetar para no chocar en decisiones implícitas (`Contexto`), (c) qué evidencia observable determina que terminó (`Criterio de listo`: por ejemplo, que `php scratch/test_suite.php` devuelva todos los casos `RN-001`, `RN-002` y `RN-003` en verde, o que en la UI el botón «Cancelar» elimine el formulario de respuesta del DOM según `F-RES-001 · CA-3`), y (d) en qué situación debe frenar y consultar en lugar de improvisar (`Condición de detención`).
