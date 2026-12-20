<?php
require 'inc/bootstrap.php';
require 'inc/layout.php';

current_round(); // 시간 지난 라운드가 있으면 여기서도 정리

$perPage = 12;
$page = max(1, (int)($_GET['page'] ?? 1));
$q = trim($_GET['q'] ?? '');

$where = 'r.ended_at IS NOT NULL';
$types = '';
$params = [];
if ($q !== '') {
    $where .= ' AND t.title LIKE ?';
    $types .= 's';
    $params[] = '%' . $q . '%';
}

$total = db_one("SELECT COUNT(*) AS c FROM rounds r JOIN topics t ON t.id = r.topic_id WHERE $where", $types, $params);
$pages = max(1, (int)ceil($total['c'] / $perPage));
$offset = ($page - 1) * $perPage;

$rounds = db_all(
    "SELECT r.id, t.title, r.started_at, r.ended_at, r.end_reason,
            COUNT(p.id) AS pixels, COUNT(DISTINCT p.user_id) AS people
     FROM rounds r
     JOIN topics t ON t.id = r.topic_id
     LEFT JOIN pixels p ON p.round_id = r.id
     WHERE $where
     GROUP BY r.id, t.title, r.started_at, r.ended_at, r.end_reason
     ORDER BY r.ended_at DESC
     LIMIT $perPage OFFSET $offset",
    $types,
    $params
);
$grids = round_grids(array_column($rounds, 'id'));

page_header('갤러리', 'gallery');
?>
<section class="gallery">
  <div class="page-head">
    <div>
      <span class="eyebrow">다같이 완성한 그림들</span>
      <h1 class="pix">갤러리</h1>
    </div>
    <form class="search" method="get">
      <input name="q" value="<?= h($q) ?>" placeholder="주제로 찾기 (예: 고양이)">
      <button class="btn small">찾기</button>
    </form>
  </div>

  <?php if (!$rounds): ?>
    <div class="card empty-big">
      <p class="pix"><?= $q !== '' ? "'" . h($q) . "' 그림이 아직 없어요." : '아직 완성된 그림이 없어요.' ?></p>
      <a class="btn" href="index.php">첫 그림 그리러 가기</a>
    </div>
  <?php else: ?>
    <div class="frames">
      <?php foreach ($rounds as $r):
          $mins = max(1, round((strtotime($r['ended_at']) - strtotime($r['started_at'])) / 60)); ?>
        <a class="frame" href="round.php?id=<?= (int)$r['id'] ?>">
          <canvas class="mini" data-grid="<?= h($grids[$r['id']]) ?>"></canvas>
          <div class="plate">
            <b><?= h($r['title']) ?></b>
            <span><?= (int)$r['people'] ?>명 · <?= (int)$r['pixels'] ?>칸 · <?= $mins >= 60 ? round($mins / 60, 1) . '시간' : $mins . '분' ?></span>
            <span class="tag <?= $r['end_reason'] === 'vote' ? 'vote' : '' ?>"><?= $r['end_reason'] === 'vote' ? '투표로 완성' : '시간 종료' ?> · <?= h(date('m.d', strtotime($r['ended_at']))) ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if ($pages > 1): ?>
    <nav class="pager">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <a class="<?= $i === $page ? 'on' : '' ?>" href="?page=<?= $i ?>&q=<?= urlencode($q) ?>"><?= $i ?></a>
      <?php endfor; ?>
    </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>
<script>window.PB = { size: <?= BOARD_SIZE ?>, palette: <?= json_encode(PALETTE) ?> };</script>
<script src="assets/mini.js?v=1"></script>
<?php page_footer();
