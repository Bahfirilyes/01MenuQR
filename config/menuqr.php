<?php

return [
    // Langues proposées pour les menus
    'locales' => [
        'fr' => 'Français',
        'ar' => 'العربية',
        'en' => 'English',
    ],

    // Inscription libre des restaurants depuis /register
    'registration' => env('MENUQR_REGISTRATION', true),

    // Durée de l'essai gratuit à l'inscription (jours)
    'trial_days' => (int) env('MENUQR_TRIAL_DAYS', 14),

    /*
     * Thèmes du menu public : nom, description, polices Bunny Fonts (latin / arabe)
     * et couleurs d'aperçu (fond, carte, texte) pour la page Paramètres.
     */
    'themes' => [
        'classique' => [
            'name' => 'Classique', 'desc' => 'Chaleureux et lisible, photos à droite. Convient à tous.',
            'fonts' => 'plus-jakarta-sans:400,500,600,700,800', 'fonts_ar' => 'cairo:400,600,700,800',
            'preview' => ['#fbf8f4', '#ffffff', '#1d1a17'],
        ],
        'nuit' => [
            'name' => 'Nuit', 'desc' => 'Fond sombre, titres élégants, grandes photos. Lounge, grill, soirée.',
            'fonts' => 'dm-sans:400,500,700|playfair-display:600,700,600i', 'fonts_ar' => 'cairo:400,600,700|amiri:400,700',
            'preview' => ['#111110', '#1b1a18', '#f4efe6'],
        ],
        'grille' => [
            'name' => 'Grille', 'desc' => 'Cartes photo sur deux colonnes, comme une appli. Fast-food, burger, pizza.',
            'fonts' => 'outfit:400,500,600,700,800', 'fonts_ar' => 'tajawal:400,500,700,800',
            'preview' => ['#f3f4f6', '#ffffff', '#111827'],
        ],
        'ardoise' => [
            'name' => 'Ardoise', 'desc' => 'Tableau à la craie, prix en pointillés, sans photos. Bistrot, brasserie.',
            'fonts' => 'karla:400,500,700|caveat:600,700', 'fonts_ar' => 'cairo:400,600,700|reem-kufi:500,700',
            'preview' => ['#24302b', '#2c3a34', '#f2efe4'],
        ],
        'elegant' => [
            'name' => 'Élégant', 'desc' => 'Centré et aéré, typographie raffinée, sans photos. Gastronomique.',
            'fonts' => 'jost:400,500|cormorant-garamond:500,600,700,500i', 'fonts_ar' => 'amiri:400,700',
            'preview' => ['#fdfcfa', '#ffffff', '#1f1d1a'],
        ],
        'pop' => [
            'name' => 'Pop', 'desc' => 'Couleurs franches, contours épais, très visible. Snack, street food, glacier.',
            'fonts' => 'rubik:400,500,700,800,900', 'fonts_ar' => 'rubik:400,500,700,800,900',
            'preview' => ['#fff3e6', '#ffffff', '#121212'],
        ],
        'zen' => [
            'name' => 'Zen', 'desc' => 'Minimal et doux, photos rondes. Café, salon de thé, healthy.',
            'fonts' => 'nunito:400,600,700,800', 'fonts_ar' => 'tajawal:400,500,700,800',
            'preview' => ['#ffffff', '#f7f7f5', '#2b2b2b'],
        ],
    ],

    /*
     * Formules. null = illimité. Les options absentes d'une formule sont
     * verrouillées dans le tableau de bord (badge « Pro ») et sur le menu public.
     */
    'plans' => [
        'essentiel' => [
            'name' => 'Essentiel',
            'tagline' => 'Le menu papier, en mieux.',
            'max_items' => 40,
            'max_tables' => 10,
            'locales' => ['fr', 'ar'],
            'themes' => ['classique', 'zen'],
            'ordering' => false,     // commande WhatsApp (+ numérotation)
            'stats' => false,        // statistiques détaillées (sinon : visites du jour)
            'branding' => true,      // mention « Menu par 01Solutions »
        ],
        'pro' => [
            'name' => 'Pro',
            'tagline' => 'Le menu qui fait commander.',
            'max_items' => null,
            'max_tables' => null,
            'locales' => ['fr', 'ar', 'en'],
            'themes' => null,        // tous
            'ordering' => true,
            'stats' => true,
            'branding' => false,
        ],
    ],

    // formule accordée pendant l'essai gratuit
    'trial_plan' => 'pro',

    'currency' => ['fr' => 'DA', 'ar' => 'دج', 'en' => 'DZD'],

    // Lien vers le site commercial
    'vendor_name' => env('MENUQR_VENDOR', '01Solutions'),
    'vendor_url' => env('MENUQR_VENDOR_URL', 'http://localhost/dolidz-site/'),
    // WhatsApp de 01Solutions (format 213XXXXXXXXX) : bouton « Renouveler » côté restaurateur
    'vendor_whatsapp' => env('MENUQR_VENDOR_WHATSAPP'),

    // rappels d'échéance envoyés par e-mail au restaurateur, N jours avant (0 = le jour même)
    'reminder_days' => [7, 3, 1, 0],
    // échéance considérée « proche » dans l'admin
    'expiring_days' => 7,
];
