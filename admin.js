// ══════════════════════════════════════════════
//  admin.js — логіка панелі адміністратора
// ══════════════════════════════════════════════

// ── Розкриття / згортання секції "Додати" ────
function toggleSection(id) {
    const body = document.getElementById(id);
    const icon = document.getElementById(id + '-icon');
    if (!body) return;
    body.classList.toggle('collapsed');
    if (icon) icon.classList.toggle('rotated');
}

// ── Фільтрація таблиці за категорією ─────────
function filterTable() {
    const val  = document.getElementById('filterCategory').value;
    const rows = document.querySelectorAll('#catalogTable tbody tr');
    rows.forEach(row => {
        row.style.display = (!val || row.dataset.category === val) ? '' : 'none';
    });
}

// ── Відкриття модального вікна редагування ────
function openEditModal(sw) {
    document.getElementById('editModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';

    // Усі реальні колонки таблиці software
    const fields = [
        'id', 'name', 'category_id', 'logo_url', 'website_url',
        'min_cpu', 'min_ram_gb', 'storage_gb', 'supported_os',
        'data_formats', 'price_model', 'price_base', 'price_business',
        'trial_days', 'learning_time_h', 'user_rating'
    ];

    fields.forEach(f => {
        const el = document.getElementById('edit_' + f);
        if (el) el.value = (sw[f] !== null && sw[f] !== undefined) ? sw[f] : '';
    });

    // Чекбокс пробного періоду
    const cb = document.getElementById('edit_trial_available');
    if (cb) cb.checked = (sw['trial_available'] == 1);

    // Вибір категорії — встановлюємо правильний option
    const catSel = document.getElementById('edit_category_id');
    if (catSel && sw['category_id']) catSel.value = sw['category_id'];

    // Вибір price_model
    const pmSel = document.getElementById('edit_price_model');
    if (pmSel && sw['price_model']) pmSel.value = sw['price_model'];
}

// ── Закриття модального вікна ─────────────────
function closeEditModal() {
    document.getElementById('editModal').classList.add('hidden');
    document.body.style.overflow = '';
}

// Закриття по кліку на затемнений фон
document.addEventListener('DOMContentLoaded', () => {
    const overlay = document.getElementById('editModal');
    if (overlay) overlay.addEventListener('click', e => { if (e.target === overlay) closeEditModal(); });
});

// Закриття по Escape
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeEditModal(); });
