(() => {
  const dialog = document.querySelector('#homeBookingDialog');
  const openButton = document.querySelector('[data-open-booking-search]');
  if (dialog && openButton) {
    openButton.innerHTML = 'Learn More <span aria-hidden="true">→</span>';
    openButton.removeAttribute('data-open-booking-search');
    openButton.addEventListener('click', () => document.querySelector('#aboutDialog')?.showModal());
    dialog.addEventListener('click', (event) => {
      if (event.target === dialog) dialog.close();
    });
  }

  const tutorialButton = document.querySelector('[data-open-tutorial]');
  if (tutorialButton) tutorialButton.innerHTML = '<span aria-hidden="true">●</span> See how it works';

  document.querySelectorAll('[data-open-page-dialog]').forEach((button) => {
    button.addEventListener('click', () => {
      document.querySelector('.mobile-nav')?.removeAttribute('open');
      document.getElementById(button.dataset.openPageDialog)?.showModal();
    });
  });
  document.querySelectorAll('[data-close-page-dialog]').forEach((button) => {
    button.addEventListener('click', () => button.closest('dialog')?.close());
  });
  document.querySelectorAll('.home-info-dialog').forEach((infoDialog) => {
    infoDialog.addEventListener('click', (event) => {
      if (event.target === infoDialog) infoDialog.close();
    });
  });

  const linkedDialog = document.getElementById(window.location.hash.slice(1));
  if (linkedDialog instanceof HTMLDialogElement && !linkedDialog.open) linkedDialog.showModal();
})();
