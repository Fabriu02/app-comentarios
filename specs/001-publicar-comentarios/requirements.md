# requirements

**App de Comentarios** · Última actualización: 2026-10-23

> **Spec ancla del proyecto.** Este documento consolida las features F-COM-001, F-COM-002, F-COM-003, F-RES-001 y F-MOD-001. Los directorios `specs/002-listar-comentarios/` a `specs/005-moderacion/` son desgloses por feature y no introducen requisitos de otro proyecto.
>
> **Decisión de autor (RN-003):** se mantiene el autor por defecto «Anónimo» cuando el campo viene vacío o en blanco. Se verificó la base del curso, que exige autor obligatorio; la diferencia se declara como decisión de alcance en §7.
>
> **Alcance:** App base (F-COM-001, F-COM-002, F-RES-001) + extensiones declaradas (F-COM-003 spoilers, F-MOD-001 reportes/moderación). El detalle está en §6.

## 1. Contexto y objetivos
La aplicación de comentarios es un módulo web que permite a los lectores de un artículo o blog dejar sus opiniones y responder a las opiniones de otros. El objetivo es fomentar la participación y el debate de manera rápida, sin requerir que el usuario pase por sistemas complejos de registro.

## 2. Glosario
- **Comentario:** Un mensaje principal dejado por un lector directamente en el artículo.
- **Respuesta:** Un mensaje subordinado a un comentario existente.
- **Autor:** El nombre que provee el lector al momento de publicar un comentario o respuesta.
- **Moderador:** Una figura administrativa que se encarga de revisar los comentarios reportados por la comunidad.

## 3. Entidades del dominio
- **Comentario**
  - ID (identificador único)
  - Autor (texto)
  - Contenido (texto)
  - Fecha y hora de creación
  - Es Spoiler (booleano)
  - Cantidad de reportes (entero)
- **Respuesta**
  - ID (identificador único)
  - ID del Comentario Padre (referencia al comentario original al que pertenece)
  - Autor (texto)
  - Contenido (texto)
  - Fecha y hora de creación

*Relación:* Un Comentario puede tener cero o múltiples Respuestas. Una Respuesta pertenece únicamente a un solo Comentario Padre.

## 4. Reglas de negocio (RN-xxx)
- **RN-001 (Límite y Validez):** Ningún comentario o respuesta puede guardarse con el contenido vacío, ni puede superar los 500 caracteres de longitud.
- **RN-002 (Estructura):** Las respuestas son de un solo nivel. No se permite responder a una respuesta, siempre se asocian al comentario principal. 
- **RN-003 (Autor por defecto):** Si el usuario no ingresa un "Autor", el sistema debe asignar automáticamente el nombre "Anónimo".
- **RN-004 (Moderación Manual):** La acumulación de reportes no oculta automáticamente el contenido. Cuando un comentario alcanza el límite exacto de 3 reportes válidos, el sistema lo escala como "crítico" en la cola del moderador humano para su revisión.
- **RN-005 (Retención de Datos):** La sanción de un comentario por parte del moderador será un borrado lógico. El comentario dejará de ser visible públicamente, pero el sistema conservará su información original por motivos de auditoría.
- **RN-006 (Unicidad de Reportes):** Un mismo usuario lector solo puede emitir 1 reporte por comentario, previniendo que manipule artificialmente el umbral de 3 reportes.

## 5. Features (F-xxx-000)

### F-COM-001: Crear un comentario
**Historia de Usuario:** Como lector, quiero escribir un comentario para compartir mi opinión sobre el artículo.

**Criterios de Aceptación:**
- **CA-1 :** Dado que he completado los campos de autor y contenido con texto válido, cuando presiono el botón de "Publicar", entonces el comentario se guarda y se muestra inmediatamente en la lista de comentarios.
- **CA-2 :** Dado que dejé el campo de contenido vacío, cuando presiono el botón de "Publicar", entonces el sistema muestra un mensaje de error y no guarda el comentario.
- **CA-3 :** Dado que escribí contenido válido pero dejé el campo de autor vacío, cuando presiono "Publicar", entonces el comentario se guarda y se muestra publicado con el autor "Anónimo".

**Fuera de alcance:** Notificaciones por correo electrónico al publicarse el comentario.

### F-COM-002: Listar comentarios
**Historia de Usuario:** Como lector, quiero ver la lista de comentarios para leer lo que otros han opinado.

**Criterios de Aceptación:**
- **CA-1 :** Dado que existen comentarios guardados en el sistema, cuando accedo a la sección de comentarios, entonces veo la lista completa ordenada del más reciente al más antiguo.
- **CA-2 :** Dado que no hay ningún comentario guardado en el sistema, cuando accedo a la sección de comentarios, entonces veo un mensaje indicativo que dice "Sé el primero en comentar".
- **CA-3 :** Dado que veo un comentario en la lista, cuando leo su información, entonces puedo ver la fecha y hora exacta en la que fue publicado. 

**Fuera de alcance:** Paginación, filtros o carga infinita de comentarios (se renderizan todos de una vez).

### F-COM-003: Etiquetado de Spoiler (Ocultar texto)
**Historia de Usuario:** Como autor de un comentario, quiero marcar mi mensaje como "Spoiler" antes de enviarlo, para hablar libremente sin arruinarle la experiencia visual a los demás lectores.

