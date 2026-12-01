# App de Comentarios

Proyecto cliente-servidor para publicar, listar y responder comentarios sobre artículos o blogs, con spoilers, reportes comunitarios y moderación por borrado lógico.

> **Alumno:** Fabricio García Carbone ·
> **Trayecto:** Arquitectos de Orquestación e Ingeniería IA ·
> **Herramienta:** OpenCode

## Spec ancla y diseño

- **Requisitos:** [`specs/001-publicar-comentarios/requirements.md`](specs/001-publicar-comentarios/requirements.md)
- **Diseño:** [`design_Fabricio_Garcia_Carbone_20260929 (1).md`](<design_Fabricio_Garcia_Carbone_20260929 (1).md>)
- **Reglas persistentes:** [`AGENTS.md`](AGENTS.md)
- **Jerarquía de specs:** [`specs/README.md`](specs/README.md)

La spec 000 anterior quedó archivada en `docs/historico/000-modulo-base-completo/` y **no es normativa**.

## Alcance declarado

**App base:**
- F-COM-001 — crear comentarios.
- F-COM-002 — listar comentarios en orden cronológico inverso.
- F-RES-001 — responder a un comentario en un solo nivel.

**Extensiones declaradas en la spec ancla:**
- F-COM-003 — marcar y ocultar spoilers hasta que el lector interactúe.
- F-MOD-001 — reportes comunitarios de un clic, escalado a revisión crítica a los 3 reportes válidos y moderación mediante borrado lógico.

La tabla `reports` y el campo `is_hidden` son soporte técnico de D-01/D-02, no features nuevas.

**Fuera de alcance:** login, edición de comentarios, borrado físico, paginación, filtros, carga infinita y reacciones/likes.

**Decisión de autor:** RN-003 mantiene el autor por defecto «Anónimo» cuando el campo viene vacío. Se verificó contra la base del curso, que exige autor obligatorio; la diferencia está declarada en la spec ancla §7.1 y en `registro_semana5.md §7`.

## Estructura

```text
app-comentarios/
├── api/
│   ├── comments.php      → Módulo 1: creación de comentarios (POST)
│   ├── replies.php       → Módulo 2: respuestas de un solo nivel (POST)
│   ├── query.php         → Módulo 3: consulta y orden inverso (GET)
│   ├── reports.php       → Módulo 4: reportes con token anónimo (POST)
│   └── db.php            → conexión PDO reutilizable
├── console/
│   └── moderate.php      → Módulo 4: borrado lógico interno (CLI, no endpoint)
├── css/
│   └── style.css
├── js/
│   └── app.js
├── sql/
│   └── schema.sql        → tablas comments, replies y reports
├── specs/
│   ├── README.md
│   ├── 001-publicar-comentarios/
│   ├── 002-listar-comentarios/
│   ├── 003-spoilers/
│   ├── 004-respuestas/
│   └── 005-moderacion/
├── docs/
│   ├── README-app-base.md
│   └── historico/000-modulo-base-completo/
├── index.html
├── config.php
├── design_Fabricio_Garcia_Carbone_20260929 (1).md
├── registro_semana5.md
├── registro_semana6.md
└── src/                  → legado Semana 1 (solo evidencia)
```

## Puesta en marcha

1. Iniciá **Apache** y **MySQL** desde XAMPP.
2. Importá `sql/schema.sql` desde phpMyAdmin o por consola.
3. Configurá la conexión por variables de entorno si tu instalación no usa los valores por defecto:

```text
DB_HOST=localhost
DB_NAME=app_comentarios
DB_USER=root
DB_PASS=
```

Los valores por defecto están en `config.php`. No hay credenciales fijas en el repositorio.
4. Abrí `http://localhost/app-comentarios/index.html`.

## API

| Método | Ruta | Entrada | Respuesta |
|---|---|---|---|
| `POST` | `api/comments.php` | `{ author?, content, is_spoiler? }` | `201` con el comentario creado |
| `POST` | `api/replies.php` | `{ comment_id, author?, content }` | `201` con la respuesta creada |
| `GET` | `api/query.php` | — | `200` con comentarios y sus respuestas |
| `POST` | `api/reports.php` | `{ comment_id, session_token }` | `200` con el conteo; `409` si el token ya reportó |

Todas las respuestas usan JSON con la forma `{ success, data }` o `{ success, error }`. Las consultas a la base usan sentencias preparadas con PDO.

## Moderación

La moderación **no** se expone como endpoint web. Se ejecuta desde la consola del servidor:

```bash
php console/moderate.php --id=123
```

El script aplica el borrado lógico (`is_hidden = 1`), conserva el registro original para auditoría y la API pública reemplaza el texto por el aviso oficial: «Este comentario ha sido ocultado por la comunidad».

## Pruebas

```bash
# Sintaxis PHP
php -l api/comments.php
php -l api/replies.php
php -l api/query.php
php -l api/reports.php
php -l console/moderate.php

# Suite de integración (requiere MySQL y la base importada)
php scratch/test_suite.php
```

También se puede verificar manualmente en el navegador: comentario sin autor → «Anónimo», comentario con spoiler → bloque oculto, respuesta → anidada debajo del comentario padre, reporte duplicado → `409`, moderación por consola → texto de censura.

## Documentación de las semanas

- [`registro_semana5.md`](registro_semana5.md) — configuración, Plan Mode, AGENTS.md y andamiaje.
- [`registro_semana6.md`](registro_semana6.md) — Bucle del Agente y feature de respuestas.
- [`src/`](src/) — código legado de la Semana 1, conservado solo como evidencia de contraste.
