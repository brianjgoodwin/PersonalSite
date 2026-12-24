<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">
    <?php
    // Determine the current section (top-level page) for theming.
    // Computed here rather than before <body> so the theme-color meta can
    // use it — iOS tints its own browser chrome from that value, which is
    // what keeps the footer colour from stopping at a white band.
    //
    // No special case for the home page: its parent() is null, so the loop
    // body never runs and $section stays $page. An earlier version had an
    // if/else whose two arms did the same thing. Checked against all pages
    // in the site index, not assumed.
    $section = $page;
    while ($section->parent() && !$section->parent()->isHomePage()) {
        $section = $section->parent();
    }
    $sectionSlug = $section->slug();

    // theme-color must be a literal in the HTML, so PHP needs the value —
    // but it reads it out of index.css rather than keeping a copy, so the
    // palette cannot drift. Falls back to home red if the stylesheet is
    // unreadable or the variable is renamed, which matches what the CSS
    // itself does (--color-section defaults to var(--color-home), see
    // index.css:121). Sections outside the five themed ones (privacy, now,
    // documentation, error) take that fallback by design.
    //
    // Costs ~0.09ms per request, measured. Kept over a hardcoded PHP map
    // because a second copy of the palette is the thing that drifts.
    $themeColor = (function () use ($sectionSlug) {
        $colors = [];
        $css = @file_get_contents(kirby()->root('assets') . '/css/index.css');
        if ($css !== false && preg_match_all(
            '/--color-([a-z]+)\s*:\s*(#[0-9A-Fa-f]{3,8})\s*;/',
            $css,
            $m,
            PREG_SET_ORDER
        )) {
            foreach ($m as $match) {
                $colors[$match[1]] = $match[2];
            }
        }
        return $colors[$sectionSlug] ?? $colors['home'] ?? '#E03A3E';
    })();
    ?>
    <!-- viewport-fit=cover makes env(safe-area-inset-*) resolve to real
         values, so the footer can extend under the home indicator -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="<?= $themeColor ?>">
    <title><?= $page->title()->html() ?> | <?= $site->title()->html() ?></title>
    <?php
    // Cache busting: use file modification time as version
    $cssPath = kirby()->root('assets') . '/css/index.css';
    $cssVersion = file_exists($cssPath) ? filemtime($cssPath) : '1';
    $cssUrl = url('assets/css/index.css') . '?v=' . $cssVersion;

    $menuJsPath = kirby()->root('assets') . '/js/menu.js';
    $menuJsVersion = file_exists($menuJsPath) ? filemtime($menuJsPath) : '1';
    $menuJsUrl = url('assets/js/menu.js') . '?v=' . $menuJsVersion;

    $breadcrumbJsPath = kirby()->root('assets') . '/js/breadcrumb-nav.js';
    $breadcrumbJsVersion = file_exists($breadcrumbJsPath) ? filemtime($breadcrumbJsPath) : '1';
    $breadcrumbJsUrl = url('assets/js/breadcrumb-nav.js') . '?v=' . $breadcrumbJsVersion;

    // Gallery JavaScript (only load on project pages)
    $galleryJsPath = kirby()->root('assets') . '/js/gallery.js';
    $galleryJsVersion = file_exists($galleryJsPath) ? filemtime($galleryJsPath) : '1';
    $galleryJsUrl = url('assets/js/gallery.js') . '?v=' . $galleryJsVersion;
    $isProjectPage = $page->intendedTemplate()->name() === 'project';
    ?>

    <!-- Preload critical CSS for faster rendering -->
    <link rel="preload" href="<?= $cssUrl ?>" as="style">

    <!-- Versioned assets with automatic cache busting -->
    <link href="<?= $cssUrl ?>" rel="stylesheet">
    <script defer src="<?= $menuJsUrl ?>"></script>
    <script defer src="<?= $breadcrumbJsUrl ?>"></script>
    <?php if ($isProjectPage): ?>
    <script defer src="<?= $galleryJsUrl ?>"></script>
    <?php endif ?>

</head>
<body data-section="<?= esc($sectionSlug, 'attr') ?>">
    <!-- Skip link - first focusable element for keyboard users -->
    <a href="#main-content" class="skip-link">Skip to main content</a>

    <!-- Live region for screen reader announcements -->
    <div aria-live="polite" aria-atomic="true" class="sr-only" id="menu-status"></div>

    <header class="header page-grid">
        <a class="logo" href="<?= $site->url() ?>" <?= $page->isHomePage() ? 'aria-current="page"' : '' ?>><?= $site->title()->html() ?></a>

        <!-- Mobile menu toggle button -->
        <button class="menu-toggle" aria-expanded="false" aria-controls="main-menu" aria-label="Toggle navigation menu">
            <span class="menu-toggle-icon" aria-hidden="true"></span>
        </button>

        <nav class="menu" id="main-menu" aria-label="Main">
            <ul>
                <?php foreach ($site->children()->listed() as $item): ?>
                <li>
                    <?php
                    /**
                     * aria-current must be "page" on exactly ONE element.
                     *
                     * isOpen() is true for the current page AND its
                     * ancestors, so on /posts/new-website this marked the
                     * /posts nav link as aria-current="page" while the
                     * breadcrumb marked the article itself -- two elements
                     * claiming to be the current page, one of them wrong.
                     * Verified by curl: two matches before, one after.
                     *
                     * "true" is the correct value for an ancestor: it means
                     * "within the current context" rather than "is the
                     * current page". The CSS matches both values so the
                     * section highlight still shows on child pages.
                     */
                    if ($item->isActive()) {
                        $current = 'aria-current="page"';
                    } elseif ($item->isOpen()) {
                        $current = 'aria-current="true"';
                    } else {
                        $current = '';
                    }
                    ?>
                    <a
                        href="<?= $item->url() ?>"
                        <?= $current ?>
                    >
                        <?= $item->title()->html() ?>
                    </a>
                </li>
                <?php endforeach ?>
            </ul>
        </nav>

    </header>
    <main id="main-content">