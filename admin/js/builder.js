// Oldalépítő logika
let currentPageId = null;
let currentSections = [];
let activeSectionId = null;

const SECTION_LABELS = {
    'hero': 'Hero (főoldal)',
    'page-hero': 'Belső Hero',
    'intro': 'Kártya rács',
    'programs-highlight': 'Kiemelt program',
    'camp-detail': 'Tábor részletes',
    'other-programs': 'További programok',
    'news': 'Hírek',
    'support': 'CTA / Támogatás',
    'quote': 'Idézet',
    'contact': 'Kapcsolat',
    'mission': 'Küldetés',
    'programs': 'Program kártyák',
    'gallery': 'Galéria',
    'programs-list': 'Programok lista',
    'text-block': 'Szöveges blokk',
};

const SECTION_META = {
    'hero':              { icon: '🏠', color: '#eef2fb' },
    'page-hero':         { icon: '🖼', color: '#ede9fe' },
    'intro':             { icon: '🃏', color: '#e4f9ee' },
    'programs-highlight':{ icon: '⭐', color: '#fff3e8' },
    'camp-detail':       { icon: '⛺', color: '#dcfce7' },
    'other-programs':    { icon: '📋', color: '#f0f9ff' },
    'news':              { icon: '📰', color: '#fef3c7' },
    'support':           { icon: '💝', color: '#fce7f3' },
    'quote':             { icon: '💬', color: '#ede9fe' },
    'contact':           { icon: '✉️', color: '#e0f2fe' },
    'mission':           { icon: '🎯', color: '#e4f9ee' },
    'programs':          { icon: '📅', color: '#f0f9ff' },
    'gallery':           { icon: '📷', color: '#ccfbf1' },
    'programs-list':     { icon: '📝', color: '#fff3e8' },
    'text-block':        { icon: '📄', color: '#f5f5f7' },
};

// Szekciótípus mezői
const SECTION_FIELDS = {
    'hero': [
        { key: 'title', label: 'Cím ({{rainbow:szöveg}} = szivárvány)', type: 'text' },
        { key: 'subtitle', label: 'Alcím', type: 'textarea' },
        { key: 'quote_text', label: 'Idézet szöveg', type: 'textarea' },
        { key: 'quote_author', label: 'Idézet szerző', type: 'text' },
        { key: 'bg_image', label: 'Háttérkép (opcionális)', type: 'image-upload' },
    ],
    'page-hero': [
        { key: 'title', label: 'Cím', type: 'text' },
        { key: 'description', label: 'Leírás', type: 'textarea' },
        { key: '_variant', label: 'Szín variáns', type: 'select', options: [
            { value: 'page-hero-purple', label: 'Lila' },
            { value: 'page-hero-green', label: 'Zöld' },
        ]},
        { key: 'bg_image', label: 'Háttérkép (opcionális)', type: 'image-upload' },
    ],
    'intro': [
        { key: 'title', label: 'Cím', type: 'text' },
        { key: 'description', label: 'Leírás', type: 'textarea' },
        { key: 'cta_text', label: 'CTA gomb szöveg', type: 'text' },
        { key: 'cta_url', label: 'CTA gomb URL', type: 'text' },
    ],
    'programs-highlight': [
        { key: 'title', label: 'Cím', type: 'text' },
    ],
    'camp-detail': [
        { key: 'title', label: 'Cím', type: 'text' },
        { key: 'lead', label: 'Vezető szöveg', type: 'text' },
        { key: 'description', label: 'Leírás', type: 'textarea' },
        { key: 'cta_text', label: 'Elsődleges gomb', type: 'text' },
        { key: 'cta_url', label: 'Elsődleges URL', type: 'text' },
        { key: 'cta2_text', label: 'Másodlagos gomb', type: 'text' },
        { key: 'cta2_url', label: 'Másodlagos URL', type: 'text' },
    ],
    'other-programs': [
        { key: 'title', label: 'Cím', type: 'text' },
        { key: 'description', label: 'Leírás', type: 'textarea' },
    ],
    'news': [
        { key: 'title', label: 'Cím', type: 'text' },
        { key: 'count', label: 'Hírek száma', type: 'number' },
    ],
    'support': [
        { key: 'title', label: 'Cím', type: 'text' },
        { key: 'description', label: 'Leírás', type: 'textarea' },
        { key: 'cta_text', label: 'Elsődleges gomb', type: 'text' },
        { key: 'cta_url', label: 'Elsődleges URL', type: 'text' },
        { key: 'cta2_text', label: 'Másodlagos gomb', type: 'text' },
        { key: 'cta2_url', label: 'Másodlagos URL', type: 'text' },
    ],
    'quote': [
        { key: 'quote_text', label: 'Idézet', type: 'textarea' },
        { key: 'citation', label: 'Szerző / Forrás', type: 'text' },
    ],
    'contact': [
        { key: 'title', label: 'Cím', type: 'text' },
        { key: 'description', label: 'Leírás', type: 'text' },
    ],
    'mission': [
        { key: 'title', label: 'Cím', type: 'text' },
        { key: 'description', label: 'Leírás', type: 'textarea' },
    ],
    'programs': [
        { key: 'title', label: 'Cím', type: 'text' },
        { key: 'description', label: 'Leírás', type: 'textarea' },
    ],
    'gallery': [
        { key: 'title', label: 'Cím', type: 'text' },
        { key: 'description', label: 'Leírás', type: 'textarea' },
    ],
    'programs-list': [
        { key: 'title', label: 'Cím', type: 'text' },
        { key: 'description', label: 'Leírás', type: 'textarea' },
    ],
    'text-block': [
        { key: 'title', label: 'Cím (opcionális)', type: 'text' },
        { key: 'body', label: 'Szöveg (üres sor = új bekezdés)', type: 'textarea' },
    ],
};

