<?php
$current = 'news';
$page_title = 'News & Updates';
require __DIR__ . '/includes/header.php';
$all = load_json('news', array());
usort($all, function ($a, $b) { return strcmp($b['date'], $a['date']); });
$cats = array('Academics & UNEB', 'Sports', 'School Life');
$sel = isset($_GET['cat']) ? $_GET['cat'] : 'all';
if ($sel !== 'all' && !in_array($sel, $cats, true)) { $sel = 'all'; }
$list = array();
foreach ($all as $n) { if ($sel === 'all' || $n['category'] === $sel) { $list[] = $n; } }
?>
<section class="page-hero" style="background-image:url('assets/img/img24.jpg')">
  <div class="slide-shade"></div>
  <div class="wrap"><h1>News &amp; Updates</h1><p>Academic achievements, UNEB preparations, sports and the vibrant life of our school community.</p></div>
</section>

<section class="section">
  <div class="wrap">
    <div class="filters">
      <a class="filter<?= $sel === 'all' ? ' is-active' : '' ?>" href="news.php">All News</a>
      <?php foreach ($cats as $c): ?><a class="filter<?= $sel === $c ? ' is-active' : '' ?>" href="news.php?cat=<?= urlencode($c) ?>"><?= e($c) ?></a><?php endforeach; ?>
    </div>
    <?php if (!$list): ?><p class="center">No news has been published in this category yet.</p><?php endif; ?>
    <?php foreach ($list as $i => $n): ?>
    <article class="story<?= $i % 2 ? ' flip' : '' ?>" id="n<?= (int)$n['id'] ?>">
      <div class="story-img"><img src="<?= e($n['image']) ?>" alt="<?= e($n['title']) ?>" loading="lazy"></div>
      <div class="story-text">
        <span class="tag"><?= e($n['category']) ?></span>
        <h2><?= e($n['title']) ?></h2>
        <small><?= e(fmt_date($n['date'])) ?></small>
        <?php foreach (preg_split('/\n\s*\n/', trim($n['body'])) as $para): ?><p><?= nl2br(e($para)) ?></p><?php endforeach; ?>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
