/**
 * Information sur les cookies : s'affiche à la première visite, puis reste fermée 180 jours.
 */
const COOKIE_NAME = 'pv_consent';
const LIFETIME_SECONDS = 180 * 86400;

const wasClosed = () => document.cookie.split('; ').some((entry) => entry.startsWith(`${COOKIE_NAME}=`));

const rememberClosing = () => {
  const secure = window.location.protocol === 'https:' ? '; Secure' : '';
  document.cookie = `${COOKIE_NAME}=1; Max-Age=${LIFETIME_SECONDS}; Path=/; SameSite=Lax${secure}`;
};

export default function initCookieNotice(notice) {
  const button = notice.querySelector('[data-cookie-close]');
  if (!button || wasClosed()) {
    return;
  }

  button.addEventListener('click', () => {
    rememberClosing();
    notice.hidden = true;
  });
  notice.hidden = false;
}
