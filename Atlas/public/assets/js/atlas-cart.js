document.addEventListener('click', function (event) {
  const button = event.target.closest('[data-confirm-click]');
  if (button && !window.confirm(button.getAttribute('data-confirm-click') || 'Bạn có chắc chắn?')) {
    event.preventDefault();
  }
});
