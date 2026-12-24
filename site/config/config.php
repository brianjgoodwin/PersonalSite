<?php

/**
 * Is this the real production server?
 *
 * ALLOWLIST, not a denylist: production must be named explicitly, so any
 * unrecognised hostname gets the safe behaviour by construction. This was
 * originally written because the git-content plugin armed auto-commit and
 * auto-push on any hostname that was not localhost — binding a dev server
 * to a LAN IP was enough to arm it. That plugin is gone, but the shape is
 * worth keeping: a dev host should never be mistaken for production.
 *
 * Currently consumed by the draft preview route below, which refuses to
 * register in production.
 *
 * These must match the server's SERVER_NAME exactly. A mismatch fails
 * safe (treated as non-production), which is the right direction but is
 * silent — so check here first if production-only behaviour goes missing
 * after a deploy.
 *
 * SERVER_NAME comes from the server config rather than the Host header, so
 * it is not attacker-controlled the way HTTP_HOST would be.
 */
$productionHosts = ['brianjgoodwin.net', 'www.brianjgoodwin.net'];
$isProduction = in_array($_SERVER['SERVER_NAME'] ?? '', $productionHosts, true);

/**
 * Is this a local development host?
 *
 * A SECOND allowlist, deliberately not just !$isProduction. Debug output
 * leaks file paths and config values, so it must never be enabled by
 * default -- an unrecognised hostname has to fail CLOSED for debug, while
 * $isProduction fails closed only for production-only behaviour.
 *
 * Using !$isProduction for debug would fail OPEN: bind the dev server to a
 * LAN IP, or misconfigure SERVER_NAME after a deploy, and stack traces go
 * public. Requiring an explicit dev hostname makes an unknown host safe on
 * both axes -- no debug, and no page cache (merely slower, never leaky).
 */
$devHosts = ['localhost', '127.0.0.1', '::1'];
$isDev = in_array($_SERVER['SERVER_NAME'] ?? '', $devHosts, true);

return [
    // Debug mode - shows detailed errors.
    // Dev hosts only, via an explicit allowlist: see $devHosts above.
    'debug' => $isDev,

    // Byline shown on articles. Single-author site, so this is a config
    // value rather than a per-page field. Promote to a site.txt field if
    // it ever needs to be Panel-editable or vary by post.
    'site.author' => 'Brian Goodwin',


    // Routes
    'routes' => [
        [
            'pattern' => 'sitemap.xml',
            'method' => 'GET',
            'action'  => function() {
                $sitemap = snippet('sitemap', [], true);
                return new Kirby\Cms\Response($sitemap, 'application/xml');
            }
        ],
        [
            'pattern' => 'feed.xml',
            'method' => 'GET',
            'action'  => function() {
                $feed = snippet('feed', [], true);
                return new Kirby\Cms\Response($feed, 'application/xml');
            }
        ],
        [
            'pattern' => 'feed',
            'method' => 'GET',
            'action'  => function() {
                return go('feed.xml', 301);
            }
        ],
        [
            'pattern' => 'documentation(.*)',
            'action'  => function() {
                // Block all frontend access to documentation pages
                // These are Panel-only pages for internal documentation
                return kirby()->site()->errorPage();
            }
        ],

        // Draft preview, non-production only.
        //
        // Test posts live in content/2_posts/_drafts/ so they stay out of
        // the sitemap, the RSS feed and the /posts index. But Kirby gives a
        // draft no preview URL without an authenticated Panel session, which
        // makes test content awkward to view while doing layout work on a
        // throwaway `php -S` server.
        //
        // /draft/posts/synthetic-1500 renders that draft. The route is not
        // registered at all in production, and it still refuses anything
        // that is not actually a draft.
        [
            'pattern' => 'draft/(:all)',
            'action'  => function (string $path) use ($isProduction) {
                if ($isProduction === true) {
                    return kirby()->site()->errorPage();
                }

                $page = kirby()->site()->index(true)->find($path);

                return $page && $page->isDraft()
                    ? $page->render()
                    : kirby()->site()->errorPage();
            }
        ]
    ],

    // Panel
    //
    // vue.compiler => false loads Vue's runtime-only build instead of the one
    // with the template compiler (Panel/Assets.php:349). Smaller download, and
    // no runtime template compilation. Verified active: /panel/login requests
    // vue.runtime.esm.min.js.
    //
    // A 'vueDevtools' => false key used to sit here too. It was removed: the
    // string "vueDevtools" appears nowhere in the vendored Kirby tree, so it
    // was never read by anything. Same failure as the old 'headers' block --
    // a config key that reads as a security measure and does nothing.
    'panel' => [
        'vue.compiler' => false
    ],

    // Markdown Safe Mode - Disabled to allow KirbyTags (image, video, etc) to render
    // KirbyTags generate HTML that needs to be rendered, not escaped
    'markdown' => [
        'safe' => false
    ],

    // Sitemap Configuration
    // Pages to exclude from sitemap.xml
    'sitemap.ignore' => ['error', 'documentation'],

    // Page Caching - Improves performance by caching rendered pages.
    //
    // OFF on dev hosts. The cache stores rendered HTML and serves it without
    // re-running the template, so an edit to a template or snippet has no
    // visible effect until the cache is flushed -- which reads exactly like
    // the change was reverted. Not worth the confusion locally.
    'cache' => [
        'pages' => [
            'active' => !$isDev,
            // Never serve a cached page to a logged-in user.
            //
            // Kirby already avoids caching responses it detects as private
            // after render (Page.php:949 -> Responder::isPrivate), and it
            // already skips the cache for non-GET requests, query data and
            // params (Page.php:554-590). This closure only adds the check
            // Kirby cannot make early: that a user is logged in right now.
            // Redundant with Kirby's own guard, kept because it fails closed
            // and costs one method call.
            //
            // Two branches were removed from this closure:
            //
            //   - A check for $page->isPanel(). No Kirby model has an
            //     isPanel() method -- method_exists() returned false, so the
            //     branch could never run. Panel requests do not route through
            //     the page cache anyway.
            //
            //   - A check for the 'feed' and 'sitemap.xml' templates. Both
            //     URLs are served by custom routes (see 'routes' above), which
            //     return a Response directly and never touch the page cache.
            //     The branch guarded something that was already impossible.
            //
            // Verified by inspection at runtime, not assumed.
            'ignore' => function ($page) {
                return kirby()->user() !== null;
            }
        ]
    ],

    // HTTP Headers
    //
    // NOTE: Kirby has NO 'headers' config option. A large 'headers' => [...]
    // array used to live here, setting Cache-Control, CSP, X-Frame-Options
    // and friends. It never did anything: the only place Kirby reads
    // options['headers'] is Http/Remote.php, which is for OUTGOING requests
    // Kirby makes, not responses it sends. The site served no security
    // headers at all while this config read as though it did.
    //
    // Security headers (CSP and three static ones) are now set in
    // site/plugins/site/index.php on the 'route:after' hook.
    //
    // Cache-Control is deliberately NOT set anywhere. Kirby handles it
    // itself, correctly, including private/authenticated responses. An
    // earlier version of this file specified four cache tiers by template;
    // it never ran, and when reimplemented as a hook it was the source of
    // every bug found in review. Not worth the complexity on a site this
    // size.
    //
    // Longer term the security headers belong in the nginx config, which
    // also covers static assets and error pages that PHP never renders.

    // Used by the draft preview route above. Kept after the git-content
    // plugin was removed; it is a general "are we on the real server?"
    // flag, not plugin-specific.
    //
    // See $isProduction at the top of this file.
    'isProduction' => $isProduction,
];
