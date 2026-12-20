<?php
require 'inc/bootstrap.php';
require 'inc/layout.php';

$u = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        flash('다시 시도해 주세요.', 'error');
        redirect('mypage.php');
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'nickname') {
        $nick = trim($_POST['nickname'] ?? '');
        $len = mb_strlen($nick);
        if ($len < 2 || $len > 12) {
            flash('닉네임은 2~12자예요.', 'error');
        } else {
            db_exec('UPDATE users SET nickname = ? WHERE id = ?', 'si', [$nick, $u['id']]);
            flash('닉네임을 바꿨어요.', 'ok');
        }
    }

    if ($action === 'avatar') {
        $f = $_FILES['avatar'] ?? null;
        $types = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
        if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
            flash('파일을 올리지 못했어요.', 'error');
        } elseif ($f['size'] > AVATAR_MAX_BYTES) {
            flash('2MB 이하 이미지만 올릴 수 있어요.', 'error');
        } elseif (!($info = @getimagesize($f['tmp_name'])) || !isset($types[$info[2]])) {
            flash('PNG, JPG, GIF, WEBP 이미지만 돼요.', 'error');
        } else {
            $name = 'u' . $u['id'] . '_' . bin2hex(random_bytes(6)) . '.' . $types[$info[2]];
            if (move_uploaded_file($f['tmp_name'], __DIR__ . '/uploads/' . $name)) {
                if ($u['avatar'] && is_file(__DIR__ . '/uploads/' . $u['avatar'])) {
                    @unlink(__DIR__ . '/uploads/' . $u['avatar']);
                }
                db_exec('UPDATE users SET avatar = ? WHERE id = ?', 'si', [$name, $u['id']]);
                flash('프로필 사진을 바꿨어요.', 'ok');
            } else {
                flash('저장에 실패했어요. uploads 폴더 권한을 확인해 주세요.', 'error');
            }
        }
    }

    if ($action === 'avatar_delete' && $u['avatar']) {
        @unlink(__DIR__ . '/uploads/' . $u['avatar']);
        db_exec('UPDATE users SET avatar = NULL WHERE id = ?', 'i', [$u['id']]);
        flash('프로필 사진을 지웠어요.', 'ok');
    }
    redirect('mypage.php');
}

// ---- 내 기록 ----
$stats = db_one(
    'SELECT COUNT(*) AS pixels, COUNT(DISTINCT round_id) AS rounds, MIN(placed_at) AS first_at
     FROM pixels WHERE user_id = ?',
    'i',
    [$u['id']]
);
$colors = db_all(
    'SELECT color, COUNT(*) AS c FROM pixels WHERE user_id = ? GROUP BY color ORDER BY c DESC',
    'i',
    [$u['id']]
);
$myRounds = db_all(
    'SELECT r.id, t.title, r.ended_at, COUNT(p.id) AS mine
     FROM pixels p JOIN rounds r ON r.id = p.round_id JOIN topics t ON t.id = r.topic_id
     WHERE p.user_id = ?
     GROUP BY r.id, t.title, r.ended_at ORDER BY r.id DESC LIMIT 12',
    'i',
    [$u['id']]
);
$grids = round_grids(array_column($myRounds, 'id'));
$mySuggest = db_one('SELECT COUNT(*) AS c FROM topics WHERE suggested_by = ?', 'i', [$u['id']]);

page_header('마이페이지', 'me');
?>
<section class="mypage">
  <div class="card profile">
    <div class="ava-big">
      <?php if (avatar_url($u)): ?><img src="<?= h(avatar_url($u)) ?>" alt="프로필 사진"><?php else: ?><span><?= h(mb_substr($u['nickname'], 0, 1)) ?></span><?php endif; ?>
    </div>
    <h1 class="pix"><?= h($u['nickname']) ?></h1>
    <p class="sub">@<?= h($u['username']) ?> · <?= h(date('Y.m.d', strtotime($u['created_at']))) ?> 가입</p>

    <form method="post" enctype="multipart/form-data" class="form inline">
      <?= csrf_field() ?><input type="hidden" name="action" value="avatar">
      <label class="file">프로필 사진<input type="file" name="avatar" accept="image/*" required></label>
      <button class="btn small">올리기</button>
    </form>
    <?php if ($u['avatar']): ?>
    <form method="post" class="form inline">
      <?= csrf_field() ?><input type="hidden" name="action" value="avatar_delete">
      <button class="ghost small">사진 지우기</button>
    </form>
    <?php endif; ?>
    <form method="post" class="form inline">
      <?= csrf_field() ?><input type="hidden" name="action" value="nickname">
      <label>닉네임<input name="nickname" value="<?= h($u['nickname']) ?>" maxlength="12" required></label>
      <button class="btn small">바꾸기</button>
    </form>
  </div>

  <div class="stack">
    <div class="stats">
      <div class="stat"><b><?= (int)$stats['pixels'] ?></b><span>칠한 칸</span></div>
      <div class="stat"><b><?= (int)$stats['rounds'] ?></b><span>참여한 그림</span></div>
      <div class="stat"><b><?= (int)$mySuggest['c'] ?></b><span>제안한 주제</span></div>
    </div>

    <div class="card">
      <h2 class="pix">내가 쓴 색</h2>
      <?php if (!$colors): ?>
        <p class="empty">아직 칠한 칸이 없어요. <a href="index.php">첫 칸 칠하러 가기</a></p>
      <?php else: $total = array_sum(array_column($colors, 'c')); ?>
        <div class="colorbar">
          <?php foreach ($colors as $c): ?>
            <i style="flex:<?= (int)$c['c'] ?>;background:<?= PALETTE[$c['color']] ?>" title="<?= (int)$c['c'] ?>칸"></i>
          <?php endforeach; ?>
        </div>
        <p class="sub">제일 많이 쓴 색 <span class="sw" style="background:<?= PALETTE[$colors[0]['color']] ?>"></span>
          <?= (int)$colors[0]['c'] ?>칸 (<?= round($colors[0]['c'] / $total * 100) ?>%)</p>
      <?php endif; ?>
    </div>

    <div class="card">
      <h2 class="pix">내가 참여한 그림</h2>
      <?php if (!$myRounds): ?>
        <p class="empty">아직 없어요.</p>
      <?php else: ?>
      <div class="thumbs">
        <?php foreach ($myRounds as $r): ?>
          <a class="thumb" href="<?= $r['ended_at'] ? 'round.php?id=' . (int)$r['id'] : 'index.php' ?>">
            <canvas class="mini" data-grid="<?= h($grids[$r['id']]) ?>"></canvas>
            <b><?= h($r['title']) ?></b>
            <span><?= $r['ended_at'] ? '완성' : '그리는 중' ?> · 내 칸 <?= (int)$r['mine'] ?></span>
          </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<script>window.PB = { size: <?= BOARD_SIZE ?>, palette: <?= json_encode(PALETTE) ?> };</script>
<script src="assets/mini.js?v=1"></script>
<?php page_footer();
