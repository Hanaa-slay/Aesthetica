document.addEventListener('submit', function (event) {
  var button = event.target.querySelector('button[type="submit"],button:not([type])');
  if (button) { button.disabled = true; button.dataset.label = button.textContent; button.textContent = 'Envoi…'; }
});
