# Lista de referencia — Términos y patrones sujetos a revisión humana

Este recurso (Nivel 3 de * progressive disclosure*) solo debe leerse cuando el skill `moderacion-comentarios` esté activo.

## Criterios de coincidencia para escalado a revisión humana (`RN-004`)
1. **Insultos directos o ataques personales:** descalificaciones dirigidas al autor del artículo o a otros comentaristas en el hilo.
2. **Discurso de odio o discriminación:** expresiones de violencia o intolerancia por motivos de origen, género, religión o condición.
3. **Spam comercial o enlaces maliciosos:** repetición automatizada de URLs externas, phishing o publicidad no solicitada.
4. **Exposición de datos personales (Doxxing):** publicación de teléfonos, domicilios, documentos o correos privados de terceros.

> **Importante (`RN-004` y `RN-005`):** Ante cualquier coincidencia con esta lista o al alcanzar el umbral de 3 reportes válidos (`report_count >= 3`), el comentario **nunca se elimina físicamente ni se oculta en silencio**. Se marca como `"en revisión crítica humana"` y la sanción solo se aplica tras aprobación del moderador mediante borrado lógico por consola (`php console/moderate.php --id=<id>`).
