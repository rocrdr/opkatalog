<?php
declare(strict_types=1);

/* Einmaliges Einbinden von Session-, Sicherheits- und Helper-Funktionen */
require_once __DIR__ . '/secure.php';

/* Variablen für Template -> Layout sauber initialisieren */
$content = '';
$jumbo = (string)($_SESSION['jumbo'] ?? 'Weiterbildungsübersicht');
$katalogLabel = (string)($_SESSION['katalog_label'] ?? 'Operationen');
$regionLabel = (string)($_SESSION['region_label'] ?? 'OP-Regionen');
$isAnaeView = (($_GET['cont'] ?? '') === 'login_anae')
    || (is_logged_in() && ((int)($_SESSION['idFachbereich'] ?? 1) === 3));
$heroLogo = $isAnaeView ? 'pictures/anae-tubus-640.png' : 'pictures/hand-640.png';
$navLogo = $isAnaeView ? 'pictures/anae-tubus-150.png' : 'pictures/hand-150.png';
$logoAlt = $isAnaeView ? 'Anästhesie-Tubus-Logo opkatalog.de' : 'Skalpell-Logo opkatalog.de';
$layout = [
    'template' => 'template',
    'well' => 'card',
    'row' => 'row g-4',
    'is_wide_public' => false,
];
$layout_box = ['center'];
$text = 'Kein Zugriff';

$titel = 'opkatalog.de';
$appVersion = '19.12.26';
$baseUrl = 'https://opkatalog.de';
$metaDescription = 'Elektronischer OP-Katalog und Weiterbildungsübersicht für chirurgische Kliniken und Ärzte in Weiterbildung nach BÄK MWBO 2018.';
$metaRobots = 'noindex, nofollow';
$canonicalUrl = '';
$publicH1 = '';
$jsonLd = null;

$homeHeroText = '<h1 class="h3 fw-bold mb-3">Herzlich willkommen auf opkatalog.de!</h1>
                 <p class="mb-2">Diese Webapplikation zeigt eine elektronische Weiterbildungsübersicht für Ärzte in Weiterbildung. Für Chefärzte und Oberärzte wird der OP-Katalog der gesamten Abteilung übersichtlich dargestellt.</p>
                 <p class="mb-0 text-light">Die Demo-APP kann sofort ausprobiert werden. Viel Spaß!</p>';

$homeJsonLd = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'WebSite',
            'name' => 'opkatalog.de',
            'url' => $baseUrl . '/',
            'inLanguage' => 'de',
            'description' => 'Elektronischer OP-Katalog und Weiterbildungsübersicht für chirurgische Kliniken und Ärzte in Weiterbildung.',
        ],
        [
            '@type' => 'SoftwareApplication',
            'name' => 'opkatalog.de – Elektronischer OP-Katalog',
            'applicationCategory' => 'MedicalApplication',
            'operatingSystem' => 'Web',
            'inLanguage' => 'de',
            'url' => $baseUrl . '/',
            'image' => $baseUrl . '/pictures/Cardiac_operating_room8.jpg',
            'description' => 'Klinik-Dashboard zur übersichtlichen Dokumentation von Operationen, Rotationen und Fortbildungen nach BÄK MWBO 2018.',
            'author' => [
                '@type' => 'Person',
                'name' => 'Dr. med. Christian Rosch, M.Sc.',
            ],
            'offers' => [
                '@type' => 'Offer',
                'price' => '0',
                'priceCurrency' => 'EUR',
            ],
        ],
    ],
];
$home = '<a class="nav-link" href="index.php">HOME</a>';
$rotationen = '<a class="nav-link" href="index.php?cont=Stammdaten">ROTATIONEN</a>';
$active = [
    'h' => '',
    's' => '',
    'f' => '',
    'o' => '',
    'a' => '',
    'i' => '',
    'info' => '',
    'uch' => '',
    'ach' => '',
    'anae' => '',
    'demo' => '',
];
$headline = [
    'h2' => '',
    'h2_left' => '',
    'h2_right' => '',
];
$headline_block = [];
$content_block = [];
$content_left_right = [];
$sort_spalte = '';
$link2 = '<a class="nav-link px-2" href="index.php?cont=Kontakt" title="Impressum / Datenschutz">Impressum / Datenschutz</a>';

