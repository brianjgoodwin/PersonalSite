  </main>

    <footer role="contentinfo">
      <div class="footer-inner page-grid">
        <div class="footer-card">
          <p>
            &copy; <?= date('Y') ?>
            <?= $site->footerText()->or($site->title())->html() ?>
          </p>

          <?php
          // Falls back to the hardcoded Privacy link when nothing is set in
          // the Panel, so the footer is never link-less on a fresh install.
          $footerLinks = $site->footerLinks()->toStructure();
          ?>

          <?php if ($footerLinks->count() > 0): ?>
            <?php foreach ($footerLinks as $item): ?>
              <?php
              // Three cases, in order: a real page, a site-relative path
              // such as a route (feed.xml -- NOT a page, so page() misses
              // it), or an absolute URL. The middle case must go through
              // url() or the href stays relative and breaks on sub-pages:
              // /posts/new-website would link to /posts/feed.xml.
              $link   = $item->link()->value();
              $target = page($link);

              if ($target) {
                  $href = $target->url();
              } elseif (Kirby\Toolkit\V::url($link) === true) {
                  $href = esc($link, 'attr');
              } else {
                  $href = url($link);
              }
              ?>
              <a href="<?= $href ?>"><?= $item->title()->html() ?></a>
            <?php endforeach ?>
          <?php else: ?>
            <a href="<?= url('privacy') ?>">Privacy</a>
          <?php endif ?>
        </div>
      </div>
    </footer>
</body>
</html>
