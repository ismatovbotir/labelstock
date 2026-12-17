<?php

return [
    /*
     * Demo role switcher in the admin sidebar. When enabled, the admin panel
     * logs you in as the demo super admin or demo seller without a password.
     * Never enable this in production.
     */
    'demo_role_switcher' => (bool) env('DEMO_ROLE_SWITCHER', false),

    /*
     * Site languages. The first one is the default; catalog content stored in
     * the base columns (e.g. categories.name) is in this language, the others
     * live in the *_i18n JSON columns.
     */
    // Public contacts on /contacts and in the footer (empty ones are hidden). Set in .env.
    'contacts' => [
        'phone' => env('CONTACT_PHONE'),
        'email' => env('CONTACT_EMAIL'),
        'telegram' => env('CONTACT_TELEGRAM'),   // username without @
        'address' => env('CONTACT_ADDRESS'),
        'hours' => env('CONTACT_HOURS'),         // e.g. "Mon–Fri 9:00–18:00"
    ],

    'locales' => [
        'uz' => "O'zbekcha",
        'en' => 'English',
        'ru' => 'Русский',
        'zh' => '中文',
    ],

    /*
     * Seller subscription: first month free, then a monthly fee. Sellers whose
     * paid period has ended keep their listings, but they are hidden from the
     * storefront until the super admin records a payment.
     */
    /*
     * Label batches (stock-mode categories) stay published for this long after approval; the
     * seller prolongs them in the cabinet or from the Telegram reminder sent `remind_days` before.
     */
    'listing_lifetime' => [
        'months' => 1,
        'remind_days' => 3,
    ],

    /* Open leads (quote requests): ask the seller for a status update this often, until it is final. */
    'leads' => [
        'follow_up_days' => 5,
    ],

    'subscription' => [
        // Free period for paid categories: starts when the seller's first batch in a paid category is approved, once.
        'trial_months' => 3,
        'period_months' => 1,
        'price' => 500000,
        'currency' => 'UZS',
    ],

    /*
     * Units per top-level category (slug); others use their sale mode's units. Thermal paper follows its purpose
     * (English option name of "paper_purpose"); with no purpose chosen it offers every unit below.
     */
    'units' => [
        'labels' => ['labels', 'rolls', 'boxes'],
        'thermal-paper' => ['rolls', 'boxes', 'cartons', 'price_tags', 'tags'],
        'ribbons' => ['rolls', 'boxes'], // ribbons are sold by the roll
    ],
    // Units a batch's quantity may be counted in, where narrower than its units (decided 2026-12-15: labels are
    // counted in labels or rolls; boxes stay for packing and box prices).
    'quantity_units' => [
        'labels' => ['labels', 'rolls'],
    ],
    'units_by_purpose' => [
        'thermal-paper' => [
            'Receipt' => ['rolls', 'boxes', 'cartons'],
            'Ticket / queue' => ['rolls', 'boxes', 'cartons'],
            'Price tag' => ['price_tags', 'rolls', 'boxes'],
            'Hang tag' => ['tags', 'rolls', 'boxes'],
        ],
    ],
];