const BLOCK_TYPES = {
    'hero': ['button', 'stat'],
    'intro': ['card'],
    'programs-highlight': ['feature'],
    'camp-detail': ['camp-feature'],
    'other-programs': ['prog-card'],
    'mission': ['value'],
    'page-hero': [],
    'news': [],
    'support': [],
    'quote': [],
    'contact': [],
    'programs': ['program-card'],
    'gallery': ['gallery-image'],
    'programs-list': [],
};

const BLOCK_LABELS = {
    'button': 'Gomb',
    'stat': 'Statisztika',
    'card': 'Kártya',
    'feature': 'Funkció',
    'camp-feature': 'Tábor funkció',
    'prog-card': 'Program kártya',
    'value': 'Érték',
    'program-card': 'Program kártya',
    'gallery-image': 'Kép',
};

const BLOCK_FIELDS = {
    'button': [
        { key: 'text', label: 'Szöveg', type: 'text' },
        { key: 'url', label: 'URL', type: 'text' },
        { key: 'variant', label: 'Típus', type: 'select', options: [
            { value: 'primary', label: 'Kék (primary)' },
            { value: 'orange', label: 'Narancs' },
            { value: 'outline', label: 'Körvonal' },
        ]},
    ],
    'stat': [
        { key: 'number', label: 'Szám', type: 'number' },
        { key: 'label', label: 'Felirat', type: 'text' },
        { key: 'color', label: 'Szín', type: 'select', options: [
            { value: 'blue', label: 'Kék' },
            { value: 'orange', label: 'Narancs' },
            { value: 'green', label: 'Zöld' },
        ]},
    ],
    'card': [
        { key: 'title', label: 'Cím', type: 'text' },
        { key: 'text', label: 'Leírás', type: 'textarea' },
        { key: 'color', label: 'Szín', type: 'select', options: [
            { value: 'blue', label: 'Kék' }, { value: 'orange', label: 'Narancs' },
            { value: 'green', label: 'Zöld' }, { value: 'purple', label: 'Lila' },
            { value: 'pink', label: 'Rózsaszín' }, { value: 'yellow', label: 'Sárga' },
        ]},
        { key: 'icon_svg', label: 'SVG ikon', type: 'textarea' },
    ],
    'feature': [
        { key: 'text', label: 'Szöveg', type: 'text' },
        { key: 'color', label: 'Szín', type: 'select', options: [
            { value: 'green', label: 'Zöld' }, { value: 'blue', label: 'Kék' },
            { value: 'orange', label: 'Narancs' }, { value: 'purple', label: 'Lila' },
        ]},
    ],
    'camp-feature': [
        { key: 'title', label: 'Cím', type: 'text' },
        { key: 'subtitle', label: 'Alcím', type: 'text' },
        { key: 'color', label: 'Szín', type: 'select', options: [
            { value: 'green', label: 'Zöld' }, { value: 'blue', label: 'Kék' },
            { value: 'orange', label: 'Narancs' }, { value: 'purple', label: 'Lila' },
        ]},
        { key: 'icon_svg', label: 'SVG ikon', type: 'textarea' },
    ],
    'prog-card': [
        { key: 'title', label: 'Cím', type: 'text' },
        { key: 'text', label: 'Leírás', type: 'textarea' },
        { key: 'color', label: 'Szín', type: 'select', options: [
            { value: 'blue', label: 'Kék' }, { value: 'orange', label: 'Narancs' },
            { value: 'purple', label: 'Lila' }, { value: 'pink', label: 'Rózsaszín' },
        ]},
        { key: 'icon_svg', label: 'SVG ikon', type: 'textarea' },
        { key: 'details', label: 'Részletek (soronként)', type: 'textarea', hint: 'Minden sor egy listaelem' },
    ],
    'value': [
        { key: 'title', label: 'Cím', type: 'text' },
        { key: 'text', label: 'Leírás', type: 'text' },
        { key: 'color', label: 'Szín', type: 'select', options: [
            { value: 'blue', label: 'Kék' }, { value: 'orange', label: 'Narancs' },
            { value: 'green', label: 'Zöld' }, { value: 'purple', label: 'Lila' },
        ]},
    ],
    'program-card': [
        { key: 'title', label: 'Cím', type: 'text' },
        { key: 'text', label: 'Leírás', type: 'textarea' },
        { key: 'link_text', label: 'Link szöveg', type: 'text' },
        { key: 'link_url', label: 'Link URL', type: 'text' },
        { key: 'color', label: 'Szín', type: 'select', options: [
            { value: 'green', label: 'Zöld' }, { value: 'orange', label: 'Narancs' },
            { value: 'purple', label: 'Lila' },
        ]},
        { key: 'is_featured', label: 'Kiemelt', type: 'checkbox' },
    ],
    'gallery-image': [
        { key: 'url', label: 'Kép', type: 'image-upload' },
        { key: 'caption', label: 'Felirat (opcionális)', type: 'text' },
    ],
};

