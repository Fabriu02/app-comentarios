---
name: resumen-discusion
description: "Genera un resumen neutral de 3 a 5 líneas de un hilo de comentarios con más de 20 intervenciones, destacando los puntos de acuerdo y desacuerdo principales entre los lectores. Usar cuando se solicita sintetizar una discusión larga en la App de Comentarios. No usar en hilos cortos de menos de 20 comentarios ni para moderar comentarios individuales."
---

# Resumen de discusión

## Cuándo aplicar
- Se solicita sintetizar o resumir un hilo extenso de comentarios y respuestas (más de 20 intervenciones acumuladas).

## Pasos
1. Contar la cantidad total de comentarios y respuestas visibles (`is_hidden = 0`) en el hilo; si son menos de 20, indicar que el skill no es necesario para hilos cortos.
2. Excluir del análisis el contenido de los comentarios ocultados por moderación (`is_hidden = 1`) y advertir si existen comentarios marcados como spoiler (`is_spoiler = 1`) para no revelar su trama sin aviso.
3. Identificar los 2 o 3 ejes temáticos más repetidos a lo largo de los comentarios principales y sus respuestas de primer nivel.
4. Redactar una síntesis neutral de 3 a 5 líneas que exponga esos temas y el balance entre puntos de consenso y discrepancia marcada.
5. No citar textualmente comentarios individuales ni exponer tokens de sesión: sintetizar posturas en lugar de reproducir mensajes.

## Criterio de salida
- Se entrega un resumen neutral de 3 a 5 líneas con los temas principales y el balance de acuerdos/desacuerdos, sin revelar spoilers ocultos ni contenido censurado.

## Cuándo NO aplicar
- Hilos con menos de 20 comentarios en total.
- Moderación o sanción de comentarios individuales (para eso existe `moderacion-comentarios`).
- Validación de esquemas SQL o endpoints PDO (para eso existe `validacion-datos`).
