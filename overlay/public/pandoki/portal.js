(() => {
  'use strict';
  const canvas = document.getElementById('pandoki-game');
  if (!canvas) return;
  const guide = document.getElementById('guide');
  const copy = document.getElementById('guide-text');
  const next = document.getElementById('guide-next');
  const steps = [
    'Willkommen auf der Bambuslichtung! Klicke auf einen freien Weg, um deinen Panda zu bewegen.',
    'Öffne die Karte unten links. Wähle einen Fundort, um dorthin zu laufen und Münzen zu sammeln.',
    'Mit Emotes kannst du die anderen Pandas begrüßen. Viel Spaß beim Erkunden!'
  ];
  let step = 0;
  const seenKey = 'pandoki-intro-v4-' + canvas.dataset.userId;
  function showGuide() {
    guide.hidden = false;
    copy.textContent = steps[step];
    next.textContent = step === steps.length - 1 ? 'Los geht’s!' : 'Weiter ▶';
  }
  function finish() {
    guide.hidden = true;
    try { sessionStorage.setItem(seenKey, '1'); } catch (_) {}
  }
  document.getElementById('guide-dismiss').addEventListener('click', finish);
  next.addEventListener('click', () => { if (step < steps.length - 1) { step++; showGuide(); } else finish(); });
  document.getElementById('guide-open').addEventListener('click', () => { step = 0; showGuide(); next.focus(); });
  for (const button of document.querySelectorAll('[data-open-dialog]')) {
    button.addEventListener('click', () => {
      const dialog = document.getElementById(button.dataset.openDialog);
      if (dialog && !dialog.open) dialog.showModal();
    });
  }
  for (const dialog of document.querySelectorAll('.game-dialog')) {
    dialog.querySelector('[data-close-dialog]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
      if (event.target === dialog) {
        const rect = dialog.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) dialog.close();
      }
      if (event.target.closest('[data-site], [data-emote]')) dialog.close();
    });
  }
  try { if (!sessionStorage.getItem(seenKey)) showGuide(); } catch (_) { showGuide(); }
})();
