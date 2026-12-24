<?php

/**
 * Site Plugin
 *
 * - Custom site blueprint
 * - Cache invalidation: flushes the rendered-page cache on any content change
 * - Static security headers (see the 'route:after' hook for why they live here)
 */

Kirby::plugin('brianjgoodwin/site', [

    // Custom Site Blueprint
    'blueprints' => [
        'site' => __DIR__ . '/../../blueprints/site.php'
    ],

    // Cache Invalidation Hooks
    //
    // Every content change flushes the whole rendered-page cache. The site has
    // about seven pages, so a full flush costs one rebuild per page on next
    // visit -- cheaper than the bookkeeping selective invalidation would need
    // (a post appears on /, /posts and its own URL, so "flush just that page"
    // is wrong anyway).
    //
    // NOT a 'page.*:after' wildcard. That would also match 'page.render:after',
    // which Kirby fires INSIDE the render closure in Page.php:987, immediately
    // before writing the result to cache. Flushing there empties the cache on
    // every uncached page view, so it would never hold more than one entry.
    // Verified in kirby/src/Cms/Page.php, not assumed.
    //
    // The list below is every content-mutating event Kirby triggers, taken
    // from the commit() calls in Cms/PageActions.php and Cms/FileActions.php.
    // An earlier version named only four of the page events and three of the
    // file ones, so renaming a page, changing its template or replacing a file
    // left stale HTML served.
    'hooks' => array_fill_keys([
        'page.changeNum:after',
        'page.changeSlug:after',
        'page.changeStatus:after',
        'page.changeTemplate:after',
        'page.changeTitle:after',
        'page.create:after',
        'page.delete:after',
        'page.duplicate:after',
        'page.move:after',
        'page.update:after',
        'file.changeName:after',
        'file.changeTemplate:after',
        'file.create:after',
        'file.delete:after',
        'file.replace:after',
        'file.update:after',
    ], function () {
        try {
            kirby()->cache('pages')->flush();
        } catch (Throwable $e) {
            error_log('Page cache flush failed: ' . $e->getMessage());
        }
    }) + [
        /**
         * Static security headers.
         *
         * WHY HERE AND NOT IN config.php
         * Kirby has no 'headers' config option. A 'headers' => [...] array in
         * config.php is parsed and silently ignored -- the only place Kirby
         * reads options['headers'] is Http/Remote.php, for OUTGOING requests.
         * The site served no security headers at all until this hook existed.
         *
         * WHY ONLY STATIC VALUES
         * An earlier version of this hook also set Cache-Control, with tiers
         * per template, a credential guard and 404 handling. It was removed:
         * every bug found in review lived in that branching, because getting
         * it right requires knowing that Kirby's injected headers LOSE to
         * custom ones (Responder.php:285), that this hook runs before render
         * so Responder::isPrivate() is not yet meaningful, and that cache
         * hits replay frozen headers. Kirby handles Cache-Control correctly
         * on its own, including private responses. This site is small enough
         * that its defaults are fine.
         *
         * Everything below is a constant. There is no request-dependent
         * logic, so there is nothing to get backwards.
         *
         * These belong in nginx long term (add_header ... always), which also
         * covers static assets and error pages PHP never renders.
         */
        'route:after' => function ($route, $path, $method, $result, $final) {
            // Only the final routing pass; a NextRouteException produces
            // earlier non-final passes.
            if ($final !== true) {
                return $result;
            }

            try {
                $response = kirby()->response();

                // X-XSS-Protection is deliberately absent: deprecated, ignored
                // by current browsers, and the filter was itself an info-leak
                // vector. A strict script-src does this job properly.
                $response->header('X-Frame-Options', 'SAMEORIGIN');
                $response->header('X-Content-Type-Options', 'nosniff');
                $response->header('Referrer-Policy', 'strict-origin-when-cross-origin');

                // script-src and style-src are 'self' with NO 'unsafe-inline'.
                // That is the directive that actually stops injected script,
                // and it is only possible because this site has zero inline
                // <script>, <style>, style="" or on*="" -- verified against
                // rendered output, not just the templates.
                //
                // Adding any inline script or style later fails in the browser
                // console, not on the server. Prefer a nonce or hash over
                // reintroducing 'unsafe-inline'.
                //
                // img-src excludes https: on purpose: a permissive img-src is
                // a working exfiltration channel for injected markup, and
                // nothing here hot-links images.
                //
                // frame-src 'none': no iframes and no (video:) KirbyTags
                // exist. Add an origin back if you ever embed something.
                //
                // The Panel is unaffected -- it serves its own CSP and its
                // response headers take precedence over these.
                $response->header('Content-Security-Policy', implode('; ', [
                    "default-src 'self'",
                    "script-src 'self'",
                    "style-src 'self'",
                    "img-src 'self' data:",
                    "font-src 'self' data:",
                    "frame-src 'none'",
                    "connect-src 'self'",
                    "object-src 'none'",
                    "base-uri 'self'",
                    "form-action 'self'",
                    "frame-ancestors 'self'",
                    "upgrade-insecure-requests",
                ]));
            } catch (Throwable $e) {
                // Never let a header failure take down the page.
                error_log('Security header hook failed: ' . $e->getMessage());
            }

            return $result;
        }
    ]
]);
