(function () {
    'use strict';
    var toggle = document.querySelector('[data-nav-toggle]');
    var mobile = document.querySelector('[data-mobile-nav]');
    if (toggle && mobile) {
        toggle.addEventListener('click', function () {
            var open = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!open));
            mobile.classList.toggle('is-open', !open);
        });
    }
    var details = Array.prototype.slice.call(document.querySelectorAll('.menu, .nav__drop'));
    document.addEventListener('click', function (event) {
        details.forEach(function (item) {
            if (item.open && !item.contains(event.target)) item.open = false;
        });
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') details.forEach(function (item) { item.open = false; });
    });
    var header = document.getElementById('header');
    if (header) {
        var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 12); };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }
    document.querySelectorAll('.inquiry-form').forEach(function (form) {
        form.addEventListener('submit', function () {
            var button = form.querySelector('button[type="submit"]');
            if (button) { button.disabled = true; button.textContent = 'Sending…'; }
        });
    });
    document.querySelectorAll('.flash').forEach(function (flash) {
        setTimeout(function () {
            flash.style.transition = 'opacity .4s ease';
            flash.style.opacity = '0';
            setTimeout(function () { flash.remove(); }, 420);
        }, 6000);
    });
})();
