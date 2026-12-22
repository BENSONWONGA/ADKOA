(function () {
    'use strict';
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) event.preventDefault();
        });
    });
    document.querySelectorAll('[data-slug-source]').forEach(function (source) {
        var target = source.form ? source.form.querySelector('[data-slug-target]') : null;
        if (!target) return;
        source.addEventListener('input', function () {
            if (target.dataset.touched === '1') return;
            target.value = source.value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
        });
        target.addEventListener('input', function () {
            target.dataset.touched = target.value.trim() === '' ? '0' : '1';
        });
    });
    document.querySelectorAll('[data-counter]').forEach(function (field) {
        var output = document.querySelector('[data-counter-for="' + field.id + '"]');
        var update = function () {
            if (output) output.textContent = field.value.length + ' / ' + (field.getAttribute('maxlength') || '—');
        };
        field.addEventListener('input', update);
        update();
    });
    document.querySelectorAll('.admin-form').forEach(function (form) {
        var title = form.querySelector('[name="seo_title"]');
        var desc = form.querySelector('[name="seo_desc"]');
        var slug = form.querySelector('[name="slug"]');
        var outTitle = form.querySelector('[data-serp-title]');
        var outDesc = form.querySelector('[data-serp-desc]');
        var outSlug = form.querySelector('[data-serp-slug]');
        if (title && outTitle) title.addEventListener('input', function () { outTitle.textContent = title.value || 'SEO title preview'; });
        if (desc && outDesc) desc.addEventListener('input', function () { outDesc.textContent = desc.value || 'Description preview will appear here as you type.'; });
        if (slug && outSlug) slug.addEventListener('input', function () { outSlug.textContent = slug.value || 'slug'; });
    });
})();