if (isset($_GET['cont'])) {
    switch ($_GET['cont']) {
        case 'info':
            $content = 'info';
            $titel = 'Über opkatalog.de – Konzept & elektronischer OP-Katalog für Kliniken';
            $metaDescription = 'Hintergrund und Konzept von opkatalog.de: Zentrale Webapplikation für den elektronischen OP-Katalog und transparente Weiterbildungsplanung in der Chirurgie.';
            $headline['h2'] = 'Informationen';
            $active['info'] = 'active';
            if (!is_logged_in()) {
                $layout['template'] = 'temp_login';
                $layout['is_wide_public'] = true;
                $metaRobots = 'index, follow';
                $canonicalUrl = $baseUrl . '/index.php?cont=info';
                $publicH1 = 'Konzept & Hintergrund – Elektronischer OP-Katalog';
            }
            break;

        case 'register_uch':
            $content = 'register';
            $titel = 'opkatalog.de Registrierung';
            $metaRobots = 'noindex, nofollow';
            $headline['h2'] = 'Registrierung – Orthopädie / Unfallchirurgie';
            $active['uch'] = 'active';
            if (!is_logged_in()) {
                $layout['template'] = 'temp_login';
                $layout['is_wide_public'] = true;
                $publicH1 = $headline['h2'];
            }
            break;

        case 'register_ach':
            $content = 'register';
            $titel = 'opkatalog.de Registrierung';
            $metaRobots = 'noindex, nofollow';
            $headline['h2'] = 'Registrierung – Visceralchirurgie';
            $active['ach'] = 'active';
            if (!is_logged_in()) {
                $layout['template'] = 'temp_login';
                $layout['is_wide_public'] = true;
                $publicH1 = $headline['h2'];
            }
            break;

        case 'login':
            $content = 'login2';
            $layout['template'] = 'temp_login';
            $active['demo'] = 'active';
            $text = $homeHeroText;
            $titel = 'opkatalog.de – Elektronischer OP-Katalog & Weiterbildungsübersicht';
            $metaDescription = 'Elektronischer OP-Katalog und Klinik-Dashboard für die chirurgische Weiterbildung nach BÄK MWBO 2018: Richtzahlen, Rotationen & Fortbildungen im Überblick.';
            $metaRobots = 'index, follow';
            $canonicalUrl = $baseUrl . '/';
            $jsonLd = $homeJsonLd;
            break;

        case 'login_uch':
            $content = 'login';
            $layout['template'] = 'temp_login';
            $text = '<span class="badge text-bg-warning mb-2">Online-Dokumentation</span>
                     <h1 class="h3 fw-bold mb-3">Orthopädie / Unfallchirurgie</h1>
                     <p class="mb-2">Jetzt kann online eine Dokumentation des eigenen Weiterbildungsstandes erfolgen.</p>
                     <p class="mb-0 small">Bitte die Datenschutzbestimmungen durchlesen! Die Dokumentation erfolgt auf eigene Verantwortung. Viel Spaß!</p>';
            $titel = 'OP-Katalog Orthopädie & Unfallchirurgie – Online-Dokumentation | opkatalog.de';
            $metaDescription = 'Online-Dokumentation des Weiterbildungsstandes in Orthopädie und Unfallchirurgie: OP-Richtzahlen nach BÄK MWBO 2018, Rotationen und Fortbildungen erfassen.';
            $metaRobots = 'index, follow';
            $canonicalUrl = $baseUrl . '/index.php?cont=login_uch';
            $active['uch'] = 'active';
            break;

        case 'login_ach':
            $content = 'login';
            $layout['template'] = 'temp_login';
            $text = '<span class="badge text-bg-warning mb-2">Online-Dokumentation</span>
                     <h1 class="h3 fw-bold mb-3">Visceralchirurgie</h1>
                     <p class="mb-2">Hier kann online eine Dokumentation des eigenen Weiterbildungsstandes erfolgen.</p>
                     <p class="mb-0 small">Bitte die Datenschutzbestimmungen durchlesen! Die Dokumentation erfolgt auf eigene Verantwortung. Viel Spaß!</p>';
            $titel = 'OP-Katalog Visceralchirurgie – Online-Dokumentation | opkatalog.de';
            $metaDescription = 'Elektronischer OP-Katalog für die Visceralchirurgie: Weiterbildungsstand, Operationen, Rotationen und Fortbildungen zentral online dokumentieren.';
            $metaRobots = 'index, follow';
            $canonicalUrl = $baseUrl . '/index.php?cont=login_ach';
            $active['ach'] = 'active';
            break;

        case 'login_anae':
            $content = 'login2';
            $layout['template'] = 'temp_login';
            $active['anae'] = 'active';
            $text = '<span class="badge text-bg-info text-dark mb-2">Demo-Version</span>
                     <h1 class="h3 fw-bold mb-3">Weiterbildung Anästhesiologie</h1>
                     <p class="mb-2">Elektronische Weiterbildungsübersicht nach BÄK MWBO 2018: Anästhesieverfahren, Regionalanästhesien, invasive Zugänge, Intensiv- und Notfallmedizin, Rotationen und Fortbildungen im Team-Überblick.</p>
                     <p class="mb-0 text-light">Die Demo-Version kann sofort unverbindlich getestet werden. Viel Spaß!</p>';
            $titel = 'Weiterbildung Anästhesiologie – Elektronischer Katalog (Demo) | opkatalog.de';
            $metaDescription = 'Demo des elektronischen Weiterbildungskatalogs für die Anästhesiologie nach BÄK MWBO 2018: Narkosen, Regionalanästhesien, Zugänge, Rotationen und Fortbildungen.';
            $metaRobots = 'index, follow';
            $canonicalUrl = $baseUrl . '/index.php?cont=login_anae';
            break;

        case 'logout':
            require __DIR__ . '/../content/logout.php';
            exit;

        case 'Administration':
            $content = 'Administration';
            $titel = 'opkatalog.de Administration';
            $active['h'] = 'active';

            if (isset($_GET['user'])) {
                $headline['h2'] = 'Weiterbilder';
            } elseif (isset($_GET['Fortbildungen'])) {
                $headline['h2'] = 'Fortbildung';
            } elseif (isset($_GET['Operationen'])) {
                $headline['h2'] = isset($_GET['neu']) ? 'Neuer Bereich' : $regionLabel;
            } elseif (isset($_GET['OpKatalog'])) {
                $headline['h2'] = $katalogLabel . ' & Richtzahlen';
            } elseif (isset($_GET['Rotationen'])) {
                $headline['h2'] = 'Rotation';
            } else {
                $headline['h2'] = 'Administration';
            }
            break;

        case 'Stammdaten':
            $content = 'Stammdaten';
            $titel = 'opkatalog.de Rotationen';
            $active['s'] = 'active';

            if (isset($_GET['bearbeiten'])) {
                $headline['h2'] = 'Rotationen bearbeiten';
            } elseif (isset($_GET['neu'])) {
                $headline['h2'] = 'Stammdaten eingeben';
            } else {
                $headline['h2'] = 'Rotationen';
            }

            $sort_spalte = 'name';
            break;

        case 'Fortbildungen':
            $content = 'Fortbildungen';
            $titel = 'opkatalog.de Fortbildungen';
            $active['f'] = 'active';

            if (isset($_GET['bearbeiten'])) {
                $headline['h2'] = 'Fortbildungen bearbeiten';
            } else {
                $headline['h2'] = 'Fortbildungen';
            }

            $sort_spalte = 'name';
            break;

        case 'Operationen':
            $content = 'Operationen';
            $titel = 'opkatalog.de ' . $katalogLabel;
            $active['o'] = 'active';

            if (isset($_GET['bearbeiten'])) {
                $headline['h2'] = $katalogLabel . ' bearbeiten';
            } else {
                $headline['h2'] = $katalogLabel;
            }
            $sort_spalte = 'name';
            break;

        case 'OpDetails':
            $content = 'OpDetails';
            $titel = 'opkatalog.de Details';
            $active['o'] = 'active';
            $headline['h2'] = e($_GET['Op'] ?? 'Details');
            $sort_spalte = 'name';
            break;

        case 'Auswahl':
            $content = 'Auswahl';
            $active['a'] = 'active';

            if (empty($_POST['id']) && !isset($_GET['id'])) {
                $titel = 'opkatalog.de Auswahl';
                $headline['h2'] = 'Auswahl';
            } else {
                $titel = 'opkatalog.de Übersicht';
                $headline['h2'] = 'Rotationen';
                $headline['h2_left'] = 'Fortbildungen';
                $headline['h2_right'] = $katalogLabel;
                $layout_box = ['center', 'left_right'];
                $content_left_right = ['content_fort', 'content_op'];
            }

            $sort_spalte = 'idRegion';
            break;

        case 'Kontakt':
            $content = 'Kontakt';
            $active['i'] = 'active';
            $titel = 'Impressum, Kontakt & Datenschutz | opkatalog.de';
            $metaDescription = 'Impressum gemäß § 5 DDG, Kontaktmöglichkeiten, Datenschutzhinweise (DSGVO) und Bildlizenzen für opkatalog.de von Dr. med. Christian Rosch.';
            $headline['h2_left'] = 'Kontakt & Standort';
            $headline['h2_right'] = 'Impressum, Datenschutz & Lizenzen';
            $layout_box = ['left_right'];
            $content_left_right = ['content_map', 'content_image'];
            if (!is_logged_in()) {
                $layout['template'] = 'temp_login';
                $layout['is_wide_public'] = true;
                $metaRobots = 'index, follow';
                $canonicalUrl = $baseUrl . '/index.php?cont=Kontakt';
                $publicH1 = 'Impressum, Kontakt & Datenschutz';
            }
            break;

        default:
            $content = 'error';
            $layout['template'] = 'temp_login';
            $metaRobots = 'noindex, nofollow';
            $canonicalUrl = '';
            if ((string)$_GET['cont'] === '403') {
                http_response_code(403);
                $titel = 'Zugriff verweigert (403) – opkatalog.de';
                $text = '<h1 class="h3 fw-bold mb-2">Zugriff verweigert</h1><p class="mb-0">Für die angeforderte Ressource liegt keine Zugriffsberechtigung vor.</p>';
            } else {
                http_response_code(404);
                $titel = 'Seite nicht gefunden (404) – opkatalog.de';
                $text = '<h1 class="h3 fw-bold mb-2">Seite nicht gefunden</h1><p class="mb-0">Die angeforderte Seite existiert nicht oder wurde verschoben.</p>';
            }
            break;
    }
} elseif (!is_logged_in()) {
    $content = 'login2';
    $layout['template'] = 'temp_login';
    $active['demo'] = 'active';
    $text = $homeHeroText;
    $titel = 'opkatalog.de – Elektronischer OP-Katalog & Weiterbildungsübersicht';
    $metaDescription = 'Elektronischer OP-Katalog und Klinik-Dashboard für die chirurgische Weiterbildung nach BÄK MWBO 2018: Richtzahlen, Rotationen & Fortbildungen im Überblick.';
    $metaRobots = 'index, follow';
    $canonicalUrl = $baseUrl . '/';
    $jsonLd = $homeJsonLd;
} else {
    $content = 'home';
    $titel = 'opkatalog.de Weiterbildungsübersicht';
    $active['h'] = 'active';

    $layout['well'] = '';
    $layout['row'] = 'row g-4';
    $layout_box = ['block', 'block', 'block'];

    $headline_block = [
        '<a class="text-white text-decoration-none d-block stretched-link" href="index.php?cont=Stammdaten" title="Rotationen">Rotationen</a>',
        '<a class="text-white text-decoration-none d-block stretched-link" href="index.php?cont=Fortbildungen" title="Fortbildungen">Fortbildungen</a>',
        '<a class="text-white text-decoration-none d-block stretched-link" href="index.php?cont=Operationen" title="' . e($katalogLabel) . '">' . e($katalogLabel) . '</a>',
    ];
    $content_block = ['content_stamm', 'content_fort', 'content_op'];

    if (secure_content_anzeigen(['admin'])) {
        $layout_box[] = 'block';
        $headline_block[] = '<span title="Weiterbilder">Weiterbilder</span>';
        $content_block[] = 'content_user';
    }
}

/* HTML-Vorlage laden */
require __DIR__ . '/../templates/' . $layout['template'] . '.php';
