document.addEventListener('submit', function (event) {
  var form = event.target;
  if (!(form instanceof HTMLFormElement) || !form.matches('[data-cart-add]')) return;

  event.preventDefault();

  var button = form.querySelector('button[type="submit"]');
  var feedback = document.getElementById('cart-feedback');
  var cartCount = document.querySelector('[data-cart-count]');
  var cartLink = cartCount ? cartCount.closest('a') : null;
  var oldLabel = button ? button.textContent : '';

  if (button) {
    button.disabled = true;
    button.textContent = 'Ajout…';
  }

  fetch(form.action, {
    method: 'POST',
    body: new FormData(form),
    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    credentials: 'same-origin'
  })
    .then(function (response) {
      return response.json().then(function (data) {
        if (!response.ok || !data.success) throw new Error(data.message || 'Impossible d’ajouter ce produit au panier.');
        return data;
      });
    })
    .then(function (data) {
      if (cartCount) cartCount.textContent = String(data.cartCount);
      if (cartLink) cartLink.setAttribute('aria-label', 'Panier, ' + data.cartCount + ' article(s)');
      if (feedback) feedback.textContent = data.message;
      if (button) {
        button.textContent = 'Ajouté';
        window.setTimeout(function () { button.textContent = oldLabel; }, 1600);
      }
    })
    .catch(function (error) {
      if (feedback) feedback.textContent = error.message;
      if (button) button.textContent = oldLabel;
    })
    .finally(function () {
      if (button) button.disabled = false;
    });
});
