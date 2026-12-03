'use strict';
document.querySelectorAll('[data-maintenance-form]').forEach(form => {
 const stage=form.querySelector('[name="stage"]');
 const performed=form.querySelector('[name="performed_on"]');
 const scheduled=form.querySelector('[name="scheduled_on"]');
 const result=form.querySelector('[name="result"]');
 const update=()=>{
  const completed=stage.value==='Realizado';
  performed.required=completed;result.required=completed;scheduled.required=!completed;
  form.querySelector('[data-field="performed_on"]').hidden=!completed;
  if(!completed)performed.value='';
 };
 stage.addEventListener('change',update);update();
});
document.querySelectorAll('[data-print]').forEach(button => button.addEventListener('click', () => window.print()));
document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => {
  if (!window.confirm(form.dataset.confirm)) event.preventDefault();
}));
// Evita envíos dobles con doble clic; el servidor sigue validando cada solicitud.
document.querySelectorAll('form[method="post"]').forEach(form => form.addEventListener('submit', event => {
  if (event.defaultPrevented) return;
  const button = form.querySelector('button[type="submit"],button:not([type])');
  if (button) {button.disabled = true; window.setTimeout(() => {button.disabled = false;}, 5000);}
}));
