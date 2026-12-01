# design.md — App de Comentarios (documento histórico)
Fabricio García Carbone
Referencia histórica: specs/000-modulo-base-completo/requirements.md

> **Documento no normativo.** Se conserva como evidencia de la evolución documental. La fuente vigente es `specs/001-publicar-comentarios/requirements.md` y el diseño canónico es `design_Fabricio_Garcia_Carbone_20260929 (1).md`.

> **Nota histórica:** esta versión citaba la spec 000, hoy archivada. La fuente vigente es `specs/001-publicar-comentarios/requirements.md`.

> **Nota de implementación:** los nombres exactos de archivos, funciones y el esquema de datos se definen en la Semana 5. Este documento se mantiene en el nivel de decisiones para no acoplarse a la implementación.

## 1. Arquitectura general

El sistema será una aplicación web sencilla, orientada a mantener la fricción de participación al mínimo. Utilizará una arquitectura cliente-servidor clásica. La interfaz visual (frontend) será web ligera para el renderizado de los formularios e hilos de lectura, mientras que el servidor (backend) expondrá una interfaz de comunicación (API) para procesar las peticiones. Finalmente, un motor de base de datos relacional mantendrá la integridad estructural para vincular cada comentario con sus respuestas y contabilizar los reportes.

## 2. Decisiones técnicas (ADR)

### D-01 — Identificacion de usuarios para reportes sin sistema de login
- Contexto: La regla de negocio exige que un mismo usuario lector solo pueda emitir 1 reporte por comentario, pero crear un sistema de cuentas (login) está explícitamente fuera del alcance de la versión 1.
- Decisión: Se generará un "Token de Sesión Anónimo" en el navegador del usuario que se enviará en cada petición de reporte para validarlo de forma unívoca en la base de datos.
- Alternativas consideradas: Usar la dirección IP publica del usuario.
- Justificación: Se descartó el uso de IP porque los usuarios en redes compartidas (universidades por ej) compartirían la misma IP y el sistema los bloquearía injustamente. El Token de Sesión balancea la regla de unicidad sin obligar al usuario a registrarse.
- Requisito relacionado: RN-006, F-MOD-001 · CA-3

### D-02 — Implementación de Borrado Lógico en Moderacion
- Contexto: Cuando un moderador sanciona un comentario, este debe ocultarse al público, pero los datos originales deben conservarse por motivos de auditoría.
- Decisión: Se implementará una marca de estado oculto directamente en el registro del comentario. Cuando el sistema detecte que esta marca está activa, conservará el contenido original para auditoría y mostrará únicamente el aviso oficial: «Este comentario ha sido ocultado por la comunidad» (F-MOD-001 · CA-2).
- Alternativas consideradas: Hacer un borrado físico y definitivo de los datos o mover el registro a un listado separado de "comentarios eliminados".
- Justificación: Usar un indicador de estado es la solución menos invasiva. Mantiene intacta la jerarquía visual de las respuestas anidadas a ese comentario y garantiza una retención segura de la evidencia para los moderadores.
- Requisito relacionado: RN-005, F-MOD-001 · CA-2

### D-03 — Autorización del Moderador diferida (Sin simular seguridad)
- Contexto: La spec asigna al moderador humano la revisión y la sanción de un comentario ofensivo (RN-004 / F-MOD-001 · CA-2), pero el desarrollo de un sistema de registro/login de usuarios está fuera del alcance de la versión 1.
- Decisión: Se decide diferir la validación de identidad web para una versión futura. En la v1, la operación de borrado de moderación se ejecuta desde una herramienta interna de consola, en el entorno del servidor, sin exponerse como endpoint público del cliente web. El nombre exacto de esa herramienta se define en la implementación de la Semana 5.
- Alternativas consideradas: Crear un login completo (fuera de alcance) o usar una Clave API estática enviada desde el cliente web.
- Justificación: Se descartó mandar una Clave API desde el cliente web por considerarse una vulnerabilidad de seguridad crítica (cualquiera que inspeccione el tráfico de red robaría la clave). Declarar el rol como diferido e interno es honesto con el alcance de la V1 y previene incidentes graves. El control de acceso queda delegado al acceso al servidor, no a una credencial embebida en el navegador.
- Requisito relacionado: RN-004 (moderador humano), RN-005 (borrado lógico), F-MOD-001 · CA-2


## 3. Estructura de módulos

