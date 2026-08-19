document.addEventListener('DOMContentLoaded', function() {
  var toggleButton = document.getElementById('sidebarToggle');
  if (toggleButton) {
    toggleButton.addEventListener('click', function(e) {
      e.preventDefault();
      document.body.classList.toggle('sb-sidenav-toggled');
    });
  }
});