<?php
require 'inc/bootstrap.php';
require 'inc/layout.php';

$round = current_round();
$u = current_user();

page_header('지금 그리기', 'draw');
?>
<section class="board-page">
  <div class="topic-bar">
    <div>
      <span class="eyebrow">지금 다같이 그리는 주제</span>
      <h1 class="topic pix" id="topic"><?= h($round['title']) ?></h1>
    </div>
    <dl class="meta">
      <div><dt>남은 시간</dt><dd id="timer">--:--:--</dd></div>
      <div><dt>참여</dt><dd><span id="people">0</span>명</dd></div>
      <div><dt>칠해진 칸</dt><dd><span id="count">0</span></dd></div>
    </dl>
  </div>

  <div class="board-wrap">
    <div class="canvas-box">
      <canvas id="board" width="640" height="640" aria-label="공용 픽셀 캔버스"></canvas>
      <div id="tip" class="tip" hidden></div>
      <div id="toast" class="toast" hidden></div>
    </div>

    <aside class="side">
      <div class="card">
        <h2 class="pix">색 고르기</h2>
        <div class="palette" id="palette">
          <?php foreach (PALETTE as $i => $hex): ?>
            <button type="button" data-c="<?= $i ?>" style="background:<?= $hex ?>" aria-label="색 <?= $i + 1 ?>" class="<?= $i === 4 ? 'on' : '' ?>"></button>
          <?php endforeach; ?>
        </div>
        <?php if ($u): ?>
          <div class="cool" id="cool"><i id="coolbar"></i><span id="cooltext">칸을 눌러 칠하세요</span></div>
          <p class="hint">한 칸 칠하면 <?= COOLDOWN_SEC ?>초 쉬어요. 다른 사람 칸 위에 덮어 칠할 수도 있어요.</p>
        <?php else: ?>
          <a class="btn wide" href="login.php">로그인하고 한 칸 칠하기</a>
          <p class="hint">구경은 누구나, 칠하기는 로그인 후에.</p>
        <?php endif; ?>
      </div>

      <div class="card vote">
        <h2 class="pix">다 그렸다!</h2>
        <p class="hint" id="votehint">참여한 사람들이 완성 투표를 하면 갤러리에 걸리고 다음 주제로 넘어가요.</p>
        <div class="vote-row">
          <div class="dots" id="dots"></div>
          <button type="button" class="btn small" id="voteBtn" <?= $u ? '' : 'disabled' ?>>완성 투표</button>
        </div>
      </div>

      <div class="card">
        <h2 class="pix">방금 칠한 사람</h2>
        <ol class="feed" id="feed"><li class="empty">아직 아무도 안 칠했어요. 첫 칸의 주인공이 되어보세요.</li></ol>
      </div>

      <a class="card last" id="last" href="gallery.php" hidden></a>
    </aside>
  </div>
</section>
<script>
window.PB = {
  size: <?= BOARD_SIZE ?>,
  palette: <?= json_encode(PALETTE) ?>,
  round: <?= (int)$round['id'] ?>,
  csrf: <?= json_encode(csrf_token()) ?>,
  loggedIn: <?= $u ? 'true' : 'false' ?>
};
</script>
<script src="assets/board.js?v=1"></script>
<?php page_footer();
