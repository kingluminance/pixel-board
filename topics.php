<?php
require 'inc/bootstrap.php';
require 'inc/layout.php';

$u = current_user();
$current = current_round();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = require_login();
    if (!csrf_ok()) {
        flash('다시 시도해 주세요.', 'error');
        redirect('topics.php');
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title = trim(preg_replace('/\s+/u', ' ', $_POST['title'] ?? ''));
        $len = mb_strlen($title);
        $pending = db_one('SELECT COUNT(*) AS c FROM topics WHERE suggested_by = ? AND used_at IS NULL', 'i', [$u['id']]);
        if ($len < 1 || $len > 30) {
            flash('주제는 1~30자로 적어주세요.', 'error');
        } elseif ($pending['c'] >= 3) {
            flash('대기 중인 내 제안은 3개까지예요. 차례가 오면 또 제안해 주세요.', 'error');
        } elseif (db_one('SELECT id FROM topics WHERE title = ?', 's', [$title])) {
            flash("'$title'은(는) 이미 있는 주제예요.", 'error');
        } else {
            db_exec('INSERT INTO topics (title, suggested_by, created_at) VALUES (?, ?, ?)', 'sis', [$title, $u['id'], now()]);
            flash("'$title' 제안 완료! 대기열 순서대로 다음 주제가 돼요.", 'ok');
        }
    }

    if ($action === 'edit') {
        $title = trim(preg_replace('/\s+/u', ' ', $_POST['title'] ?? ''));
        $len = mb_strlen($title);
        if ($len < 1 || $len > 30) {
            flash('주제는 1~30자로 적어주세요.', 'error');
        } elseif (db_one('SELECT id FROM topics WHERE title = ? AND id <> ?', 'si', [$title, (int)$_POST['id']])) {
            flash('이미 있는 주제예요.', 'error');
        } else {
            $n = db_exec(
                'UPDATE topics SET title = ? WHERE id = ? AND suggested_by = ? AND used_at IS NULL',
                'sii',
                [$title, (int)$_POST['id'], $u['id']]
            );
            flash($n ? '제안을 고쳤어요.' : '고칠 수 없는 주제예요.', $n ? 'ok' : 'error');
        }
    }

    if ($action === 'delete') {
        $n = db_exec(
            'DELETE FROM topics WHERE id = ? AND suggested_by = ? AND used_at IS NULL',
            'ii',
            [(int)$_POST['id'], $u['id']]
        );
        flash($n ? '제안을 지웠어요.' : '지울 수 없는 주제예요.', $n ? 'ok' : 'error');
    }
    redirect('topics.php');
}

// 대기열: 사용자 제안 중 아직 안 쓴 것 (먼저 낸 순서 = 다음 차례)
$queue = db_all(
    'SELECT t.id, t.title, t.created_at, t.suggested_by, u.nickname
     FROM topics t JOIN users u ON u.id = t.suggested_by
     WHERE t.used_at IS NULL ORDER BY t.id'
);
// 지난 주제
$past = db_all(
    'SELECT r.id, t.title, r.ended_at, u.nickname, COUNT(p.id) AS pixels
     FROM rounds r JOIN topics t ON t.id = r.topic_id
     LEFT JOIN users u ON u.id = t.suggested_by
     LEFT JOIN pixels p ON p.round_id = r.id
     WHERE r.ended_at IS NOT NULL
     GROUP BY r.id, t.title, r.ended_at, u.nickname
     ORDER BY r.id DESC LIMIT 15'
);
$basic = db_one('SELECT COUNT(*) AS c FROM topics WHERE suggested_by IS NULL AND used_at IS NULL');
$editId = (int)($_GET['edit'] ?? 0);

page_header('주제 제안', 'topics');
?>
<section class="topics-page">
  <div class="page-head">
    <div>
      <span class="eyebrow">다음에 다같이 그릴 것</span>
      <h1 class="pix">주제 제안</h1>
      <p class="sub">지금 주제는 <b><?= h($current['title']) ?></b>. 이 그림이 끝나면 대기열 맨 앞 주제가 나와요. 대기열이 비면 기본 주제 <?= (int)$basic['c'] ?>개 중에서 무작위로 골라요.</p>
    </div>
  </div>

  <div class="two-col">
    <div class="card">
      <h2 class="pix">대기열</h2>
      <?php if ($u): ?>
        <form method="post" class="form inline add-topic">
          <?= csrf_field() ?><input type="hidden" name="action" value="add">
          <input name="title" maxlength="30" placeholder="예: 강원대 곰두리, 시험 끝난 나" required>
          <button class="btn small">제안하기</button>
        </form>
      <?php else: ?>
        <p class="hint"><a href="login.php?next=topics.php">로그인</a>하면 주제를 제안할 수 있어요.</p>
      <?php endif; ?>

      <?php if (!$queue): ?>
        <p class="empty">대기 중인 제안이 없어요. 다음 주제는 무작위예요.</p>
      <?php else: ?>
        <ol class="queue">
          <?php foreach ($queue as $i => $t): $mine = $u && (int)$t['suggested_by'] === (int)$u['id']; ?>
            <li class="<?= $i === 0 ? 'first' : '' ?>">
              <span class="no"><?= $i === 0 ? '다음' : $i + 1 ?></span>
              <?php if ($mine && $editId === (int)$t['id']): ?>
                <form method="post" class="form inline grow">
                  <?= csrf_field() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                  <input name="title" value="<?= h($t['title']) ?>" maxlength="30" required autofocus>
                  <button class="btn small">저장</button>
                  <a class="ghost small" href="topics.php">취소</a>
                </form>
              <?php else: ?>
                <b><?= h($t['title']) ?></b>
                <small><?= h($t['nickname']) ?> · <?= time_ago($t['created_at']) ?></small>
                <?php if ($mine): ?>
                  <a class="ghost small" href="?edit=<?= (int)$t['id'] ?>">고치기</a>
                  <form method="post" onsubmit="return confirm('이 제안을 지울까요?')">
                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                    <button class="ghost small">지우기</button>
                  </form>
                <?php endif; ?>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </div>

    <div class="card">
      <h2 class="pix">지난 주제</h2>
      <?php if (!$past): ?>
        <p class="empty">아직 끝난 주제가 없어요.</p>
      <?php else: ?>
        <ul class="past">
          <?php foreach ($past as $p): ?>
            <li>
              <a href="round.php?id=<?= (int)$p['id'] ?>"><b><?= h($p['title']) ?></b></a>
              <small><?= $p['nickname'] ? h($p['nickname']) . ' 제안 · ' : '' ?><?= (int)$p['pixels'] ?>칸 · <?= h(date('m.d', strtotime($p['ended_at']))) ?></small>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php page_footer();
