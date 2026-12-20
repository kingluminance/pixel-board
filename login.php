<?php
require 'inc/bootstrap.php';
require 'inc/layout.php';

$next = $_GET['next'] ?? ($_POST['next'] ?? 'index.php');
// 다른 사이트로 튕기지 않도록 같은 사이트 경로만 허용
if (!preg_match('#^[a-zA-Z0-9_./?=&%-]*$#', $next) || strpos($next, '//') !== false) {
    $next = 'index.php';
}

if (current_user()) redirect($next);

$error = '';
$username = trim($_POST['username'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = db_one('SELECT * FROM users WHERE username = ?', 's', [$username]);
    if (!csrf_ok()) {
        $error = '다시 시도해 주세요.';
    } elseif ($user && password_verify($_POST['password'] ?? '', $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = $user['id'];
        flash($user['nickname'] . '님, 어서 와요.', 'ok');
        redirect($next);
    } else {
        $error = '아이디 또는 비밀번호가 맞지 않아요.';
    }
}

page_header('로그인');
?>
<section class="auth card">
  <h1 class="pix">로그인</h1>
  <p class="sub">오늘의 주제에 한 칸 보태러 가요.</p>
  <?php if ($error): ?><div class="flash error"><?= h($error) ?></div><?php endif; ?>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= h($next) ?>">
    <label>아이디<input name="username" value="<?= h($username) ?>" required autocomplete="username"></label>
    <label>비밀번호<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn">로그인</button>
  </form>
  <p class="alt">처음인가요? <a href="register.php">가입하기</a></p>
</section>
<?php page_footer();
