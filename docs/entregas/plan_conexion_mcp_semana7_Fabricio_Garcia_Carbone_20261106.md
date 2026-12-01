========================================================================
TRAYECTO ARQUITECTOS DE ORQUESTACIÓN E INGENIERÍA IA
ACTIVIDAD · SEMANA 7 — Plan de conexión MCP
========================================================================

> Alumno: Fabricio García Carbone
> Fecha: 2026-11-06 · Host: OpenCode
> Spec de referencia: specs/001-publicar-comentarios/requirements.md

------------------------------------------------------------------------
1. CONEXIÓN
------------------------------------------------------------------------

Base de datos: MySQL local (XAMPP)
Nombre de la base / proyecto: app_comentarios
Transporte: stdio (proceso local)
Comando / URL del servidor MCP: npx -y @modelcontextprotocol/server-mysql --host 127.0.0.1 --port 3307 --database app_comentarios (verificado también con servidor stdio local: C:\xampp\php\php.exe scratch/mcp_mysql_readonly.php)
Archivo de configuración del Host: ~/.config/opencode/opencode.json (bloque mcp.mysql_comentarios, archivo local no versionado fuera del repositorio)

------------------------------------------------------------------------
2. SEGURIDAD
------------------------------------------------------------------------

Usuario (rol) de base de datos: comentarios_lectura@localhost (GRANT SELECT, SHOW VIEW ON app_comentarios.*)
Permisos otorgados: Solo lectura (SELECT)
Ubicación de las credenciales: Variables de entorno (.env fuera del repositorio)
Escrituras con aprobación humana: Sí: el agente propone y una persona confirma antes de escribir
Alcance (tablas expuestas): Exclusivamente la base de desarrollo app_comentarios (tablas expuestas: comments y comentarios hoy existentes, más replies y reports según spec; sin acceso a mysql, phpmyadmin ni otras bases locales)

------------------------------------------------------------------------
3. MAPEO SPEC ↔ ESQUEMA
------------------------------------------------------------------------

BRECHA 1
  01. Requisito de la spec: F-RES-001 / CA-1 y RN-002 (Estructura de un solo nivel): CUANDO el usuario responde a un comentario existente con contenido válido, EL SISTEMA DEBERÁ guardar la respuesta asociada únicamente al comentario principal mediante comment_id y mostrarla anidada debajo en la interfaz.
  02. Estado en el esquema real: Al inspeccionar app_comentarios por MCP (localhost:3307), solo existen las tablas comments (id, author, content, created_at) y comentarios (id, autor, texto, fecha_creacion). No existe la tabla replies ni una columna de clave foránea hacia comments(id).
  03. Tipo de brecha: Tabla/relación faltante · Estado: Bloquea la funcionalidad
  04. Acción propuesta: Ejecutar la migración DDL definida en sql/schema.sql para crear la tabla replies (id INT AUTO_INCREMENT PK, comment_id INT NOT NULL, author VARCHAR(100) NOT NULL DEFAULT 'Anónimo', content VARCHAR(500) NOT NULL, created_at TIMESTAMP) con CONSTRAINT fk_replies_comment FOREIGN KEY (comment_id) REFERENCES comments(id), garantizando estructuralmente un único nivel de anidamiento (RN-002).

BRECHA 2
  01. Requisito de la spec: F-COM-003 / CA-1 y CA-3 (Etiquetado de Spoiler): CUANDO el autor marca la casilla de spoiler y publica un comentario válido, EL SISTEMA DEBERÁ persistir la marca booleana de spoiler y ocultar el 100% del contenido por defecto hasta que el lector interactúe.
  02. Estado en el esquema real: La tabla real comments en app_comentarios posee únicamente las columnas id, author, content y created_at. Carece de la columna booleana is_spoiler para almacenar si el comentario fue marcado como spoiler.
  03. Tipo de brecha: Columna faltante · Estado: Bloquea la funcionalidad
  04. Acción propuesta: Aplicar sentencia ALTER TABLE comments ADD COLUMN is_spoiler TINYINT(1) NOT NULL DEFAULT 0 (conforme a sql/schema.sql) previa aprobación humana, para persistir el estado de spoiler en cada comentario principal.

