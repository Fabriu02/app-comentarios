// Frontend — App de Comentarios (v1)
// Implementación real cliente-servidor respetando la arquitectura de 4 módulos (AGENTS.md).

const API_COMMENTS = 'api/comments.php';
const API_REPLIES = 'api/replies.php';
const API_QUERY = 'api/query.php';
const API_REPORTS = 'api/reports.php';

// Token de sesión anónimo originado en el navegador (D-01 / RN-006)
function getSessionToken() {
  let token = localStorage.getItem('app_comentarios_session_token');
  if (!token) {
    token = 'tok_' + Math.random().toString(36).substring(2, 15) + Date.now().toString(36);
    localStorage.setItem('app_comentarios_session_token', token);
  }
  return token;
}

// Módulo de comentarios (F-COM-001 / F-COM-003): publicar un comentario principal.
async function createComment(formData) {
  const author = formData.get('author')?.trim() || '';
  const content = formData.get('content')?.trim() || '';
  const isSpoiler = formData.get('is_spoiler') === 'on' || formData.get('is_spoiler') === '1';

  // RN-001: Validación de cliente (la definitiva reside en el backend)
  if (!content) {
    alert('El contenido del comentario no puede estar vacío (RN-001).');
    return;
  }
  if (content.length > 500) {
    alert('El comentario no puede superar los 500 caracteres (RN-001).');
    return;
  }

  try {
    const response = await fetch(API_COMMENTS, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        author: author,
        content: content,
        is_spoiler: isSpoiler
      })
    });

    const result = await response.json();
    if (!response.ok || !result.success) {
      alert('Error al publicar comentario: ' + (result.error || 'Desconocido'));
      return;
    }

    // Resetear formulario y recargar el listado
    document.getElementById('commentForm').reset();
    await loadComments();
  } catch (err) {
    console.error('Error de red al crear comentario:', err);
    alert('No se pudo conectar con el servidor.');
  }
}

// Módulo de consulta y orden (F-COM-002): listar y renderizar comentarios con respuestas.
async function loadComments() {
  const container = document.getElementById('commentsContainer');
  if (!container) return;

  try {
    const response = await fetch(API_QUERY);
    const result = await response.json();

    if (!response.ok || !result.success) {
      container.innerHTML = `<p class="error-message">Error al cargar comentarios: ${result.error || 'Error de servidor'}</p>`;
      return;
    }

    const comments = result.data || [];
    if (comments.length === 0) {
      // F-COM-002 CA-2: Mensaje cuando no hay comentarios
      container.innerHTML = '<p class="empty-state">Sé el primero en comentar</p>';
      return;
    }

    container.innerHTML = '';
    comments.forEach(comment => {
      container.appendChild(renderCommentCard(comment));
    });
  } catch (err) {
    console.error('Error al cargar comentarios:', err);
    container.innerHTML = '<p class="error-message">No se pudo cargar la lista de comentarios.</p>';
  }
}

// Renderiza una tarjeta de comentario principal con sus respuestas anidadas (RN-002)
function renderCommentCard(comment) {
  const card = document.createElement('article');
  card.className = 'comment-card';
  card.id = `comment-${comment.id}`;

  if (comment.is_hidden) {
    card.classList.add('comment-card--hidden');
  }

  // Header meta: autor y fecha (F-COM-002 CA-3)
  const meta = document.createElement('div');
  meta.className = 'comment-meta';
  const authorSpan = document.createElement('span');
  authorSpan.className = 'comment-author';
  authorSpan.textContent = comment.author || 'Anónimo';
  const dateSpan = document.createElement('time');
  dateSpan.textContent = comment.created_at;
  meta.appendChild(authorSpan);
  meta.appendChild(dateSpan);

  if (comment.is_spoiler && !comment.is_hidden) {
    const spoilerBadge = document.createElement('span');
    spoilerBadge.className = 'spoiler-badge';
    spoilerBadge.textContent = '⚠️ Spoiler (clic para ver)';
    spoilerBadge.onclick = () => toggleSpoiler(comment.id);
    meta.appendChild(spoilerBadge);
  }

  // Contenido
  const contentDiv = document.createElement('div');
  contentDiv.className = 'comment-content';
  contentDiv.id = `content-${comment.id}`;
  contentDiv.textContent = comment.content;

  if (comment.is_spoiler && !comment.is_hidden) {
    contentDiv.style.filter = 'blur(5px)';
    contentDiv.style.userSelect = 'none';
    contentDiv.style.cursor = 'pointer';
    contentDiv.onclick = () => toggleSpoiler(comment.id);
  }

  // Barra de acciones
  const actions = document.createElement('div');
  actions.className = 'comment-actions';

  if (!comment.is_hidden) {
    const replyBtn = document.createElement('button');
    replyBtn.type = 'button';
    replyBtn.className = 'btn-secondary';
    replyBtn.textContent = '💬 Responder';
    replyBtn.onclick = () => showReplyForm(comment.id);
    actions.appendChild(replyBtn);

    const reportBtn = document.createElement('button');
    reportBtn.type = 'button';
    reportBtn.className = 'btn-danger';
    reportBtn.textContent = `🚩 Reportar (${comment.report_count || 0})`;
    reportBtn.onclick = () => reportComment(comment.id, reportBtn);
    actions.appendChild(reportBtn);
  }

  card.appendChild(meta);
  card.appendChild(contentDiv);
  card.appendChild(actions);

  // Contenedor del formulario dinámico de respuesta (oculto por defecto)
  const replyFormContainer = document.createElement('div');
  replyFormContainer.id = `reply-form-container-${comment.id}`;
  card.appendChild(replyFormContainer);

  // Módulo de respuestas (RN-002): Contenedor de réplicas anidadas de un solo nivel
  const repliesContainer = document.createElement('div');
  repliesContainer.className = 'replies-container';
  repliesContainer.id = `replies-${comment.id}`;

  const replies = comment.replies || [];
  replies.forEach(reply => {
    const replyItem = document.createElement('div');
    replyItem.className = 'reply-item';
    replyItem.innerHTML = `
      <div class="comment-meta">
        <span class="comment-author">${escapeHtml(reply.author || 'Anónimo')}</span>
        <time>${escapeHtml(reply.created_at)}</time>
      </div>
      <div class="reply-content">${escapeHtml(reply.content)}</div>
    `;
    repliesContainer.appendChild(replyItem);
  });

  card.appendChild(repliesContainer);
  return card;
}

