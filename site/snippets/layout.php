<?php
/**
 * Unified Layout Snippet
 *
 * Based on prototype's relational grid system
 * Supports flexible primary/secondary column content
 *
 * Usage:
 *   snippet('layout', [
 *     'primary' => function() {
 *       // Primary column content
 *     },
 *     'secondary' => function() {
 *       // Secondary column content (optional)
 *     },
 *     'showBreadcrumb' => true,
 *     'layoutClass' => 'layout-one-column', // Optional layout modifier class
 *   ])
 *
 * NOTE: omitting 'secondary' does NOT make the primary column full width.
 * .page-grid-wide sets fixed 1fr 1fr tracks (index.css:183) and .col-primary
 * is pinned to grid-column 1 (index.css:715), so the primary would sit in the
 * left half with the right half empty. An earlier version of this comment
 * claimed otherwise; checked against the CSS, not assumed.
 *
 * Every current caller passes a 'secondary', so that path has never run. For
 * a genuinely full-width page, pass 'layoutClass' => 'layout-one-column',
 * which has real CSS behind it (index.css:1247).
 */

$showBreadcrumb = $showBreadcrumb ?? false;
$primary = $primary ?? null;
$secondary = $secondary ?? null;
$layoutClass = $layoutClass ?? '';
?>

<div class="site-main page-grid-wide <?= esc($layoutClass, 'attr') ?>">
  <?php if ($showBreadcrumb): ?>
    <?php snippet('breadcrumb') ?>
  <?php endif ?>

  <div class="col-primary flow">
    <?php if (is_callable($primary)): ?>
      <?php $primary() ?>
    <?php endif ?>
  </div>

  <?php if ($secondary):
    // Render the secondary column to a buffer first, so we can tell whether
    // it actually produced content.
    //
    // WHY: <aside> is a `complementary` landmark. default.php passes a
    // 'secondary' closure whose entire body is an HTML comment, purely to
    // hold the grid column open -- which put an empty, unnamed
    // `complementary` landmark in the accessibility tree on /privacy. Empty
    // landmarks are noise for anyone navigating by landmark (WCAG 1.3.1).
    //
    // A <div> occupies the same grid cell with no landmark semantics, so the
    // layout is identical either way.
    //
    // "Content" here means content ASSISTIVE TECH CAN SEE. Stripped before
    // the test: HTML comments (default.php's spacer), <script> tags, and any
    // aria-hidden subtree -- on /posts and /projects the only thing in this
    // column is the aria-hidden decorative canvas plus its script tag, which
    // is an empty landmark as far as a screen reader is concerned even
    // though the markup is not empty.
    ob_start();
    if (is_callable($secondary)) {
        $secondary();
    }
    $secondaryHtml = ob_get_clean();

    $visible = $secondaryHtml;
    $visible = preg_replace('/<!--.*?-->/s', '', $visible);
    $visible = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $visible);
    // Drop whole elements marked aria-hidden="true" (non-nested is enough
    // here; the decorative art container has no aria-hidden descendants).
    $visible = preg_replace('/<(\w+)\b[^>]*aria-hidden\s*=\s*"true"[^>]*>.*?<\/\1>/is', '', $visible);
    // Self-closing / void elements carrying aria-hidden.
    $visible = preg_replace('/<\w+\b[^>]*aria-hidden\s*=\s*"true"[^>]*\/?>/is', '', $visible);

    $secondaryHasContent = trim(strip_tags($visible)) !== ''
        || preg_match('/<img\b/i', $visible) === 1;
    $secondaryTag = $secondaryHasContent ? 'aside' : 'div';
  ?>
  <<?= $secondaryTag ?> class="col-secondary">
    <?= $secondaryHtml ?>
  </<?= $secondaryTag ?>>
  <?php endif ?>
</div>
