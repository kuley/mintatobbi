const SITE_KEY = process.env.NEXT_PUBLIC_RECAPTCHA_SITE_KEY || '';

let loadPromise = null;

export function loadRecaptcha() {
  if (typeof window === 'undefined') return Promise.resolve();
  if (window.grecaptcha?.execute) return Promise.resolve();
  if (loadPromise) return loadPromise;

  loadPromise = new Promise((resolve) => {
    const script = document.createElement('script');
    script.src = `https://www.google.com/recaptcha/api.js?render=${SITE_KEY}`;
    script.async = true;
    script.defer = true;
    script.onload = () => resolve();
    script.onerror = () => resolve();
    document.head.appendChild(script);
  });

  return loadPromise;
}

export async function getRecaptchaToken(action = 'submit') {
  await loadRecaptcha();
  return new Promise((resolve) => {
    if (!window.grecaptcha) return resolve('');
    window.grecaptcha.ready(() =>
      window.grecaptcha.execute(SITE_KEY, { action }).then(resolve).catch(() => resolve(''))
    );
  });
}
