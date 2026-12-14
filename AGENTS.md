# AGENTS.md — App de Comentarios

## PROPÓSITO DEL PROYECTO
Sistema web cliente-servidor para publicar, visualizar y responder comentarios en artículos o blogs, manteniendo al mínimo la fricción de participación de los lectores según la especificación de `specs/001-publicar-comentarios/requirements.md` y `design_Fabricio_Garcia_Carbone_20260929 (1).md`.

## REGLAS DE VALIDACIÓN Y NEGOCIO
- Rechazá todo comentario o respuesta con contenido vacío o superior a 500 caracteres directamente en las validaciones de backend; nunca confíes únicamente en la interfaz visual. (origen: RN-001)
- Asociá las respuestas exclusivamente a un comentario principal mediante su identificador padre; no permitas respuestas anidadas a otra respuesta. (origen: RN-002)
- Si el campo de autor es omitido o enviado en blanco, asigná automáticamente el valor literal "Anónimo" antes de persistir el registro. (origen: RN-003)
- Escalá el comentario a revisión crítica al alcanzar el umbral de 3 reportes válidos, pero no lo ocultes de forma automática. (origen: RN-004)
- Implementá la moderación como un borrado lógico utilizando una marca de estado oculto que conserve el registro original para auditoría y reemplace el texto público por el aviso oficial de censura. (origen: D-02)
- Utilizá un token de sesión anónimo originado en el navegador para garantizar que cada usuario pueda emitir únicamente 1 reporte por comentario, descartando bloqueos por dirección IP o sistemas de registro. (origen: D-01)
- Mantené la ejecución de censura o moderación como operaciones internas del servidor o consola, sin exponer endpoints web públicos que simulen autenticación mediante claves fijas en el cliente. (origen: D-03)

## ARQUITECTURA Y ESTRUCTURA DE MÓDULOS
- Respetá estrictamente la división de responsabilidades en 4 módulos según el diseño técnico: módulo de comentarios, módulo de respuestas, módulo de consulta y orden, y módulo de moderación y reportes. (origen: D-02)
- Ordená el listado de comentarios principales de forma cronológica inversa (desde el más reciente hacia el más antiguo). (origen: F-COM-002)
- Ocultá por defecto el 100% del contenido de cualquier comentario marcado como spoiler hasta que el lector decida interactuar con él. (origen: F-COM-003)

## REGLAS ACOTADAS POR ALCANCE (DIRECTORIO api/)
- En los archivos dentro del directorio `api/`, utilizá sentencias preparadas con PDO para toda interacción con la base de datos relacional y retorná respuestas con código de estado HTTP y estructura JSON consistente. (origen: D-01)

## REGLAS DE SEGURIDAD MCP Y ACCESO A DATOS (SEMANA 7)
- Conectá el servidor MCP exclusivamente con un usuario de permiso mínimo (`comentarios_lectura` con privilegio `SELECT` sobre entorno local de desarrollo `app_comentarios`); nunca utilices cuentas de superusuario (`root`) ni bases de producción con datos reales de personas. (origen: Semana 7 · Seguridad MCP)
- Mantené las credenciales, contraseñas y tokens fuera del repositorio versionado (en variables de entorno `.env` o en la configuración local del Host no versionada). (origen: D-03 / Semana 7 · Seguridad MCP)
- Exigí aprobación humana explícita antes de ejecutar cualquier operación de escritura (`INSERT`, `UPDATE`, `DELETE`, `ALTER`, `DROP`) sobre la base de datos cuando no se opere en modo estricto de solo lectura. (origen: Semana 7 · Seguridad MCP)
- Acotá el alcance del servidor MCP únicamente a las tablas del dominio de la aplicación (`comments`, `replies`, `reports` en `app_comentarios`), impidiendo el acceso a otras bases del motor. (origen: Semana 7 · Seguridad MCP)
- Antes de planificar cambios que involucren persistencia, consultá el esquema real vía MCP (primitiva *Resource* / *Tool* de lectura) y mapeá las brechas contra `specs/001-publicar-comentarios/requirements.md`. (origen: Semana 7 · Bucle del Agente con MCP)

## QUÉ NO HACER (LÍMITES DE ALCANCE)
- No agregues sistemas de autenticación de usuarios, login o contraseñas: el autor es texto libre o anónimo. (origen: RN-003)
- No implementes edición de comentarios, borrado físico destructivo, paginación infinita ni sistemas de reacciones/likes/dislikes en la versión 1. (origen: RN-005 / §6.2 Fuera de alcance v1)
- No agregues funcionalidades, tablas o dependencias que no tengan un requisito de origen explícito en la spec. (origen: RN-001)

