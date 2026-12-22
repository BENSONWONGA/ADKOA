<?php ?>
<section class="page-head">
    <div class="container">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="<?= url('/') ?>">Home</a><span aria-hidden="true">/</span>
            <span aria-current="page">Legal</span>
        </nav>
        <div class="page-head__grid">
            <div>
                <p class="eyebrow"><span class="dot"></span>Legal</p>
                <h1 class="page-head__title">Privacy &amp; terms.</h1>
            </div>
            <div class="page-head__aside">
                <p class="page-head__lead">This is demonstration copy for the template. Replace it with your company's reviewed privacy policy and terms of sale before going live.</p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container container--narrow">
        <article class="prose legal" id="privacy">
            <h2>Privacy policy</h2>
            <p><strong>Short version:</strong> we collect the details you submit in an inquiry form and use them only to answer that inquiry. We do not sell data, and we do not add you to a newsletter without a separate opt-in.</p>

            <h3>What we collect</h3>
            <ul>
                <li>Contact details you provide: name, work email, company, country, phone, target quantity and message.</li>
                <li>Technical context recorded with the inquiry: referring page, UTM source, detected country, language and currency.</li>
                <li>Aggregate analytics events if analytics is enabled in the site settings.</li>
            </ul>

            <h3>Why we collect it</h3>
            <p>To prepare a quotation, to route the inquiry to the correct market desk, and to keep a record of the commercial conversation. The legal basis is legitimate interest in responding to a B2B enquiry.</p>

            <h3>How long we keep it</h3>
            <p>Inquiry records are retained for 36 months after the last contact, then archived or deleted. You can request deletion at any time by writing to <a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a>.</p>

            <h3>Processors</h3>
            <p>Email, hosting and analytics providers may process data on our behalf under data-processing agreements. A current list is available on request.</p>

            <h3>Your rights</h3>
            <p>You may request access, correction, deletion or portability of your data, and object to processing. EU and UK residents may also complain to their local supervisory authority.</p>
        </article>

        <article class="prose legal" id="terms">
            <h2>Terms of sale</h2>
            <p><strong>Short version:</strong> quotations are valid for 30 days, prices are FOB unless stated otherwise, and production starts after deposit and written sample approval.</p>

            <h3>Quotations</h3>
            <p>Quotations are based on the specification and quantity stated. Material price movements above 5% may be re-quoted before order confirmation. Tooling costs are quoted separately.</p>

            <h3>Orders and payment</h3>
            <p>Standard terms for new buyers are 30% deposit with the balance before shipment. Alternative terms may be agreed in writing after a trading history is established.</p>

            <h3>Samples and approval</h3>
            <p>Bulk production follows written approval of the confirmation sample. Changes requested after approval may affect the delivery date and are quoted separately.</p>

            <h3>Delivery and claims</h3>
            <p>Delivery dates are estimates calculated from capacity at the time of order. Quality claims must be raised within 14 days of container arrival, with photos and the carton audit record.</p>

            <h3>Intellectual property</h3>
            <p>Customer designs, artwork and tooling remain the customer's property. We do not manufacture a customer's proprietary design for third parties.</p>

            <p class="muted">Demo template — not legal advice.</p>
        </article>
    </div>
</section>
