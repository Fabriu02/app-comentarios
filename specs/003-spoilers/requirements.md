# requirements.md — Etiquetado de Spoiler

## 1. Contexto y objetivos
La aplicación de comentarios es un módulo web que permite a los lectores de un artículo o blog dejar sus opiniones.

## 2. Feature: F-COM-003: Etiquetado de Spoiler (Ocultar texto)
**Historia de Usuario:** Como autor de un comentario, quiero marcar mi mensaje como "Spoiler" antes de enviarlo, para hablar libremente sin arruinarle la experiencia visual a los demás lectores.

**Criterios de Aceptación:**
- **CA-1 :** Dado que el usuario redacta un texto válido, cuando marca la casilla de spoiler y envía el formulario, entonces el comentario se publica y se muestra inicialmente oculto para los demás lectores.
- **CA-2 :** Dado que el usuario marca la casilla de spoiler, cuando intenta publicar sin escribir ningún contenido, entonces el sistema arroja un error impidiendo crear un spoiler vacío.
- **CA-3 :** Dado que existe un comentario marcado como spoiler, cuando un lector lo visualiza en el listado, entonces ve una advertencia y un bloque ciego que oculta completamente el contenido hasta que decida hacer clic.

**Fuera de alcance:** 
- Detección algorítmica de spoilers leyendo palabras clave del texto.
- Aplicar el ocultamiento solo a una parte de la oración; el spoiler afecta a la totalidad del comentario (100%).
