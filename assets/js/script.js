
// ===============================
// RUANG NADA - CUSTOM JAVASCRIPT
// ===============================

document.addEventListener('DOMContentLoaded', function () {

    // Menutup navbar otomatis setelah menu diklik
    const navLinks = document.querySelectorAll('.navbar-nav .nav-link, .navbar-nav .btn');

    const navbarCollapse = document.querySelector('.navbar-collapse');

    navLinks.forEach(function (link) {
        link.addEventListener('click', function () {

            if (
                navbarCollapse &&
                navbarCollapse.classList.contains('show')
            ) {
                const collapse = bootstrap.Collapse.getOrCreateInstance(navbarCollapse);
                collapse.hide();
            }

        });
    });

});
