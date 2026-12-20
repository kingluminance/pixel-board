<?php
require 'inc/bootstrap.php';
require 'inc/layout.php';

$id = (int)($_GET['id'] ?? 0);
$r = db_one(
    'SELECT r.*, t.title, u.nickname AS suggester
     FROM rounds r JOIN topics t ON t.id = r.topic_id LEFT JOIN users u ON u.id = t.suggested_by
     WHERE r.id = ?',
    'i',
    [$id]
);
if (!$r) {
    flash('없는 그림이에요.', 'error');
    redirect('gallery.php');
}
if (!$r['ended_at']) {
    redirect('index.php'); // 아직 그리는 중
}

// 타임랩스용 전체 기록
$rows = db_all(
    'SELECT p.x, p.y, p.color, p.user_id, p.placed_at, u.nickname
     FROM pixels p JOIN users u ON u.id = p.user_id WHERE p.round_id = ? ORDER BY p.id',
    'i',
    [$id]
);
$names = [];
$userIdx = [];
$steps = [];
foreach ($rows as $p) {
    if (!isset($userIdx[$p['user_id']])) {
        $userIdx[$p['user_id']] = count($names);
        $names[] = $p['nickname'];
    }
    $steps[] = [(int)$p['x'], (int)$p['y'], (int)$p['color'], $userIdx[$p['user_id']], strtotime($p['placed_at'])];
}

// 참여자 순위
$ranking = db_all(
    'SELECT u.nickname, u.avatar, COUNT(*) AS c
     FROM pixels p JOIN users u ON u.id = p.user_id
     WHERE p.round_id = ? GROUP BY u.id, u.nickname, u.avatar ORDER BY c DESC',
    'i',
    [$id]
);
// 색 사용량
$colors = db_all(
    'SELECT color, COUNT(*) AS c FROM pixels WHERE round_id = ? GROUP BY color ORDER BY c DESC',
    'i',
    [$id]
);
// 격전지: 가장 여러 번 덮어 칠한 칸
$hot = db_one(
    'SELECT x, y, COUNT(*) AS c FROM pixels WHERE round_id = ? GROUP BY x, y ORDER BY c DESC LIMIT 1',
    'i',
    [$id]
);
$prev = db_one('SELECT id FROM rounds WHERE ended_at IS NOT NULL AND id < ? ORDER BY id DESC LIMIT 1', 'i', [$id]);
$next = db_one('SELECT id FROM rounds WHERE ended_at IS NOT NULL AND id > ? ORDER BY id ASC LIMIT 1', 'i', [$id]);

$mins = max(1, round((strtotime($r['ended_at']) - strtotime($r['started_at'])) / 60));

page_header($r['title'], 'gallery');
?>
<section class="round-page">
  <div class="page-head">
    <div>
      <a class="eyebrow back" href="gallery.php">← 갤러리</a>
      <h1 class="pix"><?= h($r['title']) ?></h1>
      <p class="sub">
        <?= h(date('Y.m.d H:i', strtotime($r['started_at']))) ?> ~ <?= h(date('m.d H:i', strtotime($r['ended_at']))) ?>
        · <?= $r['end_reason'] === 'vote' ? '투표로 완성' : '시간 종료' ?>
        <?php if ($r['suggester']): ?> · 주제 제안 <b><?= h($r['suggester']) ?></b><?php endif; ?>
      </p>
    </div>
    <div class="prevnext">
      <?php if ($prev): ?><a class="ghost" href="round.php?id=<?= (int)$prev['id'] ?>">← 이전 그림</a><?php endif; ?>
      <?php if ($next): ?><a class="ghost" href="round.php?id=<?= (int)$next['id'] ?>">다음 그림 →</a><?php endif; ?>
    </div>
  </div>

  <div class="board-wrap">
    <div class="canvas-box">
      <canvas id="replay" width="640" height="640"></canvas>
      <div class="now-painting" id="who"></div>
    </div>
    <aside class="side">
      <div class="card">
        <h2 class="pix">타임랩스</h2>
        <div class="player">
          <button class="btn small" id="play">▶ 재생</button>
          <input type="range" id="scrub" min="0" max="<?= count($steps) ?>" value="<?= count($steps) ?>">
        </div>
        <div class="speed">
          속도
          <?php foreach ([1, 4, 16] as $s): ?>
            <button type="button" class="chip <?= $s === 4 ? 'on' : '' ?>" data-speed="<?= $s ?>">×<?= $s ?></button>
          <?php endforeach; ?>
          <span class="step" id="step"><?= count($steps) ?> / <?= count($steps) ?></span>
        </div>
        <button type="button" class="ghost small" id="png">PNG로 저장</button>
      </div>

      <div class="stats">
        <div class="stat"><b><?= count($ranking) ?></b><span>참여</span></div>
        <div class="stat"><b><?= count($steps) ?></b><span>칠한 횟수</span></div>
        <div class="stat"><b><?= $mins >= 60 ? round($mins / 60, 1) . 'h' : $mins . 'm' ?></b><span>걸린 시간</span></div>
      </div>

      <div class="card">
        <h2 class="pix">함께 그린 사람</h2>
        <ol class="rank">
          <?php foreach ($ranking as $i => $p): ?>
            <li>
              <span class="no"><?= $i + 1 ?></span>
              <?php if (avatar_url($p)): ?><img src="<?= h(avatar_url($p)) ?>" alt=""><?php else: ?><span class="ava-empty"><?= h(mb_substr($p['nickname'], 0, 1)) ?></span><?php endif; ?>
              <b><?= h($p['nickname']) ?></b>
              <small><?= (int)$p['c'] ?>칸</small>
            </li>
          <?php endforeach; ?>
        </ol>
      </div>

      <div class="card">
        <h2 class="pix">쓰인 색</h2>
        <div class="colorbar">
          <?php foreach ($colors as $c): ?>
            <i style="flex:<?= (int)$c['c'] ?>;background:<?= PALETTE[$c['color']] ?>" title="<?= (int)$c['c'] ?>번"></i>
          <?php endforeach; ?>
        </div>
        <?php if ($hot && $hot['c'] > 1): ?>
          <p class="hint">🔥 격전지: (<?= (int)$hot['x'] ?>, <?= (int)$hot['y'] ?>) 칸이 <b><?= (int)$hot['c'] ?>번</b> 덮어 칠해졌어요.</p>
        <?php endif; ?>
      </div>
    </aside>
  </div>
</section>
<script>
window.PB = { size: <?= BOARD_SIZE ?>, palette: <?= json_encode(PALETTE) ?> };
window.REPLAY = { names: <?= json_encode($names, JSON_UNESCAPED_UNICODE) ?>, steps: <?= json_encode($steps) ?>, title: <?= json_encode($r['title'], JSON_UNESCAPED_UNICODE) ?> };
</script>
<script src="assets/replay.js?v=1"></script>
<?php page_footer();
