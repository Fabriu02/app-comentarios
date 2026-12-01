# Registro de configuración y despliegue — App de Comentarios
> Spec de referencia: `specs/001-publicar-comentarios/requirements.md` · Diseño: `specs/001-publicar-comentarios/design.md` · Herramienta: OpenCode

> **Alcance declarado:** App base (F-COM-001, F-COM-002, F-RES-001) + extensiones de la spec ancla (F-COM-003 spoilers, F-MOD-001 reportes/moderación). Las tablas `reports` e `is_hidden` son soporte técnico de D-01/D-02, no features nuevas. Fuera de alcance: login, edición, borrado físico, paginación y likes.
>
> **Decisión de autor:** RN-003 mantiene el literal «Anónimo» cuando el campo viene vacío. Se verificó la base del curso, que exige autor obligatorio; la diferencia se declara en §7 y en `specs/001-publicar-comentarios/requirements.md §7.1`.

>** Para simplificar la lectura y escritura se utiliza §, representando el simbolo de seccion

## 1. Herramienta y modo de trabajo

- Herramienta: OpenCode integrada en el entorno de desarrollo.
- Modo para planificar: Agente plan (Plan Mode), con permisos configurados en ask para edición de archivos y ejecución de terminal.
- Modo para ejecutar: Agente build, con permisos allow para aplicar cambios aprobados sobre el disco.
- En qué momento cambiaste de modo y por qué: Se inició la sesión en modo plan mediante la tecla Tab para impedir que el agente tocara archivos antes de tiempo. Se mantuvo en plan durante toda la fase de investigación, detección de ambigüedades y revisión crítica de los módulos. Una vez que el plan en Markdown estuvo 100% alineado con la spec y aprobado formalmente, se alternó al modo build con Tab para materializar el andamiaje sin desvíos.

## 2. AGENTS.md destilado (reglas + origen de cada una)

### Reglas
- Rechazá todo comentario o respuesta con contenido vacío o superior a 500 caracteres directamente en las validaciones de backend; nunca confíes únicamente en la interfaz visual. (origen: RN-001)
- Asociá las respuestas exclusivamente a un comentario principal mediante su identificador padre; no permitas respuestas anidadas a otra respuesta. (origen: RN-002)
- Si el campo de autor es omitido o enviado en blanco, asigná automáticamente el valor literal "Anónimo" antes de persistir el registro. (origen: RN-003)
- Escalá el comentario a revisión crítica al alcanzar el umbral de 3 reportes válidos, pero no lo ocultes de forma automática. (origen: RN-004)
- Implementá la moderación como un borrado lógico utilizando una marca de estado oculto que conserve el registro original para auditoría y reemplace el texto público por el aviso oficial de censura. (origen: D-02)
- Utilizá un token de sesión anónimo originado en el navegador para garantizar que cada usuario pueda emitir únicamente 1 reporte por comentario, descartando bloqueos por dirección IP o sistemas de registro. (origen: D-01)
- Mantené la ejecución de censura o moderación como operaciones internas del servidor o consola, sin exponer endpoints web públicos que simulen autenticación mediante claves fijas en el cliente. (origen: D-03)
- Ordená el listado de comentarios principales de forma cronológica inversa, desde el más reciente hacia el más antiguo. (origen: F-COM-002)
- Ocultá por defecto el 100% del contenido de cualquier comentario marcado como spoiler hasta que el lector decida interactuar con él. (origen: F-COM-003)

> **Nota de autor (RN-003):** la spec ancla de este proyecto define autor por defecto «Anónimo» y así se implementó. La base del curso exige autor obligatorio; la diferencia se declara como decisión de alcance en §7 y en la spec ancla §7.1. Si la cátedra exige autor obligatorio, el cambio queda acotado a la spec, `AGENTS.md`, el diseño, el esquema, los endpoints, la interfaz y las pruebas.

### Regla que acota alcance
- En los archivos dentro del directorio api/, utilizá sentencias preparadas con PDO para toda interacción con la base de datos relacional y retorná respuestas con código de estado HTTP y estructura JSON consistente. (origen: D-01)

### Lo que le pediste al agente que NO haga
- No agregues sistemas de autenticación de usuarios, login o contraseñas: el autor es texto libre o anónimo. (origen: RN-003)
- No implementes edición de comentarios, borrado físico destructivo, paginación infinita ni sistemas de reacciones, likes o dislikes en la versión 1. (origen: RN-005)
- No agregues funcionalidades, tablas o dependencias que no tengan un requisito de origen explícito en la spec. (origen: RN-001)

## 3. Prompt de Plan Mode (el encargo, con referencias explícitas)

Se formuló un encargo formal con referencias explícitas a los documentos de especificación (requirements.md y design.md) y a las reglas de AGENTS.md, fijando la restricción de generar solo la estructura del andamiaje sin implementar lógica de negocio todavía:

