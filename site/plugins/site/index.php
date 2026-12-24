<?php

/**
 * Site Plugin
 *
 * - Custom Panel Dashboard: Two-column layout with recent content sections
 * - Cache Invalidation: Automatically clears page cache on content changes
 *
 * Note: Cache invalidation currently flushes entire cache on any change.
 * Consider implementing selective invalidation for better performance on larger sites.
 */

Kirby::plugin('brianjgoodwin/site', [

    // Custom Site Blueprint
    'blueprints' => [
        'site' => __DIR__ . '/../../blueprints/site.php'
    ],

    // Cache Invalidation Hooks
    'hooks' => [
        // Clear cache when any page is updated
        'page.update:after' => function ($newPage, $oldPage) {
            try {
                if ($cache = kirby()->cache('pages')) {
                    $cache->flush();
                }
            } catch (Exception $e) {
                error_log('Cache flush failed during page update: ' . $e->getMessage());
            }
        },

        'page.create:after' => function ($page) {
            try {
                if ($cache = kirby()->cache('pages')) {
                    $cache->flush();
                }
            } catch (Exception $e) {
                error_log('Cache flush failed during page creation: ' . $e->getMessage());
            }
        },

        'page.delete:after' => function ($page) {
            try {
                if ($cache = kirby()->cache('pages')) {
                    $cache->flush();
                }
            } catch (Exception $e) {
                error_log('Cache flush failed during page deletion: ' . $e->getMessage());
            }
        },

        'page.changeStatus:after' => function ($newPage, $oldPage) {
            try {
                if ($cache = kirby()->cache('pages')) {
                    $cache->flush();
                }
            } catch (Exception $e) {
                error_log('Cache flush failed during status change: ' . $e->getMessage());
            }
        },

        // Clear cache when files are uploaded/changed
        'file.create:after' => function ($file) {
            try {
                if ($cache = kirby()->cache('pages')) {
                    $cache->flush();
                }
            } catch (Exception $e) {
                error_log('Cache flush failed during file creation: ' . $e->getMessage());
            }
        },

        'file.update:after' => function ($newFile, $oldFile) {
            try {
                if ($cache = kirby()->cache('pages')) {
                    $cache->flush();
                }
            } catch (Exception $e) {
                error_log('Cache flush failed during file update: ' . $e->getMessage());
            }
        },

        'file.delete:after' => function ($file) {
            try {
                if ($cache = kirby()->cache('pages')) {
                    $cache->flush();
                }
            } catch (Exception $e) {
                error_log('Cache flush failed during file deletion: ' . $e->getMessage());
            }
        },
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
