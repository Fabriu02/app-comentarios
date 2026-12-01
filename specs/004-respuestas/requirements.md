# requirements.md — Responder a un comentario

## 1. Contexto y objetivos
La aplicación de comentarios es un módulo web que permite a los lectores de un artículo o blog responder a las opiniones de otros para fomentar el debate.

## 2. Reglas de negocio relacionadas
- **RN-001 (Límite y Validez):** Ningún comentario o respuesta puede guardarse con el contenido vacío, ni puede superar los 500 caracteres de longitud.
- **RN-002 (Estructura):** Las respuestas son de un solo nivel. No se permite responder a una respuesta, siempre se asocian al comentario principal. 
- **RN-003 (Autor por defecto):** Si el usuario no ingresa un "Autor" en la respuesta, el sistema asigna automáticamente el nombre "Anónimo", igual que en el comentario principal.

## 3. Feature: F-RES-001: Responder a un comentario
**Historia de Usuario:** Como lector, quiero responder a un comentario específico para debatir con su autor.

**Criterios de Aceptación:**
- **CA-1 :** Dado que he seleccionado la opción de responder a un comentario y he escrito contenido válido, cuando envío la respuesta, entonces ésta se guarda y se muestra anidada visualmente debajo del comentario original.
- **CA-2 :** Dado que estoy escribiendo una respuesta, cuando alcanzo el límite de 500 caracteres, entonces el sistema me impide ingresar más texto y lo bloquea.
- **CA-3 :** Dado que abrí el formulario de respuesta para un comentario, cuando presiono el botón "Cancelar", entonces el formulario desaparece de la interfaz y se descarta lo que haya escrito.

**Fuera de alcance:** Contraer o expandir hilos de respuestas (se muestran siempre todas expandidas).
