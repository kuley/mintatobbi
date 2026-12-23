import DOMPurify from 'dompurify';

// Szerkesztői / DOCX eredetű HTML megtisztítása megjelenítés előtt (stored XSS ellen).
// Csak böngészőben fut; szerveroldali (prerender) híváskor üres stringet ad vissza.
let hooked = false;

export function sanitizeHtml(html) {
  if (typeof window === 'undefined' || !html) return '';
  if (!hooked) {
    // Új lapon nyíló linkek: noopener noreferrer kényszerítése
    DOMPurify.addHook('afterSanitizeAttributes', (node) => {
      if (node.tagName === 'A' && node.getAttribute('target') === '_blank') {
        node.setAttribute('rel', 'noopener noreferrer');
      }
    });
    hooked = true;
  }
  return DOMPurify.sanitize(String(html), {
    FORBID_TAGS: ['iframe', 'object', 'embed', 'form', 'input', 'button', 'style', 'link', 'meta', 'base'],
    FORBID_ATTR: ['srcdoc', 'formaction'],
    ADD_ATTR: ['target'],
  });
}