// === Inicializálás ===
requireLoginPage().then(async () => {
    const params = new URLSearchParams(window.location.search);
    currentPageId = params.get('pageId');
    if (!currentPageId) { window.location.href = 'pages.html'; return; }
    await loadPageData();
});

async function loadPageData() {
    try {
        const page = await api.get('/admin/pages/' + currentPageId);
        document.getElementById('pageTitle').textContent = page.title + ' · Oldalépítő';
        document.getElementById('pageName').value = page.title;
        document.getElementById('pageMeta').value = page.meta_description || '';
        document.getElementById('pagePublished').checked = !!page.is_published;
        currentSections = page.sections || [];
        renderSectionList();
    } catch (ex) { alert('Hiba: ' + ex.message); }
}

// === Szekció lista ===
function renderSectionList() {
    const list = document.getElementById('sectionList');
    list.innerHTML = currentSections.map((s, i) => `
        <div class="section-item ${s.id == activeSectionId ? 'active' : ''}"
             draggable="true" data-id="${s.id}" data-order="${i}"
             onclick="selectSection(${s.id})">
            <span class="drag-handle">☰</span>
            <div style="flex:1;">
                <div>${getSectionLabel(s)}</div>
                <div class="section-type">${SECTION_LABELS[s.section_type] || s.section_type}</div>
            </div>
            <button class="btn btn-sm btn-danger btn-icon" onclick="event.stopPropagation();deleteSection(${s.id})" title="Törlés">×</button>
        </div>
    `).join('');
    initDragDrop();
}

