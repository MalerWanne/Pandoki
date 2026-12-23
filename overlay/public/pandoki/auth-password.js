(() => {
  'use strict';
  for(const button of document.querySelectorAll('[data-password-toggle]')){
    const field=document.getElementById(button.dataset.passwordToggle);
    if(!field)continue;
    button.addEventListener('click',()=>{
      const visible=field.type==='password';
      field.type=visible?'text':'password';
      button.textContent=visible?'Verbergen':'Anzeigen';
      button.setAttribute('aria-pressed',String(visible));
      button.setAttribute('aria-label',visible?'Passwort verbergen':'Passwort anzeigen');
    });
  }
})();
