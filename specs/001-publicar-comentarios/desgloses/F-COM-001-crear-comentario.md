# requirements.md — Crear un comentario

## 1. Contexto y objetivos
La aplicación de comentarios es un módulo web que permite a los lectores de un artículo o blog dejar sus opiniones y responder a las opiniones de otros. El objetivo es fomentar la participación y el debate de manera rápida, sin requerir que el usuario pase por sistemas complejos de registro.

## 2. Reglas de negocio relacionadas
- **RN-001 (Límite y Validez):** Ningún comentario o respuesta puede guardarse con el contenido vacío, ni puede superar los 500 caracteres de longitud.
- **RN-003 (Autor por defecto):** Si el usuario no ingresa un "Autor", el sistema debe asignar automáticamente el nombre "Anónimo".

## 3. Feature: F-COM-001: Crear un comentario
**Historia de Usuario:** Como lector, quiero escribir un comentario para compartir mi opinión sobre el artículo.

**Criterios de Aceptación:**
- **CA-1 :** Dado que he completado los campos de autor y contenido con texto válido, cuando presiono el botón de "Publicar", entonces el comentario se guarda y se muestra inmediatamente en la lista de comentarios.
- **CA-2 :** Dado que dejé el campo de contenido vacío, cuando presiono el botón de "Publicar", entonces el sistema muestra un mensaje de error y no guarda el comentario.
- **CA-3 :** Dado que escribí contenido válido pero dejé el campo de autor vacío, cuando presiono "Publicar", entonces el comentario se guarda y se muestra publicado con el autor "Anónimo".

**Fuera de alcance:** Notificaciones por correo electrónico al publicarse el comentario.
