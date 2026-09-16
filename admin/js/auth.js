// Auth kezelés
let currentUser = null;
const SESSION_LIFETIME_MS = 2 * 60 * 60 * 1000; // 2 óra — egyezik a szerver SESSION_LIFETIME-mal
const SESSION_WARN_BEFORE_MS = 15 * 60 * 1000;   // 15 perccel lejárat előtt figyelmeztet

async function checkAuth() {
    try {
        const data = await api.get('/admin/me');
        if (data.authenticated) {
            currentUser = data;
            if (data.csrf_token) setCsrfToken(data.csrf_token);
            return true;
        }
        return false;
    } catch {
        return false;
    }
}

function initSessionWarning() {
    // Session lejárat figyelmeztetés
    let warnTimer = setTimeout(showSessionWarning, SESSION_LIFETIME_MS - SESSION_WARN_BEFORE_MS);
    let expireTimer = setTimeout(() => { window.location.href = 'index.html?session-expired=1'; }, SESSION_LIFETIME_MS);

    function resetTimers() {
        clearTimeout(warnTimer);
        clearTimeout(expireTimer);
        const modal = document.getElementById('sessionWarnModal');
        if (modal) modal.style.display = 'none';
        warnTimer  = setTimeout(showSessionWarning, SESSION_LIFETIME_MS - SESSION_WARN_BEFORE_MS);
        expireTimer = setTimeout(() => { window.location.href = 'index.html?session-expired=1'; }, SESSION_LIFETIME_MS);
    }

    function showSessionWarning() {
        if (!document.getElementById('sessionWarnModal')) {
            const modal = document.createElement('div');
            modal.id = 'sessionWarnModal';
            modal.innerHTML = `
                <div class="swm-backdrop"></div>
                <div class="swm-box">
                    <div class="swm-icon">⏱</div>
                    <h3>A munkamenet hamarosan lejár</h3>
                    <p>15 perc múlva automatikusan kijelentkeztünk. Folytatod a munkát?</p>
                    <div class="swm-actions">
                        <button class="btn btn-primary" id="swmExtend">Igen, folytatom</button>
                        <button class="btn btn-outline" id="swmLogout">Kijelentkezés</button>
                    </div>
                </div>`;
            document.body.appendChild(modal);
            document.getElementById('swmExtend').addEventListener('click', async () => {
                try { await api.get('/admin/me'); } catch {}
                resetTimers();
            });
            document.getElementById('swmLogout').addEventListener('click', () => logout());
        }
        document.getElementById('sessionWarnModal').style.display = 'flex';
    }

    // Aktivitás esetén is reseteljük (de csak ha a modal nincs nyitva)
    ['click', 'keydown'].forEach(ev => {
        document.addEventListener(ev, () => {
            if (!document.getElementById('sessionWarnModal') || document.getElementById('sessionWarnModal').style.display === 'none') {
                // csak csendes reset — ne küldjünk új API hívást minden kattintásra
            }
        }, { passive: true });
    });
}

async function requireLoginPage() {
    const ok = await checkAuth();
    if (!ok) {
        window.location.href = 'index.html';
        return false;
    }
    renderSidebar();
    // Session heartbeat: 5 percenként ellenőrzi, hogy a session még él-e
    setInterval(async () => {
        try {
            const data = await api.get('/admin/me');
            if (!data.authenticated) window.location.href = 'index.html?session-expired=1';
            if (data.csrf_token) setCsrfToken(data.csrf_token);
        } catch { /* hálózati hiba — nem lép ki */ }
    }, 5 * 60 * 1000);
    initSessionWarning();
    return true;
}

function getCurrentRole() {
    return currentUser?.role || 'editor';
}

function isAdmin() {
    return getCurrentRole() === 'admin';
}

function logout() {
    api.post('/admin/logout', {}).then(() => {
        window.location.href = 'index.html';
    });
}