- Módulo de comentarios — recibe, valida y persiste: Procesa la creación de comentarios principales. Verifica la longitud máxima permitida, rechaza envíos vacíos, inyecta el autor «Anónimo» si el campo viene en blanco, conforme a RN-003 y F-COM-001 · CA-3 de esta spec, que definen el autor por defecto y no exigen un autor obligatorio, y guarda la elección de spoiler.
- Módulo de respuestas — gestiona la anidación lógica de las réplicas. Reutiliza las validaciones de longitud del módulo principal, aplica la misma regla de autor por defecto «Anónimo» (RN-003) y asegura estructuralmente que la respuesta se vincule únicamente a un comentario original.
- Módulo de consulta y orden — extrae la información guardada, agrupa cada comentario principal con sus respectivas respuestas, verifica la marca de moderación y reemplaza el texto público de los censurados por el aviso oficial (D-02 / F-MOD-001 · CA-2), y organiza la lista desde el más reciente al más antiguo.
- Módulo de moderación y reportes — controla los intentos de reporte validando la unicidad del usuario visitante, acumula el conteo, señala el estado crítico al alcanzar el umbral (RN-004) y, cuando el moderador interviene, aplica el borrado lógico desde una herramienta interna de consola (D-02 / D-03).

### 3.1 Soporte de datos de las decisiones

El diseño conserva las entidades del glosario y prevé un soporte mínimo para D-01 y D-02: una marca de estado oculto en el comentario y un registro de reportes por comentario y token anónimo, con unicidad por par comentario-token. No se define aquí el esquema concreto ni los tipos de datos: esa definición aterriza en la implementación de la Semana 5, junto con el resto del andamiaje.

Este soporte no habilita funcionalidades nuevas: solo permite aplicar la retención de datos de D-02 y la unicidad de reportes de D-01. El contenido original de un comentario oculto se conserva para auditoría y la API pública lo reemplaza por el aviso oficial.


## 4. Fuera de alcance técnico

- Borrado destructivo definitivo de la base de datos — se descartó porque viola explícitamente el requerimiento de retención de datos para auditoría y rompería los vínculos con las respuestas anidadas.
- Identificación basada en IP para el control de reportes — se descartó porque en entornos de redes compartidas bloquearía a usuarios legítimos que usan la misma conexión a internet.
- Interfaz web de moderación con autenticación de moderador — se descartó para la v1 porque exigiría construir un login, que está fuera de alcance; la sanción se ejecuta desde una herramienta interna de consola y la cola de revisión se representa con el contador y el estado crítico de los reportes.


## 5. Dudas técnicas pendientes

- ¿Cómo evitamos que un usuario malicioso elimine los datos temporales de su navegador para regenerar su identificador y saltarse la validación de emitir múltiples reportes?
- Queda definir si la caja del spoiler debe ser una simple capa borrosa (donde el texto sigue existiendo oculto en la página web) o si directamente no debería enviarse el texto al usuario hasta que este solicite destaparlo.
- ¿Qué mecanismo de identidad reemplazará el acceso por consola cuando la moderación se exponga en una interfaz web en una versión futura?


## 6. Notas de correctivo tras la revisión

| # | Observación de la revisión | Corrección aplicada | Ubicación |
|---|---|---|---|
| 1 | La referencia citaba una spec de otro proyecto (`specs/003-spoilers`) y usaba barras invertidas de Windows. | Se apuntaba a la spec base consolidada 000 (hoy archivada) y se agregaba una nota de trazabilidad. | Encabezado |
| 2 | D-03 estaba en `h2` y rompía la sección 2. | Se cambió a `### D-03` para que quede dentro de la sección 2. | §2 |
| 3 | La autorización por Clave API enviada desde el cliente permitía moderar a cualquiera que la conociera. | Se retiró la simulación de seguridad: el rol moderador queda diferido y la sanción se ejecuta desde una herramienta interna de consola, sin endpoint público. | §2 D-03 / §4 |
| 4 | La inyección de "Anónimo" chocaba con la regla de autor obligatorio. | Se aclaró que la spec propia define autor por defecto (RN-003 / F-COM-001 · CA-3) y se extendió la regla a las respuestas. | §3 Módulos 1 y 2 |
| 5 | No había nota de correctivo. | Se agrega esta tabla con el detalle de los ajustes. | §6 |

### Ajustes adicionales de consistencia

- D-03 ahora traza contra `RN-004` (moderador humano), `RN-005` (borrado lógico) y `F-MOD-001 · CA-2`.
- Se declaró que la interfaz web de moderación y la autenticación de moderador quedan fuera de la v1; el "panel básico" se materializa como cola de reportes críticos y herramienta de consola.
- D-02 cita el texto oficial de censura exigido por `F-MOD-001 · CA-2`.
- Se agregó una nota conceptual de soporte de datos (marca de estado oculto, registro de reportes por token anónimo y unicidad por par) para justificar D-01 y D-02 sin definir el esquema.
