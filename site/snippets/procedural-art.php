<?php
/**
 * Procedural Art Sidebar
 *
 * Generates canvas-based geometric art using the current page's theme color
 * Uses page URL as seed for consistency across visits
 *
 * Features:
 * - Grid-influenced composition with 15-40 shapes
 * - Mix of circles and rotated squares
 * - Theme color dominant (70%) with palette accents (30%)
 * - Page-seeded randomness (same art on each visit to same page)
 * - Height adapts to primary column content on desktop
 * - Fixed max-height (3X base-unit) on mobile
 */

// Get current section for theme color
if ($page->isHomePage()) {
    $section = $page;
} else {
    $section = $page;
    while ($section->parent() && !$section->parent()->isHomePage()) {
        $section = $section->parent();
    }
}
$sectionSlug = $section->slug();

// Generate seed from page URL for consistency
$seed = crc32($page->url());

// Cache busting for procedural art JS
$artJsPath = kirby()->root('assets') . '/js/snippets/procedural-art.js';
$artJsVersion = file_exists($artJsPath) ? filemtime($artJsPath) : '1';
$artJsUrl = url('assets/js/snippets/procedural-art.js') . '?v=' . $artJsVersion;
?>

<?php
/**
 * aria-hidden because the art is purely decorative: generated geometry
 * seeded from the page, carrying no information. Without it the canvas
 * appears in the accessibility tree as an unnamed "Canvas" node, which is
 * noise for screen reader users and a WCAG 1.1.1 problem (non-text content
 * with no text alternative and no decorative marking).
 *
 * Applied to the container rather than the canvas so the whole decorative
 * block is excluded in one place.
 */
?>
<div class="art-container" data-section="<?= esc($sectionSlug, 'attr') ?>" data-seed="<?= esc($seed, 'attr') ?>" aria-hidden="true">
  <canvas id="art-canvas"></canvas>
</div>

<script defer src="<?= $artJsUrl ?>"></script>
