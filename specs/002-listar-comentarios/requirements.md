# requirements.md — Listar comentarios

## 1. Contexto y objetivos
La aplicación de comentarios es un módulo web que permite a los lectores de un artículo o blog dejar sus opiniones. El objetivo es fomentar la participación de manera rápida.

## 2. Feature: F-COM-002: Listar comentarios
**Historia de Usuario:** Como lector, quiero ver la lista de comentarios para leer lo que otros han opinado.

**Criterios de Aceptación:**
- **CA-1 :** Dado que existen comentarios guardados en el sistema, cuando accedo a la sección de comentarios, entonces veo la lista completa ordenada del más reciente al más antiguo.
- **CA-2 :** Dado que no hay ningún comentario guardado en el sistema, cuando accedo a la sección de comentarios, entonces veo un mensaje indicativo que dice "Sé el primero en comentar".
- **CA-3 :** Dado que veo un comentario en la lista, cuando leo su información, entonces puedo ver la fecha y hora exacta en la que fue publicado. 

**Fuera de alcance:** Paginación, filtros o carga infinita de comentarios (se renderizan todos de una vez).