```
Entrá en Plan Mode. Leé obligatoriamente antes de proponer nada:
- specs/001-publicar-comentarios/requirements.md (qué debe hacer el sistema)
- specs/001-publicar-comentarios/design.md (cómo se construye y arquitectura)
- AGENTS.md (reglas innegociables del proyecto)

Objetivo: Proponer el andamiaje inicial (boilerplate de estructura de carpetas, archivos base y esquema DDL) respetando la división de 4 módulos definida en la sección 3 de design.md.

Restricciones estrictas:
- Solo estructura: carpetas, archivos base y esquema de base de datos.
- Por ahora no implementes la lógica de negocio ni el comportamiento todavía. Los endpoints deben declararse con su firma básica pero sin implementación (stubs con 501 Not Implemented).
- No agregues nada fuera de alcance (sin login, sin likes, sin edición, sin paginación).
- Si algo del diseño te parece ambiguo o detectás tensiones entre reglas, preguntame antes de decidir.

Entregame primero el plan detallado en Markdown para que lo revise antes de tocar archivos.
```

## 4. Revisión del plan (mis correcciones y por qué)

### Corrección 1
- Pedí cambiar: Autorizar explícitamente el campo técnico is_hidden en la tabla de comentarios y la creación de la tabla complementaria de reportes con token_sesion.
- Motivo: El agente detectó una aparente contradicción porque AGENTS.md prohíbe inventar tablas o campos ajenos al glosario conceptual, pero los ADR D-01 y D-02 exigen almacenar el estado del borrado lógico y registrar el token anónimo de navegador para unicidad de reportes (RN-006). Se aclaró que son requerimientos técnicos indispensables.
- Resultado: El plan incorporó la tabla reports y el campo booleano is_hidden en comments con clave foránea e índice único compuesto, garantizando las reglas sin violar el glosario.

### Corrección 2
- Pedí cambiar: Ubicar la moderación administrativa como script CLI interno dentro de console/moderate.php y no dentro de la carpeta pública de endpoints web.
- Motivo: La propuesta inicial dudaba sobre exponer un endpoint de moderación en la web. El diseño técnico D-03 prohíbe simular autenticación con claves estáticas en el cliente web y exige que la moderación sea una herramienta administrativa interna del servidor o terminal.
- Resultado: Se aisló console/moderate.php fuera de api/, dejando en la API pública únicamente los reportes ciudadanos (api/reports.php).

### Corrección 3
- Pedí cambiar: Mantener el código anterior de la Semana 1 en la carpeta src/ de forma aislada y generar el nuevo andamiaje limpio en la raíz del proyecto.
- Motivo: Existía duda sobre si sobreescribir o editar los archivos viejos de src/. Como el código de la Semana 1 era artesanal y contenía nombres en inglés mezclados y ausencia de validaciones de spec, reutilizarlo arrastraría deuda técnica.
- Resultado: El agente generó la estructura oficial en la raíz del repositorio respetando los 4 módulos limpios, preservando src/ como evidencia de contraste.

## 5. Ejecución del andamiaje (qué archivos/módulos quedaron, sin lógica)

La estructura generada en la raíz del repositorio es:

```text
app-comentarios/
├── AGENTS.md                 → reglas destiladas de la spec
├── api/
│   ├── comments.php      → Módulo 1: creación de comentarios principales (POST)
│   ├── replies.php       → Módulo 2: respuestas de un solo nivel (POST)
│   ├── query.php         → Módulo 3: consulta y orden cronológico inverso (GET)
│   ├── reports.php       → Módulo 4: reportes con token anónimo (POST)
│   └── db.php            → conexión PDO reutilizable
├── console/
│   └── moderate.php      → Módulo 4: borrado lógico interno (CLI, no endpoint)
├── css/
│   └── style.css
├── js/
│   └── app.js
├── sql/
│   └── schema.sql        → tablas comments, replies y reports
├── specs/
│   ├── README.md
│   ├── 001-publicar-comentarios/
│   │   ├── requirements.md   → spec ancla
│   │   └── design.md         → puntero al diseño técnico
│   ├── 002-listar-comentarios/
│   ├── 003-spoilers/
│   ├── 004-respuestas/
│   └── 005-moderacion/
├── docs/
│   ├── README-app-base.md
│   └── historico/000-modulo-base-completo/
├── index.html
├── config.php
├── design_Fabricio_Garcia_Carbone_20260929 (1).md  (design directamente desde la actividad del curso)
├── registro_semana5.md
├── registro_semana6.md
└── src/                  → legado Semana 1 (solo evidencia)
```

### Piezas generadas

- `api/comments.php` — Módulo 1: creación de comentarios principales (POST).
- `api/replies.php` — Módulo 2: respuestas de un solo nivel (POST).
- `api/query.php` — Módulo 3: consulta y orden cronológico inverso (GET).
- `api/reports.php` — Módulo 4: reportes con token anónimo (POST).
- `console/moderate.php` — Módulo 4: borrado lógico interno por CLI.
- `sql/schema.sql` — esquema DDL de `comments`, `replies` y `reports`.
- `api/db.php` y `config.php` — conexión PDO reutilizable.
- `index.html`, `css/style.css` y `js/app.js` — frontend base de la interfaz.

### Matriz de trazabilidad

