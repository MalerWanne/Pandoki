(() => {
  try {
    if (window.parent !== window && window.parent.location.origin === location.origin) {
      document.body.classList.add('mod-embedded');
    }
  } catch { /* Do not alter the full-page mode when embedded cross-origin. */ }
})();
