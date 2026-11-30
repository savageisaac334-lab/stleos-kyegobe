<?php
require_once _DIR_ . '/includes/db.php';   // gives us $pdo
$local = in_array(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '', array('127.0.0.1', '::1'), true);
if (!$local) { http_response_code(404); exit('Not found'); }
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$tables = array('news_categories', 'bulletins');
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Database Test | St. Leo's College Kyegobe</title>
<style>
 :root{--green:#1f6b3f;--deep:#14472b;--soft:#e6f0e9;--gold:#d9a521;--gdeep:#b8870f;--light:#eef0ee;--ink:#2b322e}
 body{margin:0;font-family:Arial,sans-serif;color:var(--ink);background:var(--light);line-height:1.6}
 header{background:var(--deep);color:#fff;padding:1.4rem 5%;border-bottom:5px solid var(--gold)}
 header h1{margin:0;font-size:1.5rem} main{width:min(1000px,92%);margin:1.4rem auto;display:grid;gap:1.2rem}
 .card{background:#fff;border-radius:6px;box-shadow:0 1px 3px rgba(0,0,0,.18);padding:1.2rem;border-top:5px solid var(--green)}
 h2{margin:0 0 .6rem;font-size:1.15rem;color:var(--deep)} table{width:100%;border-collapse:collapse;font-size:.92rem}
 th{text-align:left;background:var(--soft);color:var(--deep);padding:.5rem} td{padding:.5rem;border-bottom:1px solid var(--light)}
 .ok{color:var(--green);font-weight:700} .bad{color:var(--gdeep);font-weight:700} .scroll{overflow-x:auto}
</style></head>
<body>
<header><h1>Database Connection Test</h1><p style="margin:.2rem 0 0">St. Leo's College Kyegobe</p></header>
<main>
  <div class="card">
    <h2 class="ok">Connected successfully</h2>
    <p>Database: <strong><?= h($pdo->query('SELECT DATABASE()')->fetchColumn()) ?></strong>
       | MySQL: <strong><?= h($pdo->query('SELECT VERSION()')->fetchColumn()) ?></strong></p>
  </div>
<?php foreach ($tables as $t): ?>
  <div class="card">
  <?php try {
      $cols = $pdo->query('SHOW COLUMNS FROM ' . $t . '')->fetchAll();
      $count = (int)$pdo->query('SELECT COUNT(*) FROM ' . $t . '')->fetchColumn(); ?>
    <h2>Table: <?= h($t) ?> (<?= $count ?> rows)</h2>
    <div class="scroll"><table>
      <tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>
      <?php foreach ($cols as $c): ?>
      <tr><td><strong><?= h($c['Field']) ?></strong></td><td><?= h($c['Type']) ?></td><td><?= h($c['Null']) ?></td><td><?= h($c['Key']) ?></td><td><?= h($c['Default']) ?></td><td><?= h($c['Extra']) ?></td></tr>
      <?php endforeach; ?>
    </table></div>
  <?php } catch (PDOException $ex) { ?>
    <h2 class="bad">Table <?= h($t) ?> not found</h2><p><?= h($ex->getMessage()) ?></p>
  <?php } ?>
  </div>
<?php endforeach; ?>
  <div class="card">
    <h2>JOIN test: bulletins with their category</h2>
  <?php try {
      $st = $pdo->prepare('SELECT b.id, b.title, b.published_date, c.name AS category
                           FROM bulletins b INNER JOIN news_categories c ON c.id = b.category_id
                           ORDER BY b.published_date DESC, b.id DESC');
      $st->execute();
      $data = $st->fetchAll(); ?>
    <div class="scroll"><table>
      <tr><th>ID</th><th>Title</th><th>Category</th><th>Published</th></tr>
      <?php foreach ($data as $r): ?>
      <tr><td><?= (int)$r['id'] ?></td><td><?= h($r['title']) ?></td><td><?= h($r['category']) ?></td><td><?= h($r['published_date']) ?></td></tr>
      <?php endforeach; ?>
    </table></div>
    <p class="ok">JOIN ran with a prepared statement.</p>
  <?php } catch (PDOException $ex) { ?>
    <p class="bad">JOIN failed: <?= h($ex->getMessage()) ?></p>
  <?php } ?>
  </div>
</main>
</body></html>