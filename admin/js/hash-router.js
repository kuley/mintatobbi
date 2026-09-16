// Hash-alapú routing helper
// Használat:
//   HashRouter.on('new', () => openEditor())
//   HashRouter.on('edit/:id', (params) => openEditor(params.id))
//   HashRouter.navigate('#new')
//   HashRouter.navigate('#edit/42')
//   HashRouter.clear()  — visszaáll az alap URL-re (#)

const HashRouter = (() => {
    const routes = [];

    function parseHash() {
        return window.location.hash.replace(/^#\/?/, '') || '';
    }

    function match(pattern, path) {
        const patternParts = pattern.split('/');
        const pathParts = path.split('/');
        if (patternParts.length !== pathParts.length) return null;
        const params = {};
        for (let i = 0; i < patternParts.length; i++) {
            if (patternParts[i].startsWith(':')) {
                params[patternParts[i].slice(1)] = decodeURIComponent(pathParts[i]);
            } else if (patternParts[i] !== pathParts[i]) {
                return null;
            }
        }
        return params;
    }

    function dispatch() {
        const path = parseHash();
        for (const { pattern, handler } of routes) {
            const params = match(pattern, path);
            if (params !== null) {
                handler(params);
                return;
            }
        }
    }

    window.addEventListener('hashchange', dispatch);

    return {
        on(pattern, handler) {
            routes.push({ pattern, handler });
        },
        dispatch,
        navigate(hash) {
            window.location.hash = hash;
        },
        clear() {
            history.replaceState(null, '', window.location.pathname + window.location.search);
        },
        current() {
            return parseHash();
        },
        // Regisztrál egy függvényt, amit üres hash esetén (vissza gomb / hash törlés) hív meg
        onClose(handler) {
            routes.push({ pattern: '', handler });
        }
    };
})();