BRECHA 3
  01. Requisito de la spec: F-MOD-001 / CA-1, CA-2 y RN-004, RN-005 (D-02 Borrado lógico y umbral de 3 reportes): CUANDO un comentario alcanza 3 reportes válidos o es sancionado por el moderador, EL SISTEMA DEBERÁ escalarlo a revisión crítica sin ocultarlo automáticamente y aplicar borrado lógico conservando el registro original para auditoría.
  02. Estado en el esquema real: La tabla real comments en la base activa no cuenta con la columna is_hidden (marca de estado oculto para borrado lógico D-02) ni con report_count (contador entero de denuncias acumuladas de la entidad Comentario).
  03. Tipo de brecha: Columna faltante · Estado: Bloquea la funcionalidad
  04. Acción propuesta: Ejecutar migración controlada ALTER TABLE comments ADD COLUMN is_hidden TINYINT(1) NOT NULL DEFAULT 0, ADD COLUMN report_count INT NOT NULL DEFAULT 0 para soportar el conteo crítico (RN-004) y la retención por borrado lógico (RN-005 / D-02).

BRECHA 4
  01. Requisito de la spec: F-MOD-001 / CA-3 y RN-006 (D-01 Unicidad de reportes por token anónimo): CUANDO un mismo usuario lector intenta reportar nuevamente un comentario que ya denunció, EL SISTEMA DEBERÁ detectar el reporte previo mediante su token de sesión anónimo y bloquear la acción manteniendo el contador inalterado.
  02. Estado en el esquema real: En el esquema leído vía MCP sobre app_comentarios no existe la tabla reports para registrar los pares (comment_id, session_token) ni la restricción de unicidad compuesta.
  03. Tipo de brecha: Tabla/relación faltante · Estado: Bloquea la funcionalidad
  04. Acción propuesta: Crear la tabla reports (id, comment_id, session_token VARCHAR(64), created_at) con clave foránea a comments(id) y restricción UNIQUE uq_report (comment_id, session_token) tal como especifica sql/schema.sql.

BRECHA 5
  01. Requisito de la spec: RN-001 (Límite de 500 caracteres), RN-003 y F-COM-001 / CA-3 (Autor por defecto): CUANDO se publica un comentario sin autor o con texto de hasta 500 caracteres, EL SISTEMA DEBERÁ asignar por defecto el literal 'Anónimo' y restringir la longitud máxima a 500 caracteres; además, debe evitar tablas duplicadas de sprints previos.
  02. Estado en el esquema real: En la tabla real comments, la columna content es de tipo TEXT (sin límite estructural de 500 caracteres) y author es VARCHAR(100) NOT NULL sin DEFAULT 'Anónimo'. Adicionalmente, coexiste una tabla huérfana comentarios (id, autor, texto, fecha_creacion) remanente de pruebas iniciales en español.
  03. Tipo de brecha: Tipo de dato distinto · Estado: Requiere ajuste
  04. Acción propuesta: Ajustar la definición de comments mediante ALTER TABLE comments MODIFY author VARCHAR(100) NOT NULL DEFAULT 'Anónimo', MODIFY content VARCHAR(500) NOT NULL para alinear las restricciones del motor con RN-001 y RN-003, y deprecar la tabla residual comentarios para evitar ambigüedad en las consultas del agente.

------------------------------------------------------------------------
4. CIERRE
------------------------------------------------------------------------

Total de brechas: 5
Cómo cerró la conexión: Conexión activa y esquema leído por el agente

Síntesis final:
> Conectar la base de datos real mediante MCP antes de iniciar la fase de Planificación transformó suposiciones teóricas en evidencia verificable. Aunque el archivo sql/schema.sql del repositorio ya definía las tablas comments, replies y reports con todas sus columnas, al inspeccionar el esquema vivo de app_comentarios en MySQL local (puerto 3307) a través del servidor MCP por stdio descubrimos que la base en ejecución conservaba una versión anterior e incompleta: la tabla comments solo tenía 4 columnas básicas (sin is_spoiler, is_hidden ni report_count), no existían las tablas replies ni reports, y coexistía una tabla residual llamada comentarios en español. Si hubiéramos planificado a ciegas sin conectar ni leer el esquema real, estas 5 brechas nos habrían sorprendido en producción o en tiempo de ejecución con fallos fatales SQLSTATE[42S02] (tabla inexistente) y SQLSTATE[42S22] (columna desconocida) al invocar api/query.php, api/replies.php o api/reports.php. Además, comprobamos empíricamente el principio de permiso mínimo (Desafío Extra): al intentar ejecutar un INSERT con el usuario comentarios_lectura a través de la tool MCP, el motor MySQL rechazó la operación con el error exacto SQLSTATE[42000]: 1142 INSERT command denied to user 'comentarios_lectura'@'localhost' for table 'app_comentarios'.'comments', garantizando que el agente pueda observar y auditar el esquema sin riesgo de alterar ni destruir datos sin aprobación humana.

========================================================================
Generado el 6/11/2026, 12:45:00
