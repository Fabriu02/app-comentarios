# requirements.md — Reportar un comentario (Moderación)

## 1. Contexto y objetivos
La aplicación de comentarios es un módulo web. Se requiere moderación manual para mantener la comunidad.

## 2. Reglas de negocio relacionadas
- **RN-004 (Moderación Manual):** La acumulación de reportes no oculta automáticamente el contenido. Cuando un comentario alcanza el límite exacto de 3 reportes válidos, el sistema lo escala como "crítico" en la cola del moderador humano.
- **RN-005 (Retención de Datos):** La sanción de un comentario por parte del moderador será un borrado lógico. El comentario dejará de ser visible públicamente, pero el sistema conservará su información original por motivos de auditoría.
- **RN-006 (Unicidad de Reportes):** Un mismo usuario lector solo puede emitir 1 reporte por comentario, previniendo que manipule artificialmente el umbral de 3 reportes.

## 3. Feature: F-MOD-001: Reportar un comentario 
**Historia de Usuario:** Como lector, quiero reportar comentarios inapropiados para alertar a los moderadores y mantener sana la comunidad.

**Criterios de Aceptación:**
- **CA-1 :** Dado que un comentario recibe reportes de usuarios únicos, cuando alcanza exactamente el umbral de 3 denuncias, entonces el sistema mantiene el comentario visible pero envía una alerta de revisión crítica al panel del moderador.
- **CA-2 :** Dado que el moderador revisa y aprueba la sanción de un comentario, cuando ejecuta la acción, entonces el sistema aplica el borrado lógico y reemplaza la vista pública con el texto exacto: "Este comentario ha sido ocultado por la comunidad".
- **CA-3 :** Dado que un usuario ya emitió su reporte para un comentario, cuando intenta volver a hacer clic en el botón de reportar, entonces el sistema detecta que el usuario ya reportó previamente y bloquea la acción manteniendo el contador inalterado.

**Fuera de alcance:** 
- Ocultamiento Automático: El sistema jamás ocultará un comentario por sí solo basándose en la cantidad de reportes.
- Motivos de Reporte: No se implementará un menú desplegable ni una caja de texto para explicar por qué se reporta. El reporte es de un solo clic.
