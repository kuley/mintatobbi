// Mobil hamburger gomb és overlay inicializálás
function initMobileMenu() {
    if (document.getElementById('mobileMenuBtn')) return;

    const sidebar = document.querySelector('.admin-sidebar');
    if (!sidebar) return;

    const btn = document.createElement('button');
    btn.id = 'mobileMenuBtn';
    btn.className = 'mobile-menu-btn';
    btn.setAttribute('aria-label', 'Menü megnyitása');
    btn.innerHTML = '<span></span><span></span><span></span>';
    document.body.appendChild(btn);

    const overlay = document.createElement('div');
    overlay.id = 'mobileOverlay';
    overlay.className = 'mobile-overlay';
    document.body.appendChild(overlay);

    function isMobile() { return window.innerWidth <= 768; }

    function updateBtnVisibility() {
        btn.style.display = isMobile() ? 'flex' : 'none';
    }

    function openMenu() {
        sidebar.classList.add('open');
        btn.classList.add('active');
        overlay.classList.add('active');
        btn.setAttribute('aria-label', 'Menü bezárása');
    }

    function closeMenu() {
        sidebar.classList.remove('open');
        btn.classList.remove('active');
        overlay.classList.remove('active');
        btn.setAttribute('aria-label', 'Menü megnyitása');
    }

    btn.addEventListener('click', () => {
        sidebar.classList.contains('open') ? closeMenu() : openMenu();
    });

    overlay.addEventListener('click', closeMenu);

    document.addEventListener('click', (e) => {
        if (e.target.closest('.admin-nav a') && isMobile()) closeMenu();
    });

    window.addEventListener('resize', () => {
        updateBtnVisibility();
        if (!isMobile()) closeMenu();
    });

    updateBtnVisibility();
}

// Sidebar collapse állapot (localStorage)
const SB_KEY = 'admin_sb_collapsed';

function isSbCollapsed() {
    return localStorage.getItem(SB_KEY) === '1';
}

function applySbCollapse(collapsed) {
    const sidebar = document.querySelector('.admin-sidebar');
    if (!sidebar) return;
    sidebar.classList.toggle('collapsed', collapsed);
    const btn = document.getElementById('sbToggleBtn');
    if (btn) {
        btn.setAttribute('aria-label', collapsed ? 'Menü kinyitása' : 'Menü bezárása');
        btn.innerHTML = collapsed ? _iconExpand() : _iconCollapse();
    }
}

function toggleSidebar() {
    const collapsed = !isSbCollapsed();
    localStorage.setItem(SB_KEY, collapsed ? '1' : '0');
    applySbCollapse(collapsed);
}

function _iconCollapse() {
    return `<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M10 3L5 8l5 5"/></svg>`;
}
function _iconExpand() {
    return `<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 3l5 5-5 5"/></svg>`;
}

