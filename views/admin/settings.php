<?php
/** @var array $values */
?>
<form class="admin-form" action="<?= url('/admin/settings/save') ?>" method="post">
    <?= csrf_field() ?>

    <div class="admin-columns">
        <div>
            <section class="panel">
                <header class="panel__head"><div><h2>Company profile</h2><p>Used in the footer, Organization schema and llms.txt</p></div></header>
                <div class="admin-form__body form-grid">
                    <label class="admin-field"><span>Company name</span><input type="text" name="company_name" value="<?= e($values['company_name']) ?>"></label>
                    <label class="admin-field"><span>Short name / wordmark</span><input type="text" name="company_short" value="<?= e($values['company_short']) ?>"></label>
                    <label class="admin-field form-grid__full"><span>Tagline</span><input type="text" name="tagline" value="<?= e($values['tagline']) ?>"></label>
                    <label class="admin-field form-grid__full"><span>Intro <small>(schema + footer + llms.txt)</small></span><textarea name="company_intro" rows="3"><?= e($values['company_intro']) ?></textarea></label>
                    <label class="admin-field"><span>Founded</span><input type="text" name="founded" value="<?= e($values['founded']) ?>"></label>
                    <label class="admin-field"><span>Employees</span><input type="text" name="employees" value="<?= e($values['employees']) ?>"></label>
                    <label class="admin-field"><span>Annual capacity</span><input type="text" name="capacity" value="<?= e($values['capacity']) ?>"></label>
                    <label class="admin-field"><span>Certifications</span><input type="text" name="certifications" value="<?= e($values['certifications']) ?>"></label>
                    <label class="admin-field form-grid__full"><span>Export markets</span><input type="text" name="markets" value="<?= e($values['markets']) ?>"></label>
                </div>
            </section>

            <section class="panel">
                <header class="panel__head"><div><h2>Contact details</h2><p>Shown on the contact page, footer and schema</p></div></header>
                <div class="admin-form__body form-grid">
                    <label class="admin-field"><span>Sales email</span><input type="email" name="email" value="<?= e($values['email']) ?>"></label>
                    <label class="admin-field"><span>Phone</span><input type="text" name="phone" value="<?= e($values['phone']) ?>"></label>
                    <label class="admin-field"><span>WhatsApp</span><input type="text" name="whatsapp" value="<?= e($values['whatsapp']) ?>"></label>
                    <label class="admin-field"><span>City</span><input type="text" name="city" value="<?= e($values['city']) ?>"></label>
                    <label class="admin-field form-grid__full"><span>Street address</span><input type="text" name="address" value="<?= e($values['address']) ?>"></label>
                    <label class="admin-field"><span>Province</span><input type="text" name="province" value="<?= e($values['province']) ?>"></label>
                </div>
            </section>

            <section class="panel">
                <header class="panel__head"><div><h2>Operations</h2><p>Quoted across product pages and AI summaries</p></div></header>
                <div class="admin-form__body form-grid">
                    <label class="admin-field"><span>Minimum order</span><input type="text" name="moq" value="<?= e($values['moq']) ?>"></label>
                    <label class="admin-field"><span>Sampling time</span><input type="text" name="sample_time" value="<?= e($values['sample_time']) ?>"></label>
                    <label class="admin-field"><span>Production time</span><input type="text" name="production_time" value="<?= e($values['production_time']) ?>"></label>
                </div>
            </section>
        </div>

        <aside>
            <section class="panel">
                <header class="panel__head"><div><h2>Marketing &amp; social</h2><p>Feeds Organization schema sameAs</p></div></header>
                <div class="admin-form__body">
                    <label class="admin-field"><span>LinkedIn</span><input type="url" name="linkedin" value="<?= e($values['linkedin']) ?>"></label>
                    <label class="admin-field"><span>Instagram</span><input type="url" name="instagram" value="<?= e($values['instagram']) ?>"></label>
                    <label class="admin-field"><span>YouTube</span><input type="url" name="youtube" value="<?= e($values['youtube']) ?>"></label>
                    <label class="admin-field"><span>Analytics ID</span><input type="text" name="analytics_id" value="<?= e($values['analytics_id']) ?>" placeholder="G-XXXXXXX"></label>
                    <label class="admin-field"><span>Turnstile site key</span><input type="text" name="turnstile_key" value="<?= e($values['turnstile_key']) ?>" placeholder="optional bot protection"></label>
                </div>
                <div class="admin-form__actions">
                    <button class="admin-btn admin-btn--primary admin-btn--block" type="submit">Save all settings</button>
                </div>
            </section>

            <section class="panel panel--muted">
                <header class="panel__head"><div><h2>Going live checklist</h2></div></header>
                <div class="admin-form__body">
                    <ul class="checklist">
                        <li>Point <code>site_url</code> at the production domain over HTTPS.</li>
                        <li>Replace the SQLite database with MySQL/PostgreSQL for multi-user traffic.</li>
                        <li>Move inquiry notifications into a transactional email service.</li>
                        <li>Enable Cloudflare (or another CDN) so country headers are available.</li>
                        <li>Review the legal pages with a qualified adviser.</li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
</form>
