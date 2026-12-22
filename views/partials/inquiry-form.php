<?php
/** @var array|null $selectedProduct */
/** @var array $products */
$selectedId = (int) ($selectedProduct['id'] ?? 0);
?>
<form class="inquiry-form" action="<?= url('/inquiry') ?>" method="post" id="inquiry">
    <?= csrf_field() ?>
    <div class="hp" aria-hidden="true">
        <label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
    </div>

    <fieldset>
        <legend><?= e(t('form.legend')) ?></legend>
        <div class="form-grid">
            <div class="field">
                <label for="f-name"><?= e(t('form.name')) ?> <span class="req">*</span></label>
                <input id="f-name" type="text" name="name" required value="<?= old('name') ?>" autocomplete="name" placeholder="Jane Doe">
            </div>
            <div class="field">
                <label for="f-email"><?= e(t('form.email')) ?> <span class="req">*</span></label>
                <input id="f-email" type="email" name="email" required value="<?= old('email') ?>" autocomplete="email" placeholder="jane@brand.com">
            </div>
            <div class="field">
                <label for="f-company"><?= e(t('form.company')) ?></label>
                <input id="f-company" type="text" name="company" value="<?= old('company') ?>" autocomplete="organization" placeholder="Brand / retailer">
            </div>
            <div class="field">
                <label for="f-country"><?= e(t('form.country')) ?></label>
                <input id="f-country" type="text" name="country" list="country-list" value="<?= old('country', Geo::regionName()) ?>" autocomplete="country-name">
                <datalist id="country-list">
                    <?php foreach (($regions ?? []) as $region): ?>
                        <option value="<?= e($region['name']) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div class="field">
                <label for="f-phone"><?= e(t('form.phone')) ?></label>
                <input id="f-phone" type="tel" name="phone" value="<?= old('phone') ?>" autocomplete="tel" placeholder="+49 …">
            </div>
            <div class="field">
                <label for="f-quantity"><?= e(t('form.quantity')) ?></label>
                <input id="f-quantity" type="text" name="quantity" value="<?= old('quantity') ?>" placeholder="600 pairs / colour">
            </div>
            <div class="field field--full">
                <label for="f-product"><?= e(t('form.product')) ?></label>
                <select id="f-product" name="product_id">
                    <option value="0"><?= e(t('form.select_style')) ?></option>
                    <?php foreach (($products ?? []) as $item): ?>
                        <option value="<?= (int) $item['id'] ?>"<?= $selectedId === (int) $item['id'] ? ' selected' : '' ?>><?= e($item['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field field--full">
                <label for="f-message"><?= e(t('form.message')) ?> <span class="req">*</span></label>
                <textarea id="f-message" name="message" rows="5" required placeholder="<?= e(t('form.message_ph')) ?>"><?= old('message') ?></textarea>
            </div>
        </div>
    </fieldset>

    <div class="inquiry-form__foot">
        <p class="inquiry-form__privacy"><?= e(t('form.privacy')) ?></p>
        <button class="btn btn--primary" type="submit"><?= e(t('form.submit')) ?> <span class="btn__arrow" aria-hidden="true">→</span></button>
    </div>
    <p class="inquiry-form__routing mono">
        Routing: <?= e(Geo::regionName()) ?> desk · <?= e(Geo::currency()) ?> · <?= e(current_lang()) ?> · <?= e(Geo::incoterm()) ?>
    </p>
</form>