// Közös sidebar renderelés — role-alapú megjelenítés
function renderSidebar() {
    const role = getCurrentRole();
    const currentPage = window.location.pathname.split('/').pop()
        || window.location.pathname.split('/').slice(-2, -1)[0];

    const allLinks = [
        { href: 'dashboard.html', label: 'Vezérlőpult', icon: `<svg viewBox="0 0 20 20" fill="currentColor"><path d="M2 10a8 8 0 1116 0A8 8 0 012 10zm8-5a1 1 0 00-1 1v4H6a1 1 0 000 2h3a1 1 0 001-1V6a1 1 0 00-1-1z"/></svg>`, role: null },
        { href: 'news.html',      label: 'Hírek',        icon: `<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M2 5a2 2 0 012-2h8a2 2 0 012 2v10a2 2 0 002 2H4a2 2 0 01-2-2V5zm3 1h6v4H5V6zm6 6H5v2h6v-2z" clip-rule="evenodd"/><path d="M15 7h1a2 2 0 012 2v5.5a1.5 1.5 0 01-3 0V7z"/></svg>`, role: null },
        { href: 'gallery.html',   label: 'Galéria',      icon: `<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4 3a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V5a2 2 0 00-2-2H4zm12 12H4l4-8 3 6 2-4 3 6z" clip-rule="evenodd"/></svg>`, role: null },
        { href: 'programs.html',  label: 'Programok',    icon: `<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/></svg>`, role: null },
        { href: 'reports.html',    label: 'Beszámolók',   icon: `<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z" clip-rule="evenodd"/></svg>`, role: null },
        { href: 'diary.html',     label: 'Zoli naplója', icon: `<svg viewBox="0 0 20 20" fill="currentColor"><path d="M9 4.804A7.968 7.968 0 005.5 4c-1.255 0-2.443.29-3.5.804v10A7.969 7.969 0 015.5 14c1.669 0 3.218.51 4.5 1.385A7.962 7.962 0 0114.5 14c1.255 0 2.443.29 3.5.804v-10A7.968 7.968 0 0014.5 4c-1.255 0-2.443.29-3.5.804V12a1 1 0 11-2 0V4.804z"/></svg>`, role: null },
        { href: 'newsletter.html', label: 'Hírlevél',     icon: `<svg viewBox="0 0 20 20" fill="currentColor"><path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/><path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/></svg>`, role: 'admin' },
        { href: 'settings.html',  label: 'Beállítások',  icon: `<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M11.49 3.17c-.38-1.56-2.6-1.56-2.98 0a1.532 1.532 0 01-2.286.948c-1.372-.836-2.942.734-2.106 2.106.54.886.061 2.042-.947 2.287-1.561.379-1.561 2.6 0 2.978a1.532 1.532 0 01.947 2.287c-.836 1.372.734 2.942 2.106 2.106a1.532 1.532 0 012.287.947c.379 1.561 2.6 1.561 2.978 0a1.533 1.533 0 012.287-.947c1.372.836 2.942-.734 2.106-2.106a1.533 1.533 0 01.947-2.287c1.561-.379 1.561-2.6 0-2.978a1.532 1.532 0 01-.947-2.287c.836-1.372-.734-2.942-2.106-2.106a1.532 1.532 0 01-2.287-.947zM10 13a3 3 0 100-6 3 3 0 000 6z" clip-rule="evenodd"/></svg>`, role: 'admin' },
        { href: 'pages.html',     label: 'Oldalak',      icon: `<svg viewBox="0 0 20 20" fill="currentColor"><path d="M7 3a1 1 0 000 2h6a1 1 0 100-2H7zM4 7a1 1 0 011-1h10a1 1 0 110 2H5a1 1 0 01-1-1zM2 11a2 2 0 012-2h12a2 2 0 012 2v4a2 2 0 01-2 2H4a2 2 0 01-2-2v-4z"/></svg>`, role: 'admin' },
        { href: 'nav.html',       label: 'Navigáció',    icon: `<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 5a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM3 10a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM3 15a1 1 0 011-1h6a1 1 0 110 2H4a1 1 0 01-1-1z" clip-rule="evenodd"/></svg>`, role: 'admin' },
        { href: 'users.html',     label: 'Felhasználók', icon: `<svg viewBox="0 0 20 20" fill="currentColor"><path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z"/></svg>`, role: 'admin' },
        { href: 'audit-log.html', label: 'Audit napló',  icon: `<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/></svg>`, role: 'admin' },
        { href: 'mailbox.html',   label: 'Postafiók',    icon: `<svg viewBox="0 0 20 20" fill="currentColor"><path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/><path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/></svg>`, role: 'admin' },
    ];

    const visibleLinks = allLinks.filter(l => !l.role || role === 'admin');

    const nav = document.getElementById('adminNav');
    if (!nav) return;

    nav.textContent = '';

    // Szekció: főmenü
    const mainGroup = document.createElement('div');
    mainGroup.className = 'nav-group';

    visibleLinks.filter(l => !l.role).forEach(l => {
        mainGroup.appendChild(_makeNavLink(l, currentPage));
    });
    nav.appendChild(mainGroup);

    // Szekció: admin
    const adminLinks = visibleLinks.filter(l => l.role === 'admin');
    if (adminLinks.length) {
        const sep = document.createElement('div');
        sep.className = 'nav-sep';
        sep.textContent = 'Admin';
        nav.appendChild(sep);

        const adminGroup = document.createElement('div');
        adminGroup.className = 'nav-group';
        adminLinks.forEach(l => adminGroup.appendChild(_makeNavLink(l, currentPage)));
        nav.appendChild(adminGroup);
    }

    // Kijelentkezés
    const logoutSep = document.createElement('div');
    logoutSep.className = 'nav-sep';
    nav.appendChild(logoutSep);

    // Profilom link (mindenki számára)
    const profileGroup = document.createElement('div');
    profileGroup.className = 'nav-group';
    profileGroup.appendChild(_makeNavLink({
        href: 'profile.html',
        label: 'Profilom',
        icon: `<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/></svg>`
    }, currentPage));
    nav.appendChild(profileGroup);

    const logoutGroup = document.createElement('div');
    logoutGroup.className = 'nav-group';
    const logoutEl = document.createElement('a');
    logoutEl.href = '#';
    logoutEl.className = 'nav-logout';
    logoutEl.innerHTML = `<span class="nav-icon"><svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 3a1 1 0 00-1 1v12a1 1 0 102 0V4a1 1 0 00-1-1zm10.293 9.293a1 1 0 001.414 1.414l3-3a1 1 0 000-1.414l-3-3a1 1 0 10-1.414 1.414L14.586 9H7a1 1 0 100 2h7.586l-1.293 1.293z" clip-rule="evenodd"/></svg></span><span class="nav-label">Kijelentkezés</span>`;
    logoutEl.addEventListener('click', (e) => { e.preventDefault(); logout(); });
    logoutGroup.appendChild(logoutEl);
    nav.appendChild(logoutGroup);

    // Toggle gomb a logo mellé
    const logoDiv = document.querySelector('.admin-sidebar .logo');
    if (logoDiv && !document.getElementById('sbToggleBtn')) {
        // Logo szöveg wrappelése hogy collapse-kor elrejthető legyen
        const textWrap = logoDiv.querySelector('div:not(.logo-icon)');
        if (textWrap) textWrap.classList.add('logo-text');

        const btn = document.createElement('button');
        btn.id = 'sbToggleBtn';
        btn.className = 'sb-toggle-btn';
        btn.setAttribute('aria-label', 'Menü bezárása');
        btn.innerHTML = _iconCollapse();
        btn.addEventListener('click', toggleSidebar);
        logoDiv.appendChild(btn);
    }

    // data-label hozzáadása a nav linkekhez (tooltip collapsed módban)
    document.querySelectorAll('.admin-nav a').forEach(a => {
        const label = a.querySelector('.nav-label');
        if (label) a.setAttribute('data-label', label.textContent.trim());
    });

    // Mentett állapot alkalmazása
    applySbCollapse(isSbCollapsed());

    initMobileMenu();
    _loadSidebarLogo();
}

async function _loadSidebarLogo() {
    const logoIcon = document.querySelector('.admin-sidebar .logo-icon');
    if (!logoIcon) return;
    try {
        const settings = await api.get('/admin/settings');
        const logoUrl = settings.logo_url;
        if (!logoUrl) return;
        const img = document.createElement('img');
        img.src = logoUrl;
        img.alt = 'Logó';
        img.style.cssText = 'width:36px;height:36px;object-fit:contain;border-radius:8px;display:block;';
        logoIcon.innerHTML = '';
        logoIcon.style.background = 'transparent';
        logoIcon.appendChild(img);
    } catch (_) {}
}

function _makeNavLink(l, currentPage) {
    const a = document.createElement('a');
    a.href = l.href;
    a.innerHTML = `<span class="nav-icon">${l.icon}</span><span class="nav-label">${l.label}</span>`;
    const page = currentPage.replace(/\/$/, '') || 'dashboard.html';
    if (l.href === page || l.href === page + '.html') a.classList.add('active');
    return a;
}