function getSectionLabel(s) {
    if (s.settings && s.settings.tag) return s.settings.tag;
    if (s.settings && s.settings.title) {
        const t = s.settings.title.replace(/\{\{rainbow:([^}]+)\}\}/g, '$1');
        return t.substring(0, 30);
    }
    return SECTION_LABELS[s.section_type] || s.section_type;
}

// === Drag & Drop ===
function initDragDrop() {
    const items = document.querySelectorAll('.section-item[draggable]');
    items.forEach(item => {
        item.addEventListener('dragstart', (e) => {
            e.dataTransfer.setData('text/plain', item.dataset.id);
            item.style.opacity = '0.5';
        });
        item.addEventListener('dragend', () => { item.style.opacity = '1'; });
        item.addEventListener('dragover', (e) => { e.preventDefault(); item.style.borderColor = 'var(--c-primary)'; });
        item.addEventListener('dragleave', () => { item.style.borderColor = ''; });
        item.addEventListener('drop', async (e) => {
            e.preventDefault();
            item.style.borderColor = '';
            const draggedId = e.dataTransfer.getData('text/plain');
            const targetId = item.dataset.id;
            if (draggedId == targetId) return;
            const ids = currentSections.map(s => s.id);
            const fromIdx = ids.indexOf(parseInt(draggedId));
            const toIdx = ids.indexOf(parseInt(targetId));
            if (fromIdx < 0 || toIdx < 0) return;
            const [moved] = currentSections.splice(fromIdx, 1);
            currentSections.splice(toIdx, 0, moved);
            renderSectionList();
            try {
                await api.put('/admin/reorder', { sections: currentSections.map(s => s.id) });
            } catch (ex) { console.error(ex); }
        });
    });
}

// === Szekció kiválasztás ===
function selectSection(id) {
    activeSectionId = id;
    renderSectionList();
    const section = currentSections.find(s => s.id == id);
    if (!section) return;
    renderEditor(section);
}

function renderEditor(section) {
    const editor = document.getElementById('sectionEditor');
    const content = document.getElementById('editorContent');
    editor.style.display = 'block';

    const fields = SECTION_FIELDS[section.section_type] || [];
    const blocks = BLOCK_TYPES[section.section_type] || [];

    let html = `<h3 style="margin-bottom:20px;">${SECTION_LABELS[section.section_type] || section.section_type} szerkesztése</h3>`;

    // Szekció mezők
    html += '<h4 style="margin-bottom:12px;font-size:0.9rem;color:var(--c-text-l);">Szekció beállítások</h4>';
    fields.forEach(f => {
        if (f.key === '_variant') {
            html += `<div class="form-group"><label>${f.label}</label><select id="sf_${f.key}">`;
            f.options.forEach(o => {
                const sel = section.section_variant === o.value ? 'selected' : '';
                html += `<option value="${o.value}" ${sel}>${o.label}</option>`;
            });
            html += '</select></div>';
        } else if (f.type === 'image-upload') {
            const val = (section.settings && section.settings[f.key]) || '';
            const staticBase = window.STATIC_BASE || '/mintatobbilay/public';
            const previewUrl = val ? (val.startsWith('http') ? val : staticBase + val) : '';
            html += `<div class="form-group">
                <label>${f.label}</label>
                <input type="hidden" id="sf_${f.key}" value="${esc(String(val))}">
                <div id="sf_preview_${f.key}" style="margin-bottom:8px;">
                    ${previewUrl ? `<img src="${previewUrl}" style="max-width:100%;max-height:140px;border-radius:8px;display:block;border:1px solid var(--c-border);">` : ''}
                </div>
                <label class="image-upload-btn" style="display:inline-flex;align-items:center;gap:8px;padding:8px 14px;border:2px dashed var(--c-border);border-radius:8px;cursor:pointer;font-size:0.82rem;font-weight:700;color:var(--c-text-l);background:#fafafa;">
                    📷 Kép kiválasztása
                    <input type="file" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none;"
                        onchange="uploadSectionImage(event,'${f.key}')">
                </label>
                ${val ? `<button class="btn btn-sm btn-danger" style="margin-left:8px;" onclick="removeSectionImage('${f.key}')">Eltávolítás</button>` : ''}
                <div id="sf_upload_status_${f.key}" style="font-size:0.78rem;margin-top:6px;"></div>
            </div>`;
        } else {
            const val = (section.settings && section.settings[f.key]) || '';
            if (f.type === 'textarea') {
                html += `<div class="form-group"><label>${f.label}</label><textarea id="sf_${f.key}">${esc(String(val))}</textarea></div>`;
            } else if (f.type === 'number') {
                html += `<div class="form-group"><label>${f.label}</label><input type="number" id="sf_${f.key}" value="${esc(String(val))}"></div>`;
            } else {
                html += `<div class="form-group"><label>${f.label}</label><input type="text" id="sf_${f.key}" value="${esc(String(val))}"></div>`;
            }
        }
    });

    // Mentés gomb
    html += '<button class="btn btn-primary" onclick="saveSection(' + section.id + ')" style="margin-bottom:24px;">Szekció mentése</button>';

    // Blokkok
    if (blocks.length > 0) {
        html += '<h4 style="margin:24px 0 12px;font-size:0.9rem;color:var(--c-text-l);">Blokkok</h4>';
        html += '<div id="blocksList">';
        (section.blocks || []).forEach((block, i) => {
            html += renderBlockItem(block, i);
        });
        html += '</div>';
        html += `<div style="margin-top:12px;display:flex;gap:8px;">`;
        blocks.forEach(bt => {
            html += `<button class="btn btn-sm btn-outline" onclick="addBlock(${section.id},'${bt}')">+ ${BLOCK_LABELS[bt] || bt}</button>`;
        });
        html += '</div>';
    }

    content.innerHTML = html;
}