| Módulo | Archivos | Features y reglas |
|---|---|---|
| Módulo 1 — Comentarios | `api/comments.php` | F-COM-001, F-COM-003, RN-001, RN-003 |
| Módulo 2 — Respuestas | `api/replies.php` | F-RES-001, RN-001, RN-002, RN-003 |
| Módulo 3 — Consulta y orden | `api/query.php` | F-COM-002, RN-005 / D-02 |
| Módulo 4 — Moderación y reportes | `api/reports.php`, `console/moderate.php` | F-MOD-001, RN-004, RN-005, RN-006, D-01, D-02, D-03 |
| Soporte técnico | `sql/schema.sql`, `api/db.php`, `config.php` | D-01, D-02 |

> **Estado del repositorio:** este registro documenta el andamiaje aprobado en Semana 5. La implementación de la lógica corresponde a la Semana 6 y se documenta en `registro_semana6.md`; el plan, la separación de 4 módulos y el esquema DDL no cambiaron.

### Desviaciones entre el plan revisado y lo que se generó

- Sin desviaciones respecto del plan de Semana 5: la estructura de carpetas, los 4 módulos y el esquema DDL coinciden con el plan final aprobado. La lógica de negocio se completó después, en Semana 6, y se documenta en `registro_semana6.md`.

## 6. Contraste con el sprint de la Semana 1

- Problema que pasó en la Semana 1: En el sprint libre de vibe coding, el agente inventó nombres arbitrarios en inglés, omitió por completo la validación de 500 caracteres en backend y asumió que las respuestas podían anidarse indefinidamente entre sí.
- Regla que lo habría evitado: Las reglas RN-001 (límite y contenido no vacío validado en servidor) y RN-002 (un único nivel de respuestas subordinadas a un comentario padre) habrían blindado el alcance y la integridad estructural.
- Evidencia de que hoy funciona: El agente se frenó antes de escribir código al detectar ambigüedades, consultó la relación de las respuestas, implementó una clave foránea rígida a comments en la tabla replies para impedir la anidación multinivel, y tipó estrictamente VARCHAR(500) en el esquema SQL.

- Problema que pasó en la Semana 1: El agente propuso endpoints de borrado y moderación expuestos públicamente sin control de acceso real, simulando seguridad.
- Regla que lo habría evitado: La regla D-03 de AGENTS.md, que prohíbe exponer endpoints web públicos de moderación que simulen claves API estáticas.
- Evidencia de que hoy funciona: El agente colocó la acción sancionatoria en console/moderate.php como una herramienta de consola interna del servidor, manteniendo la API web libre de endpoints inseguros.

## 7. Conclusión: qué cambia en mi próxima tarea

- La gran diferencia no radica en la capacidad del modelo de lenguaje, sino en el andamiaje de orquestación que se le provee antes de permitirle escribir una sola línea de código.
- En mi próxima tarea no empezaré pidiendo código de forma artesanal: primero formularé las reglas persistentes del proyecto en AGENTS.md, luego exigiré un plan detallado en Plan Mode para revisar y podar alcances, y recién cuando el diseño esté validado habilitaré la ejecución.

### Correcciones de la devolución dada

| # | Corrección | Acción aplicada | Evidencia |
|---|---|---|---|
| **Crítico** | La spec de referencia era de otro proyecto: se citaba `specs/000-modulo-base-completo/` y no `specs/001-publicar-comentarios/`. | Se creó `specs/001-publicar-comentarios/` como spec ancla, se movió allí el `requirements.md` consolidado y se archivó la spec 000 en `docs/historico/` como documento no normativo. Se actualizaron todas las referencias. | Encabezado de este registro; `AGENTS.md`; `specs/README.md`; `sql/schema.sql` |
| **Alta** | Alcance muy superior al de la App base: reportes, spoilers y moderación con `reports` e `is_hidden`. | Se mantienen porque están en la spec ancla (F-COM-003 y F-MOD-001), pero se declaran en la portada y en la spec §6.2 como extensiones autorizadas. `reports` e `is_hidden` se documentan como soporte técnico de D-01/D-02. | Portada; `specs/001-publicar-comentarios/requirements.md §6.2` |
| **Media** | Autor anónimo automático frente a la regla de autor obligatorio del resto del curso. | Se verificó la base del curso y se mantiene la decisión de la spec ancla: RN-003 asigna «Anónimo» si el autor viene vacío. La diferencia se declara como desviación justificada. | Portada; `specs/001-publicar-comentarios/requirements.md §7.1` |
| **Baja** | Rutas de API y esquema nombradas sin árbol. | Se reemplazó la lista por un árbol de directorios, se marcó `console/` como herramienta interna y `src/` como legado de Semana 1. | §5 de este registro |

### Cierre de la revisión

La estructura de 4 módulos se mantiene: comentarios (`api/comments.php`), respuestas (`api/replies.php`), consulta y orden (`api/query.php`) y moderación/reportes (`api/reports.php` + `console/moderate.php`). La moderación sigue fuera de la API pública y el código de Semana 1 permanece aislado en `src/`.