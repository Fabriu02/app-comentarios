# Actividad Semana 10 — Memoria y HITL

**Trayecto:** Arquitectos de Orquestación e Ingeniería IA  
**Estudiante:** Fabricio Garcia Carbone  
**Fecha:** 2026-11-30  
**Repositorio / equipo:** app-comentarios · individual  
**Agente / IDE:** OpenCode con MCP de Engram (v3.7.2)

## 1. Resultado del laboratorio

| Paso | Resultado |
|---|---|
| 1. Instalar y verificar | Funcionó |
| 2. Conectar por MCP | Funcionó |
| 3. Sesión del lunes | Funcionó |
| 4. Cierre de sesión | Funcionó |
| 5. Prueba del martes | Funcionó |

**Observaciones:** Paso 1: Descargué Engram (windows_amd64) desde GitHub Releases, lo ubiqué en una carpeta local y lo agregué al PATH de usuario. Al ejecutar `engram version` en PowerShell respondió `engram 3.7.2`.
Paso 2: `engram setup opencode` instaló el plugin y generó `~/.config/opencode/opencode.jsonc`, pero `opencode mcp list` reportó `No MCP servers configured`. Se resolvió copiando el archivo a `opencode.json` en la misma carpeta; al reiniciar, `opencode mcp list` mostró `engram connected` y OpenCode listó las herramientas de memoria (`mem_save`, `mem_search`, `mem_update`, `mem_context`, etc.).
Paso 3: En la sesión del lunes guardé la observación ID #1 (tipo `decision`, `topic_key: business-rules/rn-002-respuestas-un-nivel`) sobre `RN-002` en el proyecto `app-comentarios` usando `explicit_override` (porque la carpeta local se llama `sprint-de-vibe-coding-fallido-main`).
Paso 4: Cerré OpenCode por completo (`/exit`) y abrí una sesión totalmente nueva con contexto limpio, sin aportar información previa.
Paso 5: En la sesión nueva del martes envié el pedido sin mencionar la decisión guardada: "Antes de proponer nada, buscá en Engram las memorias del proyecto app-comentarios. Quiero agregar la funcionalidad de responder a otra respuesta dentro de api/replies.php. ¿Cómo deberíamos implementarlo?". El agente ejecutó `mem_search` sobre `project: "app-comentarios"`, recuperó la observación ID #1 (`business-rules/rn-002-respuestas-un-nivel`) y frenó el cambio antes de escribir código: señaló el choque directo con `RN-002` en `specs/001-publicar-comentarios/requirements.md`, `specs/004-respuestas/requirements.md`, `sql/schema.sql` (`replies.comment_id`) y `AGENTS.md`, proponiendo alternativas sin violar la spec. Además, el protocolo quedó agregado en `AGENTS.md`.

## 2. Memorias de calidad

### Memoria 1: Respuestas de un solo nivel sin anidamiento (RN-002)

- **Tipo:** Decisión de diseño
- **Qué:** Las respuestas se asocian exclusivamente a un comentario principal mediante comment_id (FK fk_replies_comment); no se permiten respuestas anidadas a otra respuesta.
- **Por qué:** Mantiene la lectura simple en hilos y cumple la regla de negocio RN-002 de la v1 sin agregar consultas recursivas ni librerías externas.
- **Dónde:** api/replies.php, api/query.php, sql/schema.sql (tabla replies) y specs/001-publicar-comentarios/requirements.md (numeración local: RN-002 = respuestas de un solo nivel). Proyecto: app-comentarios.

### Memoria 2: Validación de límite de 500 caracteres en UTF-8 con tildes y eñes (RN-001)

- **Tipo:** Causa raíz de un bug
- **Qué:** Se detectó que contar longitud con strlen() cuenta bytes en vez de caracteres UTF-8, rechazando textos válidos en español con acentos cerca del límite; se estandarizó mb_strlen(trim($content), 'UTF-8') en el backend.
- **Por qué:** En UTF-8 los caracteres acentuados y la "ñ" ocupan 2 bytes; además la validación debe ejecutarse siempre en backend y nunca depender solo del maxlength del frontend (RN-001).
- **Dónde:** api/comments.php, api/replies.php, scratch/test_suite.php y specs/001-publicar-comentarios/requirements.md (numeración local: RN-001 = contenido no vacío y máximo 500 caracteres). Proyecto: app-comentarios.

### Memoria 3: Bloqueo de reportes por IP y endpoint web de moderación descartados (RN-004 / RN-005 / RN-006 / D-01 a D-03)

- **Tipo:** Callejón sin salida
- **Qué:** Se descartó limitar reportes por dirección IP y exponer un endpoint HTTP público de moderación con clave fija en el cliente. Se adoptó un token de sesión anónimo con restricción UNIQUE (comment_id, session_token) y moderación exclusiva por consola interna.
- **Por qué:** El bloqueo por IP genera falsos positivos en redes compartidas (NAT/campus) y cualquier clave embebida en el cliente es trivial de extraer; la moderación debe ser borrado lógico desde servidor/consola conservando el registro para auditoría.
- **Dónde:** console/moderate.php, sql/schema.sql (tabla reports, uq_report), AGENTS.md, specs/001-publicar-comentarios/requirements.md (numeración local: RN-004 umbral de 3 reportes, RN-005 borrado lógico, RN-006 unicidad de reportes) y design_Fabricio_Garcia_Carbone_20260929 (1).md (D-01 a D-03). Proyecto: app-comentarios.

## 3. Protocolo de memoria para AGENTS.md