function renderBlockItem(block, index) {
    const fields = BLOCK_FIELDS[block.block_type] || [];
    let html = `<div class="block-item" data-block-id="${block.id}">
        <div class="block-header">
            <strong>${BLOCK_LABELS[block.block_type] || block.block_type} #${index + 1}</strong>
            <div style="display:flex;gap:6px;">
                <button class="btn btn-sm btn-primary" onclick="saveBlock(${block.id})">Mentés</button>
                <button class="btn btn-sm btn-danger btn-icon" onclick="deleteBlock(${block.id})">×</button>
            </div>
        </div>`;
    fields.forEach(f => {
        const val = (block.content && block.content[f.key]);
        const valStr = Array.isArray(val) ? val.join('\n') : String(val || '');
        if (f.type === 'textarea') {
            html += `<div class="form-group"><label>${f.label}</label><textarea id="bf_${block.id}_${f.key}" rows="${f.key === 'details' ? 4 : 2}">${esc(valStr)}</textarea></div>`;
        } else if (f.type === 'select') {
            html += `<div class="form-group"><label>${f.label}</label><select id="bf_${block.id}_${f.key}">`;
            f.options.forEach(o => {
                const sel = val === o.value ? 'selected' : '';
                html += `<option value="${o.value}" ${sel}>${o.label}</option>`;
            });
            html += '</select></div>';
        } else if (f.type === 'checkbox') {
            html += `<label style="display:flex;align-items:center;gap:8px;font-size:0.85rem;font-weight:700;cursor:pointer;margin-bottom:8px;">
                <input type="checkbox" id="bf_${block.id}_${f.key}" ${val ? 'checked' : ''}> ${f.label}</label>`;
        } else if (f.type === 'image-upload') {
            const previewUrl = valStr ? '/mintatobbilay/public' + valStr : '';
            html += `<div class="form-group">
                <label>${f.label}</label>
                <input type="hidden" id="bf_${block.id}_${f.key}" value="${esc(valStr)}">
                ${previewUrl ? `<img src="${previewUrl}" style="max-width:100%;max-height:120px;border-radius:6px;margin-bottom:6px;display:block;">` : ''}
                <input type="file" accept="image/jpeg,image/png,image/gif,image/webp"
                    style="font-size:0.8rem;"
                    onchange="uploadGalleryImage(event,${block.id},'${f.key}')">
                <div id="upload-status-${block.id}" style="font-size:0.78rem;margin-top:4px;"></div>
            </div>`;
        } else {
            html += `<div class="form-group"><label>${f.label}</label><input type="${f.type}" id="bf_${block.id}_${f.key}" value="${esc(valStr)}"></div>`;
        }
    });
    html += '</div>';
    return html;
}

