    </main><!-- /main-content -->
</div><!-- /main-wrapper -->

<!-- TOAST CONTAINER -->
<div class="toast-container" id="toastContainer"></div>

<!-- SCRIPT GLOBAL -->
<script>
// ─── Thème clair / sombre ───────────────────────────────────────
const html = document.documentElement;
const themeBtn = document.getElementById('themeBtn');

function applyTheme(theme) {
    html.setAttribute('data-theme', theme);
    if (themeBtn) themeBtn.textContent = theme === 'dark' ? '☀️' : '🌙';
}
function toggleTheme() {
    const next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    localStorage.setItem('zilnik_theme', next);
    applyTheme(next);
}
(function initTheme() {
    const saved = localStorage.getItem('zilnik_theme') || 'light';
    applyTheme(saved);
})();

// ─── Sidebar mobile ─────────────────────────────────────────────
const sidebar = document.getElementById('sidebar');
function toggleSidebar() {
    sidebar.classList.toggle('mobile-open');
}
document.addEventListener('click', function(e) {
    if (window.innerWidth <= 768
        && !sidebar.contains(e.target)
        && !e.target.closest('.menu-toggle')) {
        sidebar.classList.remove('mobile-open');
    }
});

// ─── Toast notifications ─────────────────────────────────────────
function showToast(message, type = 'success', duration = 3500) {
    const tc = document.getElementById('toastContainer');
    const icon = type === 'success' ? '✅' : type === 'error' ? '❌' : 'ℹ️';
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `<span>${icon}</span><span>${message}</span>`;
    tc.appendChild(toast);
    setTimeout(() => {
        toast.style.transition = 'opacity .3s, transform .3s';
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(40px)';
        setTimeout(() => toast.remove(), 300);
    }, duration);
}

// ─── Mouvement rapide (modal AJAX) ──────────────────────────────
let currentProductId = null;
let currentProductNom = null;
let currentProductQty = null;

function openMvtModal(id, nom, qty) {
    currentProductId  = id;
    currentProductNom = nom;
    currentProductQty = qty;
    const modal = document.getElementById('mvtModal');
    if (!modal) return;
    document.getElementById('mvtProductName').textContent = nom;
    document.getElementById('mvtQtyActuelle').textContent = qty;
    document.getElementById('mvtQuantite').value = 1;
    document.getElementById('mvtCommentaire').value = '';
    document.getElementById('mvtType').value = 'sortie';
    modal.classList.add('open');
    document.getElementById('mvtQuantite').focus();
}
function closeMvtModal() {
    const modal = document.getElementById('mvtModal');
    if (modal) modal.classList.remove('open');
}

async function submitMvt() {
    const type = document.getElementById('mvtType').value;
    const qty  = parseInt(document.getElementById('mvtQuantite').value);
    const comment = document.getElementById('mvtCommentaire').value.trim();

    if (!qty || qty <= 0) {
        showToast('La quantité doit être supérieure à 0', 'error');
        return;
    }

    const btn = document.getElementById('mvtSubmitBtn');
    btn.disabled = true;
    btn.textContent = 'Enregistrement…';

    try {
        const resp = await fetch('ajax.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                action: 'mouvement',
                produit_id: currentProductId,
                type, qty, comment
            })
        });
        const data = await resp.json();
        if (data.success) {
            closeMvtModal();
            // Mise à jour UI sans rechargement
            const qtyEls = document.querySelectorAll(`[data-qty-id="${currentProductId}"]`);
            qtyEls.forEach(el => el.textContent = data.new_qty);
            const badgeEls = document.querySelectorAll(`[data-badge-id="${currentProductId}"]`);
            badgeEls.forEach(el => {
                el.className = 'badge ' + data.badge_class;
                el.textContent = data.badge_label;
            });
            showToast(data.message, 'success');
        } else {
            showToast(data.error || 'Erreur inconnue', 'error');
        }
    } catch(e) {
        showToast('Erreur réseau', 'error');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Enregistrer';
    }
}

// Fermer modal sur clic overlay
document.addEventListener('click', function(e) {
    const modal = document.getElementById('mvtModal');
    if (modal && e.target === modal) closeMvtModal();
});
// Fermer sur Echap
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeMvtModal();
});
</script>

<!-- MODAL MOUVEMENT RAPIDE (partagée entre pages) -->
<div class="modal-overlay" id="mvtModal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">🔄 Mouvement de stock</div>
            <button class="modal-close" onclick="closeMvtModal()">✕</button>
        </div>
        <div class="modal-body">
            <div class="alert-box alert-info" style="margin-bottom:16px">
                <span class="alert-icon">📦</span>
                <div>
                    <strong id="mvtProductName">—</strong>
                    <div style="font-size:12px;margin-top:2px">
                        Stock actuel&nbsp;: <strong id="mvtQtyActuelle">—</strong>
                    </div>
                </div>
            </div>
            <div class="form-group" style="margin-bottom:14px">
                <label>Type de mouvement</label>
                <select id="mvtType" class="filter-select" style="width:100%">
                    <option value="sortie">⬇️ Sortie (utilisation)</option>
                    <option value="entree">⬆️ Entrée (réception commande)</option>
                    <option value="ajustement">🔄 Ajustement (inventaire)</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom:14px">
                <label>Quantité</label>
                <input type="number" id="mvtQuantite" min="1" max="9999" value="1"
                    style="width:100%"
                    onkeydown="if(event.key==='Enter') submitMvt()">
            </div>
            <div class="form-group">
                <label>Commentaire <span style="font-weight:400;text-transform:none">(optionnel)</span></label>
                <input type="text" id="mvtCommentaire" placeholder="Ex: Remis à Jean Dupont, bureau 214…" style="width:100%">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeMvtModal()">Annuler</button>
            <button class="btn btn-primary" id="mvtSubmitBtn" onclick="submitMvt()">Enregistrer</button>
        </div>
    </div>
</div>

</body>
</html>