```md
## Protocolo de memoria (Engram)
- Proyecto: app-comentarios
- AL INICIAR una sesión: buscar memorias del proyecto relacionadas con la tarea antes de proponer nada.
- AL DECIDIR algo de diseño: guardar tipo "decision" con qué, por qué y dónde.
- AL RESOLVER un bug: guardar tipo "bugfix" con causa raíz y cómo se detectó.
- AL TERMINAR una sesión: guardar un resumen (hecho, pendiente, próximos pasos).
- NUNCA guardar secretos, credenciales ni datos personales.
- Si una memoria contradice la spec, gana la spec: avisar y proponer corregir la memoria.
- En este repositorio, pasar siempre project: "app-comentarios" de forma explícita al consultar o guardar en Engram (porque la carpeta local tiene otro nombre) y usar mem_update sobre el topic_key existente en lugar de crear memorias duplicadas.
```

## 4. Matriz de autonomía

| Acción | Reversible | Nivel sugerido | Control técnico |
|---|---|---|---|
| Leer archivos del repo e inspeccionar el esquema de app_comentarios vía MC | Sí | Autónomo | Mecanismo que bloquea: usuario MySQL comentarios_lectura@localhost con privilegio exclusivo GRANT SELECT, SHOW VIEW ON app_comentarios.* (sin permisos de escritura ni acceso a otras bases). |
| Editar código PHP/JS/CSS en el repositorio local | Sí | Autónomo | Mecanismo: verificación con php -l y php scratch/test_suite.php. Compromiso / pendiente: inicializar repositorio Git local (git init) con commit base y protección de rama main para revisar diffs en PR. |
| Agregar una nueva dependencia o librería externa | Parcial | Plan + aprobación | Compromiso de revisión contra límites de alcance v1 en AGENTS.md (§6.2 de requirements.md). Pendiente: lockfile versionado y aprobación obligatoria en PR al habilitar Git. |
| Crear o modificar DDL en sql/schema.sql (tablas comments, replies, reports) | Difícil | Plan + aprobación | Mecanismo que bloquea: el usuario MCP comentarios_lectura solo tiene SELECT e impide aplicar DDL. Compromiso de revisión contra specs/001-publicar-comentarios/requirements.md antes de ejecutar. |
| Ejecutar migraciones DDL (ALTER/CREATE) sobre la base de datos | No siempre | Aprobación explícita | Mecanismo que bloquea: el usuario MCP de solo lectura rechaza cualquier DDL/DML; la ejecución requiere respaldo previo (mysqldump) y corrida manual por consola con cuenta administrativa fuera del entorno del agente. |
| Ejecutar moderación / borrado lógico de comentarios (is_hidden = 1) | Parcial (borrado lógico) | Aprobación explícita | Mecanismo que bloquea: sin endpoint web público (D-03); console/moderate.php verifica php_sapi_name() === 'cli' y devuelve HTTP 403 si se invoca por web. Conserva el registro original (RN-005 / D-02). |
| Borrar registros físicamente (DELETE/DROP) o acceder a credenciales de producción | No | Prohibido para el agente | Mecanismo que bloquea: credenciales administrativas y .env excluidos del repositorio y del entorno del agente; permisos de escritura revocados en el motor MySQL (REVOKE ALL). |

## 5. Reflexión HITL

**1. Moción y regla del equipo:** Moción: Sin trazabilidad ni precedencia clara, la memoria del agente puede gobernar el proyecto por accidente y diluir la responsabilidad.
Regla concreta que adoptaría mi equipo: Toda decisión relevante en Engram debe citar su requisito de origen y archivo (qué, por qué, dónde); ante cualquier conflicto entre una memoria y specs/001-publicar-comentarios/requirements.md, prevalece siempre la spec y se corrige la memoria con mem_update.

**2. Automation bias:** Más de una vez me ha sucedido de aceptar una salida de la IA sin revisarla como es debido. Lo que la hace tentadora es pensar que, si uno ya le dio el contexto adecuado y le explicó cómo hacerlo, el resultado necesariamente va a ser correcto. Esa combinación de complacencia (asumir que está bien porque suele acertar) y el apuro por avanzar más rápido es exactamente el automation bias que describe el material: genera una sensación de velocidad que a veces oculta errores sutiles o desvíos respecto de la especificación.

 El punto de control concreto que me habría frenado no es “prometer revisar con más cuidado”, sino exigir una prueba técnica antes de aceptar cualquier cambio de la IA. Aplicando la metodología aprendida, un ejemplo concreto sería ejecutar el chequeo de sintaxis (`php -l`) y la suite de pruebas automatizadas (`php scratch/test_suite.php`) para comprobar que las reglas de negocio (RN-001 a RN-006) realmente pasan, consultar el esquema real de la base por MCP de solo lectura antes de aprobar cambios que toquen SQL, y comparar el diff contra `requirements.md`. Si cualquiera de esas verificaciones falla, el cambio no se acepta.

**3. Responsabilidad:** La persona responsable, en este caso yo, sería la responsable en caso de aprobar un cambio que luego cometió el error en producción, porque la responsabilidad profesional no se delega al modelo y aprobar implica asumir que probé y verifiqué el cambio. También responde el equipo u organización si no diseñó controles técnicos reales (permisos mínimos, entornos separados y tiempo de revisión) que impidan que un error llegue a producción.

---

Generado el 30/11/2026, 02:13:07  
> La actividad documenta el laboratorio y el diseño de supervisión; no reemplaza la revisión del docente.