// === Mentés műveletek ===
async function savePage() {
    try {
        await api.put('/admin/pages/' + currentPageId, {
            title: document.getElementById('pageName').value,
            meta_description: document.getElementById('pageMeta').value,
            is_published: document.getElementById('pagePublished').checked ? 1 : 0,
        });
        alert('Oldal elmentve!');
    } catch (ex) { alert('Hiba: ' + ex.message); }
}

async function saveSection(sectionId) {
    const section = currentSections.find(s => s.id == sectionId);
    if (!section) return;
    const fields = SECTION_FIELDS[section.section_type] || [];
    const settings = { ...section.settings };
    fields.forEach(f => {
        if (f.key === '_variant') return;
        const el = document.getElementById('sf_' + f.key);
        if (el) settings[f.key] = el.value;
    });
    // Variáns
    const variantEl = document.getElementById('sf__variant');
    try {
        await api.put('/admin/sections/' + sectionId, { settings, section_variant: variantEl ? variantEl.value : section.section_variant });
        section.settings = settings;
        alert('Szekció elmentve!');
    } catch (ex) { alert('Hiba: ' + ex.message); }
}

function toggleSectionPicker() {
    const picker = document.getElementById('sectionPicker');
    if (picker.style.display === 'none') {
        picker.innerHTML = Object.keys(SECTION_LABELS).map(type => {
            const meta = SECTION_META[type] || { icon: '📦', color: '#f5f5f7' };
            return `<div class="section-picker-card" onclick="pickSection('${type}')">
                <div class="section-picker-icon" style="background:${meta.color}">${meta.icon}</div>
                <span>${SECTION_LABELS[type]}</span>
            </div>`;
        }).join('');
        picker.style.display = 'grid';
    } else {
        picker.style.display = 'none';
    }
}

async function pickSection(type) {
    document.getElementById('sectionPicker').style.display = 'none';
    try {
        const result = await api.post('/admin/sections', {
            page_id: parseInt(currentPageId),
            section_type: type,
            section_order: currentSections.length,
            settings: {},
        });
        currentSections.push({
            id: result.id,
            section_type: type,
            section_variant: null,
            settings: {},
            blocks: [],
        });
        renderSectionList();
        selectSection(result.id);
    } catch (ex) { alert('Hiba: ' + ex.message); }
}

async function deleteSection(id) {
    if (!confirm('Biztosan törli a szekciót?')) return;
    try {
        await api.delete('/admin/sections/' + id);
        currentSections = currentSections.filter(s => s.id != id);
        if (activeSectionId == id) {
            activeSectionId = null;
            document.getElementById('sectionEditor').style.display = 'none';
        }
        renderSectionList();
    } catch (ex) { alert('Hiba: ' + ex.message); }
}

async function addBlock(sectionId, blockType) {
    try {
        const result = await api.post('/admin/blocks', {
            section_id: sectionId,
            block_type: blockType,
            content: {},
        });
        const section = currentSections.find(s => s.id == sectionId);
        if (section) {
            if (!section.blocks) section.blocks = [];
            section.blocks.push({ id: result.id, block_type: blockType, content: {} });
            renderEditor(section);
        }
    } catch (ex) { alert('Hiba: ' + ex.message); }
}

