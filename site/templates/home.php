<?php snippet('header') ?>

<?php
/**
 * Home — two containers, bespoke grid.
 *
 * Does not use snippet('layout'): that snippet emits one grid with a fixed
 * primary/secondary shape, and /home needs two containers with mirrored
 * asymmetric tracks (2/3 + 1/3, then 1/3 + 2/3). Same reasoning as
 * article.php.
 *
 *   container A   title spans; intro (2/3) | aside (1/3)
 *   container B   card buttons (1/3) | recent posts (2/3)
 *
 * Mobile stacks everything in DOM order, which is reading order.
 */
$asideMode = $page->asideMode()->or('none')->value();
$recentPosts = page('posts') ? page('posts')->children()->listed()->flip()->limit(3) : null;
?>

<div class="home-container home-grid-a">

  <h1 class="home-title"><?= $page->title()->html() ?></h1>

  <div class="home-intro flow">
    <?= $page->body()->kirbytext() ?>
  </div>

  <?php if ($asideMode !== 'none'): ?>
    <aside class="home-aside home-aside--<?= esc($asideMode, 'attr') ?>" aria-hidden="true">
      <?php if ($asideMode === 'image' && $image = $page->asideImage()->toFile()): ?>
        <img src="<?= $image->url() ?>" alt="<?= $image->alt()->html() ?>" loading="lazy">
      <?php endif ?>
    </aside>
  <?php endif ?>

</div>

<div class="home-container home-grid-b">

  <nav class="home-cards" aria-label="Site sections">
    <h2 class="visually-hidden">Explore the site</h2>
    <?php foreach ($page->cardButtons()->toStructure() as $button): ?>
      <?php
      // Three cases, in order: a real page, a site-relative path such as a
      // route, or an absolute URL. The middle case must go through url() or
      // the href stays relative and resolves against the current page.
      $link   = $button->link()->value();
      $target = page($link);

      if ($target) {
          $href = $target->url();
      } elseif (Kirby\Toolkit\V::url($link) === true) {
          $href = esc($link, 'attr');
      } else {
          $href = url($link);
      }
      ?>
      <a href="<?= $href ?>" class="card">
        <h3 class="card-title"><?= $button->title()->html() ?></h3>
        <?php if ($button->description()->isNotEmpty()): ?>
          <p class="card-description"><?= $button->description()->html() ?></p>
        <?php endif ?>
      </a>
    <?php endforeach ?>
  </nav>

  <section class="home-recent" aria-label="Recent posts">
    <h2 class="home-recent-heading">Recent Posts</h2>
    <?php if ($recentPosts && $recentPosts->count() > 0): ?>
      <?php foreach ($recentPosts as $post): ?>
        <article class="home-post flow">
          <h3 class="home-post-title">
            <a href="<?= $post->url() ?>"><?= $post->title()->html() ?></a>
          </h3>
          <?php if ($post->date()->isNotEmpty()): ?>
            <time class="home-post-date" datetime="<?= $post->date()->toDate('c') ?>">
              <?= $post->date()->toDate('F j, Y') ?>
            </time>
          <?php endif ?>
          <div class="home-post-body">
            <?= $post->body()->kirbytext() ?>
          </div>
        </article>
      <?php endforeach ?>
    <?php else: ?>
      <p class="home-recent-empty">No posts yet.</p>
    <?php endif ?>
  </section>

</div>

<?php snippet('footer') ?>
