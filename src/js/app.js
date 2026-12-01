const API_URL = 'api/comments.php';
let allComments = [];

document.addEventListener('DOMContentLoaded', () => {
    loadComments();
    setupForm();
    setupSearch();
});

function setupSearch() {
    const searchInput = document.getElementById('searchInput');
    if (!searchInput) return;
    
    searchInput.addEventListener('input', (e) => {
        renderCommentsTree(allComments, e.target.value);
    });
}

function setupForm() {
    const form = document.getElementById('commentForm');
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const author = document.getElementById('author').value.trim();
        const content = document.getElementById('content').value.trim();
        
        if (!author || !content) {
            showMessage('Por favor completá todos los campos', 'error');
            return;
        }
        
        try {
            const response = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ author, content })
            });
            
            const data = await response.json();
            
            if (data.success) {
                document.getElementById('commentForm').reset();
                showMessage('Comentario publicado correctamente', 'success');
                loadComments();
            } else {
                showMessage(data.error || 'Error al publicar', 'error');
            }
        } catch (error) {
            showMessage('Error de conexión', 'error');
        }
    });
}

async function loadComments() {
    const container = document.getElementById('commentsContainer');
    
    try {
        const response = await fetch(API_URL);
        const data = await response.json();
        
        if (data.success) {
            allComments = data.comments;
            const searchInput = document.getElementById('searchInput');
            renderCommentsTree(allComments, searchInput ? searchInput.value : '');
        } else {
            container.innerHTML = '<p class="error-message">Error al cargar comentarios</p>';
        }
    } catch (error) {
        container.innerHTML = '<p class="error-message">Error de conexión al cargar comentarios</p>';
    }
}

function renderCommentsTree(commentsData, searchTerm = '') {
    const container = document.getElementById('commentsContainer');
    const term = searchTerm.toLowerCase().trim();
    
    // Si hay un término de búsqueda, filtramos manteniendo los padres de los comentarios encontrados
    const matchingIds = new Set();
    
    if (term) {
        const commentsById = {};
        commentsData.forEach(c => commentsById[c.id] = c);
        
        commentsData.forEach(c => {
            if (c.author.toLowerCase().includes(term) || c.content.toLowerCase().includes(term)) {
                let current = c;
                while (current) {
                    matchingIds.add(current.id);
                    current = current.parent_id ? commentsById[current.parent_id] : null;
                }
            }
        });
    }
    
    const filteredComments = term ? commentsData.filter(c => matchingIds.has(c.id)) : commentsData;
    
    if (filteredComments.length > 0) {
        document.getElementById('commentCount').textContent = `(${filteredComments.length})`;
        
        // Organize comments into a tree structure
        const commentsByParent = { null: [] };
        filteredComments.forEach(c => {
            const pid = c.parent_id || null;
            if (!commentsByParent[pid]) commentsByParent[pid] = [];
            commentsByParent[pid].push(c);
        });
        
        function renderComment(comment) {
            const replies = commentsByParent[comment.id] || [];
            const repliesHtml = replies.map(renderComment).join('');
            
            // Resaltar búsqueda
            let displayAuthor = escapeHtml(comment.author);
            let displayContent = escapeHtml(comment.content);
            
            if (term) {
                const regex = new RegExp(`(${term})`, 'gi');
                displayAuthor = displayAuthor.replace(regex, '<mark>$1</mark>');
                displayContent = displayContent.replace(regex, '<mark>$1</mark>');
            }
            
            return `
                <div class="comment-card" data-id="${comment.id}">
                    <div class="comment-header">
                        <span class="comment-author">${displayAuthor}</span>
                        <span class="comment-date">${formatDate(comment.created_at)}</span>
                    </div>
                    <div class="comment-content">${displayContent}</div>
                    <button class="btn-reply" onclick="toggleReplyForm(${comment.id})">Responder</button>
                    <div id="reply-form-${comment.id}" class="reply-form" style="display: none;">
                        <form onsubmit="submitReply(event, ${comment.id})">
                            <div class="form-group">
                                <input type="text" id="reply-author-${comment.id}" required placeholder="Tu nombre" style="margin-bottom: 8px;">
                                <textarea id="reply-content-${comment.id}" required placeholder="Escribí tu respuesta..." rows="2"></textarea>
                            </div>
                            <button type="submit" class="btn-primary" style="padding: 6px 12px; font-size: 0.85rem;">Publicar respuesta</button>
                        </form>
                    </div>
                    ${repliesHtml ? `<div class="replies-container">${repliesHtml}</div>` : ''}
                </div>
            `;
        }
        
        container.innerHTML = (commentsByParent[null] || []).map(renderComment).join('');
    } else {
        document.getElementById('commentCount').textContent = '(0)';
        container.innerHTML = term ? 
            '<p class="empty-state">No se encontraron comentarios que coincidan con la búsqueda.</p>' : 
            '<p class="empty-state">No hay comentarios todavía. ¡Sé el primero en comentar!</p>';
    }
}

window.toggleReplyForm = function(commentId) {
    const formContainer = document.getElementById(`reply-form-${commentId}`);
    if (formContainer.style.display === 'none') {
        formContainer.style.display = 'block';
    } else {
        formContainer.style.display = 'none';
    }
};

window.submitReply = async function(e, parentId) {
    e.preventDefault();
    
    const author = document.getElementById(`reply-author-${parentId}`).value.trim();
    const content = document.getElementById(`reply-content-${parentId}`).value.trim();
    
    if (!author || !content) {
        showMessage('Por favor completá todos los campos', 'error');
        return;
    }
    
    try {
        const response = await fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ author, content, parent_id: parentId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showMessage('Respuesta publicada correctamente', 'success');
            loadComments();
        } else {
            showMessage(data.error || 'Error al publicar', 'error');
        }
    } catch (error) {
        showMessage('Error de conexión', 'error');
    }
};

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('es-AR', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showMessage(text, type) {
    const existing = document.querySelector('.error-message, .success-message');
    if (existing) existing.remove();
    
    const msg = document.createElement('div');
    msg.className = type === 'error' ? 'error-message' : 'success-message';
    msg.textContent = text;
    
    const form = document.querySelector('.comment-form');
    form.insertBefore(msg, form.firstChild);
    
    setTimeout(() => msg.remove(), 3000);
}