async function saveBlock(blockId) {
    const section = currentSections.find(s => s.blocks && s.blocks.some(b => b.id == blockId));
    if (!section) return;
    const block = section.blocks.find(b => b.id == blockId);
    if (!block) return;
    const fields = BLOCK_FIELDS[block.block_type] || [];
    const content = { ...block.content };
    fields.forEach(f => {
        const el = document.getElementById('bf_' + blockId + '_' + f.key);
        if (!el) return;
        if (f.type === 'checkbox') {
            content[f.key] = el.checked;
        } else if (f.type === 'number') {
            content[f.key] = parseInt(el.value) || 0;
        } else if (f.key === 'details') {
            content[f.key] = el.value.split('\n').map(s => s.trim()).filter(Boolean);
        } else {
            content[f.key] = el.value;
        }
    });
    try {
        await api.put('/admin/blocks/' + blockId, { content });
        block.content = content;
        alert('Blokk elmentve!');
    } catch (ex) { alert('Hiba: ' + ex.message); }
}

async function deleteBlock(blockId) {
    if (!confirm('Biztosan törli a blokkot?')) return;
    try {
        await api.delete('/admin/blocks/' + blockId);
        const section = currentSections.find(s => s.blocks);
        if (section) {
            section.blocks = section.blocks.filter(b => b.id != blockId);
            renderEditor(section);
        }
    } catch (ex) { alert('Hiba: ' + ex.message); }
}

async function uploadGalleryImage(event, blockId, fieldKey) {
    const file = event.target.files[0];
    if (!file) return;
    const status = document.getElementById('upload-status-' + blockId);
    status.textContent = 'Feltöltés...';
    status.style.color = '#6b7280';
    try {
        const fd = new FormData();
        fd.append('image', file);
        const res = await api.upload('/admin/upload', fd);
        const hiddenInput = document.getElementById('bf_' + blockId + '_' + fieldKey);
        hiddenInput.value = res.url;
        status.textContent = 'Kép feltöltve! Kattints a Mentés gombra.';
        status.style.color = '#16a34a';
        // Preview frissítése
        const existing = hiddenInput.previousElementSibling;
        if (existing && existing.tagName === 'IMG') {
            existing.src = '/mintatobbilay/public' + res.url;
        } else {
            const img = document.createElement('img');
            img.src = '/mintatobbilay/public' + res.url;
            img.style.cssText = 'max-width:100%;max-height:120px;border-radius:6px;margin-bottom:6px;display:block;';
            hiddenInput.insertAdjacentElement('afterend', img);
        }
    } catch (ex) {
        status.textContent = 'Hiba: ' + ex.message;
        status.style.color = '#dc2626';
    }
}

async function uploadSectionImage(event, fieldKey) {
    const file = event.target.files[0];
    if (!file) return;
    const status = document.getElementById('sf_upload_status_' + fieldKey);
    status.textContent = 'Feltöltés...';
    status.style.color = '#6b7280';
    try {
        const fd = new FormData();
        fd.append('image', file);
        const res = await api.upload('/admin/upload', fd);
        const hidden = document.getElementById('sf_' + fieldKey);
        hidden.value = res.url;
        const staticBase = window.STATIC_BASE || '/mintatobbilay/public';
        const previewUrl = res.url.startsWith('http') ? res.url : staticBase + res.url;
        const previewDiv = document.getElementById('sf_preview_' + fieldKey);
        previewDiv.innerHTML = `<img src="${previewUrl}" style="max-width:100%;max-height:140px;border-radius:8px;display:block;border:1px solid var(--c-border);">`;
        status.textContent = '✓ Kép feltöltve! Kattints a Szekció mentése gombra.';
        status.style.color = '#16a34a';
    } catch (ex) {
        status.textContent = 'Hiba: ' + ex.message;
        status.style.color = '#dc2626';
    }
}

function removeSectionImage(fieldKey) {
    const hidden = document.getElementById('sf_' + fieldKey);
    if (hidden) hidden.value = '';
    const previewDiv = document.getElementById('sf_preview_' + fieldKey);
    if (previewDiv) previewDiv.innerHTML = '';
    const status = document.getElementById('sf_upload_status_' + fieldKey);
    if (status) { status.textContent = 'Kép eltávolítva. Mentsd el a szekciót.'; status.style.color = '#6b7280'; }
}

function esc(s) { return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }
