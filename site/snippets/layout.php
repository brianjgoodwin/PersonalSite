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

  <?php if ($secondary): ?>
  <aside class="col-secondary">
    <?php if (is_callable($secondary)): ?>
      <?php $secondary() ?>
    <?php endif ?>
  </aside>
  <?php endif ?>
</div>
