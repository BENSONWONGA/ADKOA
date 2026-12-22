<?php
declare(strict_types=1);

/** 首次访问自动建表并写入演示数据（SQLite） */
final class Install
{
    public static function migrate(): void
    {
        $pdo = Db::pdo();

        $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS settings (
    key   TEXT PRIMARY KEY,
    value TEXT NOT NULL DEFAULT ''
);

CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT NOT NULL,
    email         TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    last_login_at TEXT,
    created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    slug        TEXT NOT NULL UNIQUE,
    name        TEXT NOT NULL,
    tagline     TEXT NOT NULL DEFAULT '',
    description TEXT NOT NULL DEFAULT '',
    image       TEXT NOT NULL DEFAULT '',
    sort        INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS products (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    slug        TEXT NOT NULL UNIQUE,
    sku         TEXT NOT NULL DEFAULT '',
    category_id INTEGER REFERENCES categories(id) ON DELETE SET NULL,
    name        TEXT NOT NULL,
    tagline     TEXT NOT NULL DEFAULT '',
    summary     TEXT NOT NULL DEFAULT '',
    description TEXT NOT NULL DEFAULT '',
    specs       TEXT NOT NULL DEFAULT '{}',
    price_min   REAL NOT NULL DEFAULT 0,
    price_max   REAL NOT NULL DEFAULT 0,
    moq         INTEGER NOT NULL DEFAULT 300,
    lead_time   TEXT NOT NULL DEFAULT '',
    image       TEXT NOT NULL DEFAULT '',
    gallery     TEXT NOT NULL DEFAULT '[]',
    featured    INTEGER NOT NULL DEFAULT 0,
    status      TEXT NOT NULL DEFAULT 'published',
    seo_title   TEXT NOT NULL DEFAULT '',
    seo_desc    TEXT NOT NULL DEFAULT '',
    created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS posts (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    slug         TEXT NOT NULL UNIQUE,
    title        TEXT NOT NULL,
    excerpt      TEXT NOT NULL DEFAULT '',
    content      TEXT NOT NULL DEFAULT '',
    cover        TEXT NOT NULL DEFAULT '',
    category     TEXT NOT NULL DEFAULT 'Insight',
    author       TEXT NOT NULL DEFAULT 'BENSON Editorial',
    read_minutes INTEGER NOT NULL DEFAULT 5,
    status       TEXT NOT NULL DEFAULT 'published',
    published_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    seo_title    TEXT NOT NULL DEFAULT '',
    seo_desc     TEXT NOT NULL DEFAULT ''
);

CREATE TABLE IF NOT EXISTS inquiries (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT NOT NULL,
    email      TEXT NOT NULL,
    company    TEXT NOT NULL DEFAULT '',
    country    TEXT NOT NULL DEFAULT '',
    phone      TEXT NOT NULL DEFAULT '',
    product_id INTEGER REFERENCES products(id) ON DELETE SET NULL,
    quantity   TEXT NOT NULL DEFAULT '',
    message    TEXT NOT NULL DEFAULT '',
    source     TEXT NOT NULL DEFAULT 'direct',
    utm        TEXT NOT NULL DEFAULT '',
    page       TEXT NOT NULL DEFAULT '',
    ip_country TEXT NOT NULL DEFAULT '',
    lang       TEXT NOT NULL DEFAULT 'en',
    currency   TEXT NOT NULL DEFAULT 'USD',
    status     TEXT NOT NULL DEFAULT 'new',
    note       TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS regions (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    code         TEXT NOT NULL UNIQUE,
    country_code TEXT NOT NULL,
    name         TEXT NOT NULL,
    currency     TEXT NOT NULL DEFAULT 'USD',
    rate         REAL NOT NULL DEFAULT 1,
    language     TEXT NOT NULL DEFAULT 'en',
    lead_time    TEXT NOT NULL DEFAULT '',
    incoterm     TEXT NOT NULL DEFAULT 'DDP',
    tax_note     TEXT NOT NULL DEFAULT '',
    office       TEXT NOT NULL DEFAULT '',
    is_default   INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS faqs (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    context  TEXT NOT NULL DEFAULT 'home',
    question TEXT NOT NULL,
    answer   TEXT NOT NULL,
    sort     INTEGER NOT NULL DEFAULT 0
);

CREATE INDEX IF NOT EXISTS idx_products_status ON products(status);
CREATE INDEX IF NOT EXISTS idx_posts_status ON posts(status);
CREATE INDEX IF NOT EXISTS idx_inquiries_status ON inquiries(status);
SQL);

        $hasProducts = (int) Db::value('SELECT COUNT(*) FROM products');
        if ($hasProducts === 0) {
            self::seed();
        }
    }

    private static function seed(): void
    {
        $settings = [
            'site_url'            => 'https://www.bensonfootwear.com',
            'company_name'        => 'BENSON FOOTWEAR',
            'company_short'       => 'BENSON',
            'tagline'             => 'OEM & ODM footwear manufacturing since 2009',
            'company_intro'       => 'BENSON is a Jinjiang-based footwear manufacturer producing sneakers, boots, sandals and safety shoes for brands in Europe, North America and Oceania. 320 staff, 8 lines, 1.2 million pairs per year.',
            'default_title'       => 'BENSON FOOTWEAR — OEM/ODM Footwear Manufacturer in China',
            'default_description' => 'Custom sneakers, boots, sandals and safety footwear made in Jinjiang, China. MOQ 300 pairs, BSCI & ISO 9001 certified, 7–12 day sampling, EU & US compliance support.',
            'default_keywords'    => 'footwear manufacturer, OEM sneakers, private label shoes, custom boot factory, China shoe supplier, BSCI footwear factory',
            'og_image'            => '/assets/img/og-cover.jpg',
            'logo'                => '/assets/img/logo.svg',
            'email'               => 'sales@bensonfootwear.com',
            'phone'               => '+86 595 8888 6621',
            'whatsapp'            => '+86 138 0000 6621',
            'address'             => 'No. 18 Donghai Industrial Park, Chendai Town',
            'city'                => 'Jinjiang',
            'province'            => 'Fujian',
            'founded'             => '2009',
            'employees'           => '320',
            'capacity'            => '1.2M pairs / year',
            'moq'                 => '300 pairs per style',
            'sample_time'         => '7–12 days',
            'production_time'     => '30–45 days',
            'certifications'      => 'BSCI, ISO 9001, GRS, Sedex',
            'markets'             => 'Germany, United States, United Kingdom, Spain, Netherlands, Australia',
            'linkedin'            => 'https://www.linkedin.com/company/benson-footwear',
            'instagram'           => 'https://www.instagram.com/bensonfootwear',
            'youtube'             => '',
            'locales'             => 'en,de,es',
            'sitemap_enabled'     => '1',
            'schema_enabled'      => '1',
            'llms_enabled'        => '1',
            'ai_crawlers_allowed' => '1',
            'analytics_id'        => 'G-DEMO12345',
            'turnstile_key'       => '',
        ];
        foreach ($settings as $key => $value) {
            Db::exec('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)', [$key, $value]);
        }

        Db::insert('users', [
            'name'          => 'Benson Admin',
            'email'         => 'admin@bensonfootwear.com',
            'password_hash' => password_hash('admin123', PASSWORD_DEFAULT),
            'created_at'    => gmdate('Y-m-d H:i:s'),
        ]);

        $categories = [
            ['sneakers', 'Sneakers', 'Court, skate & everyday', 'Cupsole, vulcanised and knit sneakers built on our own lasts. Leather, suede or GRS recycled uppers with custom tooling.', '/assets/img/products/cat-sneakers.svg'],
            ['boots', 'Boots', 'Hiking & heritage', 'Waterproof hiking boots and Goodyear-welted heritage styles with Vibram-compatible outsoles.', '/assets/img/products/cat-boots.svg'],
            ['sandals', 'Sandals', 'EVA & comfort', 'Single and two-part EVA sandals, moulded footbeds and recycled webbing straps.', '/assets/img/products/cat-sandals.svg'],
            ['safety', 'Safety & Work', 'EN ISO 20345', 'Composite-toe work footwear tested to EN ISO 20345 S3, with ESD and metal-free options.', '/assets/img/products/cat-safety.svg'],
            ['kids', 'Kids', 'Size 20–35', 'Lightweight kids sneakers with reinforced toe caps and tested non-toxic materials.', '/assets/img/products/cat-kids.svg'],
            ['sustainable', 'Sustainable', 'GRS certified', 'Recycled uppers, bio-based foams and dope-dyed linings documented under GRS and RCS.', '/assets/img/products/cat-sustainable.svg'],
        ];
        $catIds = [];
        $catPhotos = [
            'sneakers' => 'p-atlas', 'boots' => 'p-nordic', 'sandals' => 'p-coast',
            'safety' => 'p-titan', 'kids' => 'p-mini', 'sustainable' => 'p-loop',
        ];
        foreach ($categories as $i => [$slug, $name, $tagline, $desc, $image]) {
            $catIds[$slug] = Db::insert('categories', [
                'slug' => $slug, 'name' => $name, 'tagline' => $tagline,
                'description' => $desc,
                'image' => '/assets/img/products/' . $catPhotos[$slug] . '.jpg',
                'sort' => $i,
            ]);
        }

        $products = [
            [
                'slug' => 'atlas-court-low', 'sku' => 'BS-1042', 'cat' => 'sneakers',
                'name' => 'Atlas Court Low',
                'tagline' => 'Full-grain leather cupsole sneaker',
                'summary' => 'A clean court silhouette in full-grain leather with a stitched cupsole, built for private-label programmes that need a reliable, year-round hero style.',
                'description' => '<p>The Atlas Court Low is our most-specified sneaker platform: a 12 mm cupsole, full-grain leather upper and a padded collar that survives 60,000 flex cycles in our in-house lab. It is the fastest style to launch for brands entering leather sneakers, because the last, outsole mould and pattern are already tooled.</p><h3>Why buyers choose this style</h3><ul><li>Existing moulds mean no tooling charge from 600 pairs.</li><li>Leather, suede, vegan microfibre or GRS recycled textile uppers on the same last.</li><li>EU REACH-compliant materials with full documentation for each batch.</li></ul><h3>Customisation options</h3><p>Debossed heel tab, woven labels, custom eyelets, three outsole colours, and a choice of 6 mm or 12 mm sole wrap. Sampling takes 7–12 days from artwork approval.</p>',
                'specs' => ['Upper' => 'Full-grain leather 1.4–1.6 mm', 'Lining' => 'Breathable mesh, 100% recycled option', 'Outsole' => '12 mm rubber cupsole, stitched', 'Sizes' => 'EU 36–46 / US 5–12', 'MOQ' => '300 pairs per colour', 'Lead time' => '30–40 days after approval', 'Packing' => 'Polybag + recycled shoebox, 6 pairs / carton', 'Certification' => 'REACH, BSCI, ISO 9001'],
                'price_min' => 18.5, 'price_max' => 24.0, 'moq' => 300, 'lead_time' => '30–40 days',
                'image' => '/assets/img/products/p-atlas.svg', 'featured' => 1,
                'seo_title' => 'Custom Leather Cupsole Sneakers Manufacturer | Atlas Court Low',
                'seo_desc' => 'OEM full-grain leather court sneakers with stitched cupsole. MOQ 300 pairs, 7–12 day sampling, REACH compliant. Request a quote from our Jinjiang factory.',
            ],
            [
                'slug' => 'nordic-trail-boot', 'sku' => 'BS-2210', 'cat' => 'boots',
                'name' => 'Nordic Trail Boot',
                'tagline' => 'Waterproof hiking boot, 4-layer membrane',
                'summary' => 'A three-season hiking boot with a 4-layer waterproof membrane, 320 g insulated collar and Vibram-pattern rubber outsole for EU outdoor retailers.',
                'description' => '<p>The Nordic Trail Boot is built for retailers who need a certified waterproof story at a landed price under €45. The 4-layer membrane is tested to 50,000 cycles on the Maeser flex tester, and the gusseted tongue is seam-sealed rather than glued.</p><h3>Tested performance</h3><ul><li>Waterproofing: 50,000 flex cycles, no leakage (SGS report available).</li><li>Slip resistance: EN ISO 13287, SRA on ceramic tile.</li><li>Cold flex: −20 °C, 30,000 cycles without cracking.</li></ul><h3>Materials</h3><p>1.8 mm nubuck and ripstop nylon upper, 320 g recycled insulation, EVA midsole with 25% bio-content, and a rubber outsole with 4 mm lugs.</p>',
                'specs' => ['Upper' => '1.8 mm nubuck + ripstop nylon', 'Membrane' => '4-layer waterproof, 50k flex cycles', 'Outsole' => 'Rubber, 4 mm lugs, SRA slip rating', 'Sizes' => 'EU 39–48', 'MOQ' => '300 pairs per colour', 'Lead time' => '35–45 days', 'Packing' => 'Recycled box, 6 pairs / carton', 'Certification' => 'REACH, EN ISO 13287, BSCI'],
                'price_min' => 32.0, 'price_max' => 39.5, 'moq' => 300, 'lead_time' => '35–45 days',
                'image' => '/assets/img/products/p-nordic.svg', 'featured' => 1,
                'seo_title' => 'Waterproof Hiking Boot OEM Manufacturer | Nordic Trail Boot',
                'seo_desc' => 'Custom waterproof hiking boots with 4-layer membrane and SRA slip-resistant outsole. MOQ 300 pairs, SGS tested, EU REACH compliant.',
            ],
            [
                'slug' => 'coast-slide-sandal', 'sku' => 'BS-3305', 'cat' => 'sandals',
                'name' => 'Coast Slide Sandal',
                'tagline' => 'Single-injection EVA slide',
                'summary' => 'A 110 g single-injection EVA slide with a contoured footbed, produced on a 4-station mould for high-volume summer programmes.',
                'description' => '<p>Single-injection EVA removes the bonding step, which is why the Coast Slide can land at €3.90 FOB at 3,000 pairs. The contoured footbed is 22 mm at the heel with a 4 mm arch, and the strap is co-moulded so it cannot delaminate.</p><h3>Programme fit</h3><ul><li>Up to 4 colourways per mould, 12,000 pairs per month.</li><li>Recycled EVA (30% post-industrial) available with RCS documentation.</li><li>Custom logo via mould engraving — one-time cost from 1,200 pairs.</li></ul>',
                'specs' => ['Upper' => 'Co-moulded EVA strap', 'Footbed' => '22 mm heel, 4 mm arch', 'Outsole' => 'Single-injection EVA, 48 Shore C', 'Sizes' => 'EU 36–47', 'MOQ' => '600 pairs per colour', 'Lead time' => '25–35 days', 'Packing' => 'Polybag, 20 pairs / carton', 'Certification' => 'REACH, RCS option'],
                'price_min' => 6.8, 'price_max' => 8.4, 'moq' => 600, 'lead_time' => '25–35 days',
                'image' => '/assets/img/products/p-coast.svg', 'featured' => 0,
                'seo_title' => 'EVA Slide Sandal OEM Supplier | Custom Logo Sandals',
                'seo_desc' => 'Single-injection EVA slide sandals, 110 g, contoured footbed, custom moulded logo. MOQ 600 pairs, 25–35 day lead time.',
            ],
            [
                'slug' => 'titan-work-hiker', 'sku' => 'BS-4408', 'cat' => 'safety',
                'name' => 'Titan Work Hiker',
                'tagline' => 'EN ISO 20345 S3 composite toe',
                'summary' => 'A metal-free S3 work hiker with composite toe cap, Kevlar midsole and ESD-safe outsole — specified by industrial distributors across the EU.',
                'description' => '<p>The Titan Work Hiker passes EN ISO 20345 S3 with a composite toe rated to 200 J and a 1,100 N puncture-resistant midsole. Because there is no metal in the shoe, it clears standard site metal detectors and stays comfortable through a 12-hour shift.</p><h3>Compliance summary</h3><ul><li>EN ISO 20345:2022 S3S, HRO, ESD.</li><li>Composite toe: 200 J impact, 15 kN compression.</li><li>Anti-penetration midsole: 1,100 N, metal-free.</li></ul><p>Each batch ships with a test certificate and EU declaration of conformity for your technical file.</p>',
                'specs' => ['Upper' => 'Water-repellent full-grain leather', 'Toe cap' => 'Composite, 200 J', 'Midsole' => 'Kevlar, 1,100 N', 'Outsole' => 'Rubber, HRO 300 °C, ESD', 'Sizes' => 'EU 38–48', 'MOQ' => '500 pairs', 'Lead time' => '40–50 days', 'Certification' => 'EN ISO 20345 S3S, CE, BSCI'],
                'price_min' => 27.0, 'price_max' => 34.0, 'moq' => 500, 'lead_time' => '40–50 days',
                'image' => '/assets/img/products/p-titan.svg', 'featured' => 0,
                'seo_title' => 'EN ISO 20345 S3 Safety Shoes Manufacturer | Titan Work Hiker',
                'seo_desc' => 'Metal-free S3 safety hiker with composite toe and Kevlar midsole. CE certified, MOQ 500 pairs, full EU technical file support.',
            ],
            [
                'slug' => 'mini-steps-kids', 'sku' => 'BS-5512', 'cat' => 'kids',
                'name' => 'Mini Steps Kids',
                'tagline' => 'Reinforced-toe kids sneaker',
                'summary' => 'A lightweight kids sneaker in EU 20–35 with a reinforced toe bumper, machine-washable upper and EN 71-3 tested materials.',
                'description' => '<p>Mini Steps uses a 20% lighter EVA compound than our adult soles, so the shoe weighs 138 g in EU 26. The toe bumper is over-moulded to survive playground scuffing, and every material is tested to EN 71-3 for heavy metals.</p><h3>Retail-ready details</h3><ul><li>Sizes EU 20–35 on a single kids last.</li><li>Hook-and-loop or elastic-lace closures.</li><li>Washable at 30 °C without colour bleed.</li></ul>',
                'specs' => ['Upper' => 'Recycled knit + microfibre overlays', 'Lining' => 'Dope-dyed recycled mesh', 'Outsole' => 'EVA, 48 Shore C', 'Sizes' => 'EU 20–35', 'MOQ' => '600 pairs', 'Lead time' => '30–40 days', 'Certification' => 'EN 71-3, REACH, BSCI'],
                'price_min' => 9.2, 'price_max' => 11.5, 'moq' => 600, 'lead_time' => '30–40 days',
                'image' => '/assets/img/products/p-mini.svg', 'featured' => 1,
                'seo_title' => 'Kids Sneaker Manufacturer | EN 71-3 Tested | Mini Steps',
                'seo_desc' => 'Lightweight kids sneakers EU 20–35, reinforced toe, EN 71-3 tested materials. Private label kids footwear from 600 pairs.',
            ],
            [
                'slug' => 'loop-recycled-runner', 'sku' => 'BS-6620', 'cat' => 'sustainable',
                'name' => 'Loop Recycled Runner',
                'tagline' => 'GRS recycled rPET upper',
                'summary' => 'A running-inspired everyday sneaker with a GRS-certified rPET upper and 25% bio-based midsole, designed for brands with a published sustainability report.',
                'description' => '<p>Loop is built around a traceable material story: the upper yarn is GRS-certified rPET from post-consumer bottles (8 bottles per pair), the midsole contains 25% sugarcane EVA, and the footbed foam is bio-based. Transaction certificates are issued per shipment.</p><h3>Documentation provided</h3><ul><li>GRS transaction certificate for the upper yarn.</li><li>Material composition sheet per component.</li><li>Carbon footprint estimate per pair (3.8 kg CO₂e, cradle-to-gate, indicative).</li></ul><p>This is the style most often requested by EU retailers who need a verifiable recycled claim rather than a marketing label.</p>',
                'specs' => ['Upper' => 'GRS rPET knit, 8 bottles / pair', 'Midsole' => '25% sugarcane EVA', 'Outsole' => 'Rubber with 15% recycled content', 'Sizes' => 'EU 36–46', 'MOQ' => '500 pairs', 'Lead time' => '35–45 days', 'Certification' => 'GRS, RCS, REACH, BSCI'],
                'price_min' => 21.0, 'price_max' => 26.0, 'moq' => 500, 'lead_time' => '35–45 days',
                'image' => '/assets/img/products/p-loop.svg', 'featured' => 1,
                'seo_title' => 'GRS Recycled Sneaker Manufacturer | Loop Recycled Runner',
                'seo_desc' => 'OEM sneakers with GRS-certified rPET uppers and 25% bio-based midsoles. Full material traceability, MOQ 500 pairs.',
            ],
            [
                'slug' => 'chelsea-heritage-boot', 'sku' => 'BS-7731', 'cat' => 'boots',
                'name' => 'Chelsea Heritage Boot',
                'tagline' => 'Goodyear-welted, resoleable',
                'summary' => 'A Goodyear-welted Chelsea boot in pull-up leather, made in small batches for heritage and premium menswear labels.',
                'description' => '<p>The Chelsea Heritage Boot is our small-batch line: 200 pairs per colour, Goodyear welt construction, and a leather insole that moulds to the foot. It is resoleable, which supports repair programmes and extended producer responsibility messaging.</p><h3>Construction</h3><ul><li>Goodyear welt, stitched not glued.</li><li>Full-grain pull-up leather, 1.8–2.0 mm.</li><li>Leather insole + cork filler, replaceable outsole.</li></ul>',
                'specs' => ['Upper' => 'Pull-up full-grain leather 1.8–2.0 mm', 'Construction' => 'Goodyear welt', 'Outsole' => 'Rubber, replaceable', 'Sizes' => 'EU 39–47', 'MOQ' => '200 pairs', 'Lead time' => '45–55 days', 'Certification' => 'REACH, BSCI, ISO 9001'],
                'price_min' => 41.0, 'price_max' => 48.0, 'moq' => 200, 'lead_time' => '45–55 days',
                'image' => '/assets/img/products/p-chelsea.svg', 'featured' => 0,
                'seo_title' => 'Goodyear Welted Chelsea Boot Manufacturer | OEM Heritage Boots',
                'seo_desc' => 'Small-batch Goodyear welted Chelsea boots in pull-up leather. Resoleable construction, MOQ 200 pairs, heritage menswear OEM.',
            ],
            [
                'slug' => 'aero-knit-trainer', 'sku' => 'BS-8845', 'cat' => 'sneakers',
                'name' => 'Aero Knit Trainer',
                'tagline' => 'Seamless knit, 210 g',
                'summary' => 'A seamless knit trainer on a compression EVA midsole, our lightest adult sneaker at 210 g and the quickest to recolour for seasonal drops.',
                'description' => '<p>Aero uses a seamless knit upper produced on 14-gauge machines, which cuts material waste by 22% against a cut-and-sew pattern. Because the knit is programmed digitally, recolouring for a seasonal drop needs no new tooling and only a 5-day sample cycle.</p><h3>Best for</h3><ul><li>Brands running 4–6 seasonal colour drops per year.</li><li>Direct-to-consumer launches that need low tooling cost.</li><li>Lightweight travel and athleisure ranges.</li></ul>',
                'specs' => ['Upper' => 'Seamless 14-gauge knit', 'Midsole' => 'Compression EVA, 22 mm', 'Outsole' => 'Rubber pods on EVA', 'Weight' => '210 g (EU 42)', 'Sizes' => 'EU 36–46', 'MOQ' => '400 pairs per colour', 'Lead time' => '30–40 days', 'Certification' => 'REACH, BSCI'],
                'price_min' => 15.0, 'price_max' => 19.0, 'moq' => 400, 'lead_time' => '30–40 days',
                'image' => '/assets/img/products/p-aero.svg', 'featured' => 0,
                'seo_title' => 'Seamless Knit Sneaker OEM Manufacturer | Aero Knit Trainer',
                'seo_desc' => 'Lightweight 210 g seamless knit trainers, 22 mm compression EVA midsole, low tooling cost. MOQ 400 pairs per colour.',
            ],
        ];

        foreach ($products as $p) {
            Db::insert('products', [
                'slug'        => $p['slug'],
                'sku'         => $p['sku'],
                'category_id' => $catIds[$p['cat']],
                'name'        => $p['name'],
                'tagline'     => $p['tagline'],
                'summary'     => $p['summary'],
                'description' => $p['description'],
                'specs'       => json_encode($p['specs'], JSON_UNESCAPED_UNICODE),
                'price_min'   => $p['price_min'],
                'price_max'   => $p['price_max'],
                'moq'         => $p['moq'],
                'lead_time'   => $p['lead_time'],
                'image'       => str_replace('.svg', '.jpg', $p['image']),
                'gallery'     => json_encode([str_replace('.svg', '.jpg', $p['image'])]),
                'featured'    => $p['featured'],
                'status'      => 'published',
                'seo_title'   => $p['seo_title'],
                'seo_desc'    => $p['seo_desc'],
                'created_at'  => gmdate('Y-m-d H:i:s'),
                'updated_at'  => gmdate('Y-m-d H:i:s'),
            ]);
        }

        $posts = [
            [
                'slug' => 'eu-footwear-compliance-2026',
                'title' => 'EU footwear compliance in 2026: the five documents importers should request',
                'excerpt' => 'From ESPR digital product passports to the revised GPSR, here is the paperwork EU buyers are now asking Chinese footwear factories to provide — and what each document actually proves.',
                'cover' => '/assets/img/news/n-compliance.svg',
                'category' => 'Compliance',
                'published_at' => '2026-11-18 09:00:00',
                'read_minutes' => 8,
                'seo_title' => 'EU Footwear Compliance 2026: 5 Documents Importers Need',
                'seo_desc' => 'A practical checklist of EU footwear compliance documents for 2026: GPSR, ESPR digital product passport, REACH declarations, EN ISO 20345 certificates and GRS transaction certificates.',
                'content' => '<p><strong>Short answer:</strong> for EU footwear imports in 2026, buyers should request a signed EU declaration of conformity, a REACH SVHC declaration per material batch, a GPSR-compliant responsible-person statement, an ESPR digital product passport data set, and — where recycled claims are made — a GRS transaction certificate. Each one maps to a different legal obligation, and a factory that can only supply one of them is not ready for EU retail.</p><h2>1. EU declaration of conformity</h2><p>Required under the PPE Regulation for safety footwear and increasingly requested for consumer footwear as a voluntary quality signal. It must name the model, the harmonised standard applied (for example EN ISO 20345:2022), the manufacturer and the authorised representative in the EU.</p><h2>2. REACH SVHC declaration</h2><p>Article 33 requires communication of substances of very high concern above 0.1% by weight. Ask for a declaration per material batch, not per style — leather, adhesive and printing ink change more often than lasts do. Our own declarations are refreshed every six months and per shipment.</p><h2>3. GPSR responsible person</h2><p>The General Product Safety Regulation requires an EU-established economic operator. Importers usually act as the responsible person, but the factory file must contain traceability data: batch number, production date and a contact point for technical enquiries.</p><h2>4. ESPR digital product passport data set</h2><p>The Ecodesign for Sustainable Products Regulation will require a digital product passport for footwear. Even before the delegated act applies, retailers are pre-building data sets: material composition, country of manufacture, repairability, recyclability and care instructions. Our PLM exports these fields as JSON and CSV on request.</p><h2>5. GRS transaction certificate</h2><p>If a product claims recycled content, the claim needs a chain-of-custody document. A GRS transaction certificate is issued per shipment by a certification body and names the quantity of certified material. Marketing copy without a TC is a green-claims risk under the Empowering Consumers Directive.</p><h2>What this means for sourcing timelines</h2><p>Budget two extra weeks for documentation in a first EU order. Factories with an existing technical file can reuse 70–80% of it across styles; factories without one will slow every shipment. If you are comparing suppliers, ask for the five documents above before you compare FOB prices.</p>',
            ],
            [
                'slug' => 'sampling-process-45-days',
                'title' => 'From tech pack to bulk: how our 45-day sampling process works',
                'excerpt' => 'A week-by-week breakdown of what happens between receiving a tech pack and shipping bulk — including where delays usually come from and how we remove them.',
                'cover' => '/assets/img/news/n-sampling.svg',
                'category' => 'Process',
                'published_at' => '2026-10-06 09:00:00',
                'read_minutes' => 6,
                'seo_title' => 'Footwear Sampling Process: Tech Pack to Bulk in 45 Days',
                'seo_desc' => 'See the week-by-week footwear sampling timeline: pattern making, material confirmation, first prototype, wear test and bulk approval — and where delays actually happen.',
                'content' => '<p><strong>Short answer:</strong> a first prototype takes 7–12 working days from an approved tech pack, a confirmation sample takes another 10–14 days, and bulk production starts within 5 days of written approval. The 45-day figure covers the whole chain and assumes materials are in stock or booked at the sample stage.</p><h2>Week 1: tech pack review and pattern making</h2><p>We check the tech pack for last specification, size grading, seam allowance and any hardware that needs tooling. Most delays at this stage come from ambiguous grading or a last that does not exist — in that case we quote a last development separately before sampling.</p><h2>Week 2: material confirmation and prototype</h2><p>Leather, lining and outsole are pulled from stock or ordered. The prototype is made on the closest existing last, then measured against your spec sheet. You receive photos, weight, and a measurement report before the parcel ships.</p><h2>Week 3–4: fit and wear test</h2><p>You test the prototype. We log comments in a shared sheet, revise the pattern, and produce the confirmation sample. Changes to outsole moulds add 15–20 days because a new mould has to be cut.</p><h2>Week 5–6: confirmation and bulk approval</h2><p>The confirmation sample is the reference for bulk. Once signed, production is scheduled within 5 working days and runs 30–45 days depending on style complexity.</p><h2>Where delays actually come from</h2><ul><li>New outsole moulds: +15–20 days.</li><li>Customer-supplied materials arriving late: +1 day per day of delay.</li><li>Label artwork approval after the sample is signed: +3–5 days at packing.</li></ul><p>We publish a shared timeline with these milestones so buyers can see the critical path rather than asking for status updates.</p>',
            ],
            [
                'slug' => 'grs-recycled-uppers-at-scale',
                'title' => 'Recycled uppers at scale: what changed on our GRS line in 2026',
                'excerpt' => 'Eight post-consumer bottles per pair, a new dope-dye process and 22% less cutting waste — an update on the numbers behind our recycled knit programme.',
                'cover' => '/assets/img/news/n-grs.svg',
                'category' => 'Sustainability',
                'published_at' => '2026-08-22 09:00:00',
                'read_minutes' => 5,
                'seo_title' => 'GRS Recycled Uppers at Scale: 2026 Line Update',
                'seo_desc' => 'How our GRS-certified recycled knit line works in 2026: rPET yarn sourcing, dope dyeing, cutting waste reduction and transaction certificate documentation.',
                'content' => '<p><strong>Short answer:</strong> our recycled knit upper now contains the equivalent of eight 500 ml post-consumer PET bottles per pair, is dope-dyed to cut water use by 38%, and is produced on 14-gauge machines that reduce cutting waste by 22% compared with cut-and-sew uppers.</p><h2>Yarn sourcing</h2><p>rPET yarn is purchased from two GRS-certified spinners in Zhejiang. Each shipment arrives with a transaction certificate naming the spinner, the yarn lot and the recycled content percentage, which is what makes the retail claim defensible.</p><h2>Dope dyeing</h2><p>Dope dyeing adds pigment to the polymer before extrusion instead of dyeing the finished yarn. Water use drops by 38% and colour fastness improves, which matters for dark navy and olive programmes.</p><h2>Cutting waste</h2><p>A seamless knit upper is programmed, not cut. Waste falls from roughly 28% on a cut-and-sew sneaker to about 6% on a knit upper of the same size range.</p><h2>What we still cannot claim</h2><p>The midsole is 25% bio-based EVA, not recycled, and the outsole contains 15% recycled rubber. We publish the full composition so brands do not overstate the recycled share of the finished shoe — a detail that matters under the EU green claims framework.</p>',
            ],
        ];

        foreach ($posts as $post) {
            $post['cover'] = str_replace('.svg', '.jpg', $post['cover']);
            Db::insert('posts', $post + ['status' => 'published']);
        }

        $regions = [
            ['US', 'US', 'United States', 'USD', 1.0, 'en', '25–35 days', 'DDP', 'Landed prices include US import duty under DDP terms; state sales tax handled by the importer of record.', 'Jinjiang HQ · Los Angeles representative', 1],
            ['DE', 'DE', 'Germany', 'EUR', 0.92, 'de', '30–40 days', 'DDP', 'EU VAT and import duty included under DDP. EORI and EU responsible person supported.', 'Jinjiang HQ · Hamburg representative', 0],
            ['GB', 'GB', 'United Kingdom', 'GBP', 0.79, 'en', '28–38 days', 'DDU', 'UK VAT (20%) not included. Importer needs a valid EORI and UK responsible person.', 'Jinjiang HQ · Manchester agent', 0],
            ['ES', 'ES', 'Spain', 'EUR', 0.92, 'es', '30–42 days', 'DDP', 'IVA and duty included under DDP. Spanish-language labelling available.', 'Jinjiang HQ · Barcelona agent', 0],
            ['AU', 'AU', 'Australia', 'AUD', 1.52, 'en', '35–45 days', 'DDP', 'GST included under DDP for orders above AUD 1,000.', 'Jinjiang HQ · Melbourne agent', 0],
        ];
        foreach ($regions as [$code, $country, $name, $currency, $rate, $lang, $lead, $incoterm, $tax, $office, $default]) {
            Db::insert('regions', [
                'code' => $code, 'country_code' => $country, 'name' => $name,
                'currency' => $currency, 'rate' => $rate, 'language' => $lang,
                'lead_time' => $lead, 'incoterm' => $incoterm, 'tax_note' => $tax,
                'office' => $office, 'is_default' => $default,
            ]);
        }

        $faqs = [
            ['home', 'What is your minimum order quantity?', 'Our standard MOQ is 300 pairs per style and colour. Sandals start at 600 pairs because of the mould setup, and small-batch heritage styles such as the Chelsea boot start at 200 pairs.', 1],
            ['home', 'How long does sampling and production take?', 'First prototype: 7–12 working days after tech pack approval. Confirmation sample: 10–14 days. Bulk production: 30–45 days depending on construction. New outsole moulds add 15–20 days.', 2],
            ['home', 'Which certifications can you provide?', 'BSCI (social audit), ISO 9001 (quality), GRS and RCS (recycled content), plus product-level certificates: EN ISO 20345 for safety footwear, EN 71-3 for kids, REACH declarations and SGS test reports.', 3],
            ['home', 'Do you support private label and custom tooling?', 'Yes. We produce private label and full ODM programmes: custom lasts, outsole moulds, packaging, labels and bilingual hangtags. Tooling cost is quoted separately and credited against volume in some programmes.', 4],
            ['contact', 'What are your payment terms?', 'For new buyers: 30% deposit and 70% before shipment, backed by a trade assurance platform if preferred. Established relationships can move to 30/70 against documents or 60-day terms after six shipments.', 1],
            ['contact', 'Can you ship to Amazon FBA or a 3PL warehouse?', 'Yes. We handle FBA prep, FNSKU labelling, polybagging and carton marking. Share the 3PL routing guide and we will confirm compliance before production.', 2],
            ['contact', 'How do you handle EU responsible person requirements?', 'We supply the technical file, batch traceability and declarations; the importer normally acts as the EU responsible person. If you do not have one, we can introduce a compliance service provider we work with.', 3],
            ['product', 'Can I order samples before bulk?', 'Yes. Sample pairs are charged at 1.5× FOB plus freight, and the sample cost is credited against orders above 1,000 pairs.', 1],
            ['product', 'Can we customise materials and colours?', 'Every style can be re-materialised: leather, suede, knit, vegan microfibre or recycled textile. Colour matching uses Pantone TCX and takes 3–5 days for lab dips.', 2],
            ['product', 'What is the price at 3,000 pairs?', 'Prices in the table are FOB ranges at MOQ. At 3,000 pairs, most styles see a 6–11% reduction depending on material volatility. Send your target price and we will confirm within two working days.', 3],
        ];
        foreach ($faqs as [$context, $q, $a, $sort]) {
            Db::insert('faqs', ['context' => $context, 'question' => $q, 'answer' => $a, 'sort' => $sort]);
        }

        $inquiries = [
            ['Lena Hoffmann', 'lena@nordicsoles.de', 'Nordic Soles GmbH', 'Germany', '+49 40 1234 5678', 1, '1,200 pairs', 'We are looking for a waterproof hiker for our AW27 range. Could you quote the Nordic Trail Boot in two colourways with our branding on the heel?', 'google', 'google', '/products/nordic-trail-boot', 'DE', 'de', 'EUR', 'new', '', '-2 days'],
            ['Mark Ellison', 'mark@everystep.co.uk', 'Every Step Ltd', 'United Kingdom', '+44 161 000 1122', 3, '3,000 pairs', 'Interested in the Coast Slide for a summer grocery-channel programme. Need FBA prep and UK labelling.', 'linkedin', 'linkedin', '/products/coast-slide-sandal', 'GB', 'en', 'GBP', 'contacted', 'Sent catalogue and FBA checklist.', '-4 days'],
            ['Sofia Martins', 'sofia@caminante.es', 'Caminante Retail', 'Spain', '+34 93 000 4455', 2, '600 pairs', 'Do you have GRS documentation for the Loop runner? We need it for our sustainability page.', 'direct', 'direct', '/products/loop-recycled-runner', 'ES', 'es', 'EUR', 'quoted', 'Quoted 600 pairs DDP Barcelona, TC included.', '-7 days'],
            ['Daniel Wu', 'daniel@peakgear.com', 'Peak Gear Inc.', 'United States', '+1 213 000 7788', 4, '2,000 pairs', 'Need S3 safety hikers for a utility client. Can you supply the EU declaration of conformity and test reports?', 'google', 'google', '/products/titan-work-hiker', 'US', 'en', 'USD', 'won', 'PO received, deposit paid.', '-12 days'],
            ['Amelie Roux', 'amelie@petitpas.fr', 'Petit Pas', 'France', '+33 1 0000 2233', 5, '1,500 pairs', 'Looking for kids sneakers EU 20–35 with EN 71-3 reports. What is the lead time for two colourways?', 'instagram', 'instagram', '/products/mini-steps-kids', 'FR', 'en', 'EUR', 'new', '', '-1 days'],
            ['Tom Baker', 'tom@harbourfoot.com', 'Harbour Foot Co.', 'Australia', '+61 3 0000 9911', 7, '400 pairs', 'Interested in the Chelsea boot for a small heritage capsule. Is 200 pairs per colour still possible?', 'direct', 'direct', '/products/chelsea-heritage-boot', 'AU', 'en', 'AUD', 'contacted', 'Booked a call for next Tuesday.', '-6 days'],
        ];
        foreach ($inquiries as $i) {
            [$name, $email, $company, $country, $phone, $productId, $qty, $message, $source, $utm, $page, $ipCountry, $lang, $currency, $status, $note, $when] = $i;
            Db::insert('inquiries', [
                'name' => $name, 'email' => $email, 'company' => $company, 'country' => $country,
                'phone' => $phone, 'product_id' => $productId, 'quantity' => $qty, 'message' => $message,
                'source' => $source, 'utm' => $utm, 'page' => $page, 'ip_country' => $ipCountry,
                'lang' => $lang, 'currency' => $currency, 'status' => $status, 'note' => $note,
                'created_at' => gmdate('Y-m-d H:i:s', strtotime($when)),
            ]);
        }
    }
}