**Criterios de Aceptación:**
- **CA-1 :** Dado que el usuario redacta un texto válido, cuando marca la casilla de spoiler y envía el formulario, entonces el comentario se publica y se muestra inicialmente oculto para los demás lectores.
- **CA-2 :** Dado que el usuario marca la casilla de spoiler, cuando intenta publicar sin escribir ningún contenido, entonces el sistema arroja un error impidiendo crear un spoiler vacío.
- **CA-3 :** Dado que existe un comentario marcado como spoiler, cuando un lector lo visualiza en el listado, entonces ve una advertencia y un bloque ciego que oculta completamente el contenido hasta que decida hacer clic.

**Fuera de alcance:** 
- Detección algorítmica de spoilers leyendo palabras clave del texto.
- Aplicar el ocultamiento solo a una parte de la oración; el spoiler afecta a la totalidad del comentario (100%).

### F-RES-001: Responder a un comentario
**Historia de Usuario:** Como lector, quiero responder a un comentario específico para debatir con su autor.

**Criterios de Aceptación:**
- **CA-1 :** Dado que he seleccionado la opción de responder a un comentario y he escrito contenido válido, cuando envío la respuesta, entonces ésta se guarda y se muestra anidada visualmente debajo del comentario original.
- **CA-2 :** Dado que estoy escribiendo una respuesta, cuando alcanzo el límite de 500 caracteres, entonces el sistema me impide ingresar más texto y lo bloquea.
- **CA-3 :** Dado que abrí el formulario de respuesta para un comentario, cuando presiono el botón "Cancelar", entonces el formulario desaparece de la interfaz y se descarta lo que haya escrito.

**Fuera de alcance:** Contraer o expandir hilos de respuestas (se muestran siempre todas expandidas).

### F-MOD-001: Reportar un comentario 
**Historia de Usuario:** Como lector, quiero reportar comentarios inapropiados para alertar a los moderadores y mantener sana la comunidad.

**Criterios de Aceptación:**
- **CA-1 :** Dado que un comentario recibe reportes de usuarios únicos, cuando alcanza exactamente el umbral de 3 denuncias, entonces el sistema mantiene el comentario visible pero envía una alerta de revisión crítica al panel del moderador.
- **CA-2 :** Dado que el moderador revisa y aprueba la sanción de un comentario, cuando ejecuta la acción, entonces el sistema aplica el borrado lógico y reemplaza la vista pública con el texto exacto: "Este comentario ha sido ocultado por la comunidad".
- **CA-3 :** Dado que un usuario ya emitió su reporte para un comentario, cuando intenta volver a hacer clic en el botón de reportar, entonces el sistema detecta que el usuario ya reportó previamente y bloquea la acción manteniendo el contador inalterado.

**Fuera de alcance:** 
- Ocultamiento Automático: El sistema jamás ocultará un comentario por sí solo basándose en la cantidad de reportes.
- Motivos de Reporte: No se implementará un menú desplegable ni una caja de texto para explicar por qué se reporta. El reporte es de un solo clic.

## 6. Alcance del proyecto

### 6.1 App base (v1)
**DENTRO del alcance:**
- Formulario de creación de comentarios principales.
- Botón y formulario para responder a comentarios existentes (1 nivel de anidamiento).
- Visualización de la lista de comentarios con sus respectivas respuestas anidadas.
- Validación de contenido no vacío y límite de 500 caracteres.

### 6.2 Extensiones declaradas
Estas funcionalidades forman parte de la spec ancla y se declaran explícitamente para que no se confundan con scope extra:
- **F-COM-003 — Spoilers:** el autor puede marcar un comentario como spoiler y el contenido se oculta por defecto hasta que el lector interactúe.
- **F-MOD-001 — Reportes y moderación:** reporte comunitario de un clic, escalado a revisión crítica a los 3 reportes válidos y borrado lógico desde una herramienta interna de consola.

**Soporte técnico de las extensiones:**
- La tabla `reports` y el campo `is_hidden` implementan D-01 y D-02; no son features nuevas ni tablas ajenas al glosario.
- El token de sesión anónimo se origina en el navegador y solo se usa para la unicidad de reportes (RN-006).

**FUERA de alcance (v1):**
- Sistema de autenticación de usuarios (login/registro para los lectores).
- Posibilidad de editar comentarios o respuestas una vez publicados.
- Posibilidad de borrar comentarios permanentemente por parte del autor o moderador.
- Detección algorítmica de spoilers o palabras ofensivas.
- Paginación, filtros o carga infinita.
- Sistema de reacciones, *likes* o *dislikes*.

## 7. Decisiones y desviaciones declaradas

### 7.1 Autor por defecto «Anónimo»
La spec ancla mantiene RN-003: si el autor se omite o se envía en blanco, el sistema asigna el literal «Anónimo» antes de persistir. La base del curso exige autor obligatorio (`src/lectura.html`, RN-003 de la spec base). Esta entrega conserva la regla del proyecto porque:
- F-COM-001 · CA-3 la exige explícitamente.
- El objetivo del producto es minimizar la fricción de participación.
- La regla se aplica también a las respuestas (RN-003) y está implementada en el backend y en el esquema.

La diferencia se declara en la portada de `registro_semana5.md` y en `README.md`. Si la cátedra exige autor obligatorio, el cambio queda acotado a la spec, `AGENTS.md`, el diseño, el esquema, los endpoints de comentarios y respuestas, la interfaz y las pruebas.

### 7.2 Alcance extendido
Spoilers y moderación/reportes se conservan porque están en la spec ancla. Se declaran en §6.2 y en la portada de la entrega. No se agregaron login, edición, borrado físico, paginación ni reacciones.