## CÓMO VERIFICAR
- Comprobá que las estructuras de carpetas y archivos reflejen exactamente los módulos del diseño antes de generar cualquier lógica.
- Verificá que los esquemas de base de datos definan campos consistentes con las entidades del glosario sin añadir campos no especificados.

## SKILLS REGISTRY Y CONOCIMIENTO MODULAR (SEMANA 8)
- Reservá este `AGENTS.md` para el contexto universal del proyecto (arquitectura de 4 módulos, límites de alcance, seguridad MCP y prohibición de exponer endpoints públicos de moderación). Delegá los procedimientos situados paso a paso al catálogo modular en `.opencode/skills/<nombre>/SKILL.md` bajo el principio de *progressive disclosure*.
- **`gestion-spoilers`** (`.opencode/skills/gestion-spoilers/SKILL.md`): activalo al implementar, modificar o verificar el flujo de etiquetado y ocultamiento del 100% del contenido de spoilers (`F-COM-003`) en `api/comments.php`, `api/query.php`, `js/app.js` o `css/style.css`.
- **`moderacion-comentarios`** (`.opencode/skills/moderacion-comentarios/SKILL.md`): activalo al recibir o evaluar un comentario nuevo o cuando un comentario alcance el umbral de 3 reportes válidos (`RN-004`), para ejecutar el protocolo de revisión crítica humana y borrado lógico por consola (`D-02` / `D-03`).
- **`validacion-datos`** (`.opencode/skills/validacion-datos/SKILL.md`): activalo al escribir o modificar endpoints en `api/` o consultas PDO/SQL que toquen el modelo de datos de `specs/001-publicar-comentarios/requirements.md`.
- **`resumen-discusion`** (`.opencode/skills/resumen-discusion/SKILL.md`): activalo únicamente cuando se solicite sintetizar un hilo largo de comentarios (más de 20 intervenciones).

## PROTOCOLO DE MEMORIA (ENGRAM · SEMANA 10)
- Proyecto: `app-comentarios`
- AL INICIAR una sesión: buscar memorias del proyecto relacionadas con la tarea antes de proponer nada.
- AL DECIDIR algo de diseño: guardar tipo `"decision"` con qué, por qué y dónde (citando IDs de `specs/001-publicar-comentarios/requirements.md` y rutas relativas).
- AL RESOLVER un bug: guardar tipo `"bugfix"` con causa raíz comprobada y cómo se detectó.
- AL TERMINAR una sesión: guardar un resumen (hecho, pendiente, próximos pasos).
- NUNCA guardar secretos, credenciales, rutas absolutas personales ni datos personales.
- Si una memoria contradice la spec, gana la spec (`specs/001-publicar-comentarios/requirements.md`): avisar y proponer corregir la memoria con `mem_update`.
- En este repositorio, pasar siempre `project: "app-comentarios"` de forma explícita al consultar o guardar en Engram (porque la carpeta local tiene otro nombre) y usar `mem_update` sobre el `topic_key` existente en lugar de crear memorias duplicadas.

## REGLAS DE SEGURIDAD Y PIPELINE (SEMANA 11)
- Todas las consultas a la base de datos deben ser parametrizadas con PDO; nunca concatenes texto del usuario en una consulta SQL. (origen: D-01 / CWE-89)
- Todo texto provisto por usuarios debe devolverse como JSON y renderizarse como texto plano (`textContent`) o escaparse antes de insertarse en HTML. (origen: CWE-79)
- Nunca escribas claves, tokens ni contraseñas en el código fuente; leelos desde variables de entorno (`getenv()`) o GitHub Secrets.
- No agregues ninguna dependencia externa nueva sin avisar antes, indicando nombre exacto, justificación y verificación del paquete/lockfile para prevenir *slopsquatting*. (origen: §6.2 / OWASP LLM03)
- No registres en logs el texto completo escrito por los usuarios para evitar inyección en logs; logueá únicamente identificadores y códigos de estado.
- No ejecutes comandos destructivos (`DROP`, `DELETE` sin `WHERE`, borrado masivo de archivos) sin confirmación humana explícita. (origen: OWASP LLM06)
- No modifiques archivos de `.github/workflows/` ni `.github/CODEOWNERS` sin pedido explícito: los controles de verificación viven fuera del alcance autónomo del agente.
- Cada requisito de negocio o seguridad (`RN-xx`, `F-COM-xx`, `F-RES-xx`) debe estar cubierto por al menos un test en `tests/` verificado automáticamente por el pipeline de CI.
