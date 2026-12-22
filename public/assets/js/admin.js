(function () {
    'use strict';

    // 删除类操作二次确认
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    // 由标题自动生成 slug
    document.querySelectorAll('[data-slug-source]').forEach(function (source) {
        var target = source.form ? source.form.querySelector('[data-slug-target]') : null;
        if (!target) {
            return;
        }
        source.addEventListener('input', function () {
            if (target.dataset.touched === '1') {
                return;
            }
            target.value = source.value
                .toLowerCase()
                .trim()
                .replace(/[^a-z0-9\u4e00-\u9fa5]+/g, '-')
                .replace(/^-+|-+$/g, '');
        });
        target.addEventListener('input', function () {
            target.dataset.touched = target.value.trim() === '' ? '0' : '1';
        });
    });

    // SEO 字数统计
    document.querySelectorAll('[data-counter]').forEach(function (field) {
        var output = document.querySelector('[data-counter-for="' + field.id + '"]');
        var update = function () {
            if (output) {
                output.textContent = field.value.length + ' / ' + (field.getAttribute('maxlength') || '—');
            }
        };
        field.addEventListener('input', update);
        update();
    });

    // SERP 预览同步
    var forms = document.querySelectorAll('.admin-form');
    forms.forEach(function (form) {
        var title = form.querySelector('[name="seo_title"]');
        var desc = form.querySelector('[name="seo_desc"]');
        var slug = form.querySelector('[name="slug"]');
        var outTitle = form.querySelector('[data-serp-title]');
        var outDesc = form.querySelector('[data-serp-desc]');
        var outSlug = form.querySelector('[data-serp-slug]');
        if (title && outTitle) {
            title.addEventListener('input', function () {
                outTitle.textContent = title.value || 'SEO title preview';
            });
        }
        if (desc && outDesc) {
            desc.addEventListener('input', function () {
                outDesc.textContent = desc.value || 'Description preview will appear here as you type.';
            });
        }
        if (slug && outSlug) {
            slug.addEventListener('input', function () {
                outSlug.textContent = slug.value || 'slug';
            });
        }
    });

    // 分类 / 区域编辑：展开时滚动到视图内
    document.querySelectorAll('.category-edit, .region-card').forEach(function (details) {
        details.addEventListener('toggle', function () {
            if (details.open) {
                details.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
    });
})();