// Muestra el formulario dinámico para responder a un comentario específico (F-RES-001)
function showReplyForm(commentId) {
  const container = document.getElementById(`reply-form-container-${commentId}`);
  if (!container) return;

  // Si ya está abierto, no duplicar
  if (container.querySelector('.reply-form')) return;

  const form = document.createElement('form');
  form.className = 'reply-form';
  form.innerHTML = `
    <div class="form-group">
      <label for="reply-author-${commentId}">Tu nombre (opcional)</label>
      <input type="text" id="reply-author-${commentId}" maxlength="100" placeholder="Anónimo">
    </div>
    <div class="form-group">
      <label for="reply-content-${commentId}">Tu respuesta</label>
      <textarea id="reply-content-${commentId}" rows="3" maxlength="500" placeholder="Escribe tu respuesta..." required></textarea>
    </div>
    <div style="display:flex; gap:8px;">
      <button type="submit" class="btn-primary" style="padding:6px 12px; font-size:0.85rem;">Publicar respuesta</button>
      <button type="button" class="btn-secondary btn-cancel-reply" style="padding:6px 12px; font-size:0.85rem;">Cancelar</button>
    </div>
  `;

  // CA-3: Al presionar "Cancelar", el formulario desaparece y se descarta lo escrito
  form.querySelector('.btn-cancel-reply').onclick = () => {
    container.innerHTML = '';
  };

  form.onsubmit = async (e) => {
    e.preventDefault();
    const author = form.querySelector(`#reply-author-${commentId}`).value.trim();
    const content = form.querySelector(`#reply-content-${commentId}`).value.trim();
    await createReply(commentId, author, content);
  };

  container.appendChild(form);
  form.querySelector(`#reply-content-${commentId}`).focus();
}

// Módulo de respuestas (F-RES-001): enviar respuesta al backend.
async function createReply(commentId, author, content) {
  if (!content) {
    alert('El contenido de la respuesta no puede estar vacío (RN-001).');
    return;
  }
  if (content.length > 500) {
    alert('La respuesta no puede superar los 500 caracteres (RN-001).');
    return;
  }

  try {
    const response = await fetch(API_REPLIES, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        comment_id: commentId,
        author: author,
        content: content
      })
    });

    const result = await response.json();
    if (!response.ok || !result.success) {
      alert('Error al publicar respuesta: ' + (result.error || 'Desconocido'));
      return;
    }

    // Recargar para renderizar la nueva respuesta anidada (F-RES-001/CA-1)
    await loadComments();
  } catch (err) {
    console.error('Error al responder comentario:', err);
    alert('No se pudo enviar la respuesta al servidor.');
  }
}

// Módulo de moderación y reportes (F-MOD-001): reportar un comentario con token anónimo.
async function reportComment(commentId, buttonElement) {
  const token = getSessionToken();

  try {
    const response = await fetch(API_REPORTS, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        comment_id: commentId,
        session_token: token
      })
    });

    const result = await response.json();

    if (response.status === 409) {
      // RN-006: Ya reportó este comentario
      alert('Ya has emitido tu reporte para este comentario (RN-006).');
      return;
    }

    if (!response.ok || !result.success) {
      alert('Error al reportar: ' + (result.error || 'Desconocido'));
      return;
    }

    // RN-004: Notificación de escalado crítico si llega a 3 reportes
    const count = result.data.report_count;
    buttonElement.textContent = `🚩 Reportar (${count})`;

    if (result.data.is_critical) {
      alert(`Reporte recibido. El comentario alcanzó ${count} reportes y fue derivado al panel de moderación para revisión crítica (RN-004).`);
    } else {
      alert(`Reporte registrado exitosamente (${count} reportes recibidos).`);
    }
  } catch (err) {
    console.error('Error al reportar:', err);
    alert('No se pudo procesar el reporte.');
  }
}

// F-COM-003: alternar la visibilidad del bloque spoiler
function toggleSpoiler(commentId) {
  const content = document.getElementById(`content-${commentId}`);
  if (!content) return;

  if (content.style.filter === 'none') {
    content.style.filter = 'blur(5px)';
    content.style.userSelect = 'none';
  } else {
    content.style.filter = 'none';
    content.style.userSelect = 'auto';
  }
}

function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = text;
  return div.innerHTML;
}

// Inicialización de eventos al cargar el DOM
document.addEventListener('DOMContentLoaded', () => {
  const commentForm = document.getElementById('commentForm');
  if (commentForm) {
    commentForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const formData = new FormData(commentForm);
      createComment(formData);
    });
  }

  loadComments();
});
