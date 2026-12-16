'use strict';
const app = document.querySelector('#payment-demo');
const status = document.querySelector('#payment-status');
const error = document.querySelector('#payment-error');
const prepare = document.querySelector('#prepare-payment');
const next = document.querySelector('#new-payment');
const form = document.querySelector('#payment-form');
const submit = document.querySelector('#submit-payment');
let stripe, elements, paymentElement;
const labels = {
  none: 'Aún no has preparado un pago.',
  requires_payment_method: 'En espera de una tarjeta de prueba.',
  requires_confirmation: 'Pendiente de confirmación.',
  requires_action: 'Autenticación pendiente.',
  processing: 'Stripe aún está procesando el pago.',
  succeeded: 'Pagado · confirmado por PHP al consultar Stripe.',
  canceled: 'Este intento se canceló.',
  unverified: 'El servidor no pudo verificar el estado esperado.',
};
const openStates = ['none','requires_payment_method','requires_confirmation','requires_action'];

function showError(message) {
  error.textContent = message;
  error.hidden = !message;
}
async function request(action) {
  const response = await fetch('intent.php', {
    method: 'POST', credentials: 'same-origin', cache: 'no-store',
    headers: {'X-CSRF-Token': app.dataset.csrf},
    body: new URLSearchParams({action}),
  });
  const result = await response.json();
  if (!response.ok) throw new Error(result.error || 'No se pudo consultar el intento.');
  return result;
}
function render(state) {
  status.textContent = labels[state] || labels.unverified;
  prepare.disabled = !openStates.includes(state) || typeof window.Stripe !== 'function';
  next.hidden = !['succeeded','canceled'].includes(state);
  if (!openStates.includes(state)) form.hidden = true;
}
async function check() {
  render((await request('status')).status);
}
prepare.addEventListener('click', async () => {
  prepare.disabled = true;
  showError('');
  try {
    const result = await request('start');
    render(result.status);
    if (!result.clientSecret) return;
    if (paymentElement) paymentElement.destroy();
    stripe = window.Stripe(app.dataset.key);
    elements = stripe.elements({clientSecret: result.clientSecret});
    paymentElement = elements.create('payment');
    submit.disabled = true;
    form.hidden = false;
    paymentElement.on('ready', () => { submit.disabled = false; });
    paymentElement.on('loaderror', () => showError('Stripe.js no pudo abrir el formulario. Comprueba las claves del sandbox.'));
    paymentElement.mount('#payment-element');
    prepare.disabled = true;
  } catch (e) {
    showError(e.message);
    prepare.disabled = false;
  }
});
form.addEventListener('submit', async (event) => {
  event.preventDefault();
  if (!elements || submit.disabled) return;
  submit.disabled = true;
  showError('');
  try {
    const result = await stripe.confirmPayment({
      elements, confirmParams: {return_url: app.dataset.return}, redirect: 'if_required',
    });
    if (result.error) {
      showError(result.error.message || 'Stripe no pudo confirmar el pago.');
      const current = await request('status');
      render(current.status);
      prepare.disabled = true;
      if (!form.hidden) submit.disabled = false;
      return;
    }
    form.hidden = true;
    await check();
  } catch (e) {
    form.hidden = true;
    status.textContent = labels.unverified;
    showError('No se pudo confirmar el resultado. Pulsa Actualizar estado antes de reintentar.');
  }
});
next.addEventListener('click', async () => {
  next.disabled = true;
  showError('');
  try {
    render((await request('new')).status);
  } catch (e) { showError(e.message); }
  finally { next.disabled = false; }
});
check().then(() => {
  if (typeof window.Stripe !== 'function') showError('No se cargó Stripe.js. Revisa la conexión y recarga.');
}).catch(e => showError(e.message));
