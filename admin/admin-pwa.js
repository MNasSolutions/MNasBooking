(() => {
  let installPrompt = null;
  const button = document.createElement('button');
  button.type = 'button';
  button.className = 'secondary admin-install-button';
  button.textContent = 'Install M Nas Admin';
  button.hidden = true;
  button.addEventListener('click', async () => {
    if (!installPrompt) return;
    installPrompt.prompt();
    await installPrompt.userChoice;
    installPrompt = null;
    button.hidden = true;
  });
  document.addEventListener('DOMContentLoaded', () => {
    const actions = document.querySelector('.top-actions');
    if (actions) actions.prepend(button);
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register('/admin/admin-sw.js', { scope: '/admin/' }).catch(() => {});
    }
  });
  window.addEventListener('beforeinstallprompt', event => {
    event.preventDefault();
    installPrompt = event;
    button.hidden = false;
  });
  window.addEventListener('appinstalled', () => {
    button.hidden = true;
    installPrompt = null;
  });
})();
