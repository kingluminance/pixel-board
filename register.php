<?php
require 'inc/bootstrap.php';
require 'inc/layout.php';

if (current_user()) redirect('index.php');

$errors = [];
$username = trim($_POST['username'] ?? '');
$nickname = trim($_POST['nickname'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pw  = $_POST['password'] ?? '';
    $pw2 = $_POST['password2'] ?? '';

    if (!csrf_ok()) $errors[] = '다시 시도해 주세요.';
    if (!preg_match('/^[a-zA-Z0-9_]{4,20}$/', $username)) $errors[] = '아이디는 영문·숫자·_ 4~20자예요.';
    $nlen = mb_strlen($nickname);
    if ($nlen < 2 || $nlen > 12) $errors[] = '닉네임은 2~12자예요.';
    if (strlen($pw) < 4) $errors[] = '비밀번호는 4자 이상이에요.';
    if ($pw !== $pw2) $errors[] = '비밀번호 확인이 달라요.';

    if (!$errors && db_one('SELECT id FROM users WHERE username = ?', 's', [$username])) {
        $errors[] = '이미 있는 아이디예요.';
    }

    if (!$errors) {
        db_exec(
            'INSERT INTO users (username, password_hash, nickname, created_at) VALUES (?, ?, ?, ?)',
            'ssss',
            [$username, password_hash($pw, PASSWORD_DEFAULT), $nickname, now()]
        );
        session_regenerate_id(true);
        $_SESSION['uid'] = db_insert_id();
        flash($nickname . '님, 환영해요! 아무 칸이나 눌러서 칠해보세요.', 'ok');
        redirect('index.php');
    }
}

page_header('가입하기');
?>
<section class="auth card">
  <h1 class="pix">가입하기</h1>
  <p class="sub">가입하면 바로 캔버스에 한 칸씩 칠할 수 있어요.</p>
  <?php foreach ($errors as $e): ?><div class="flash error"><?= h($e) ?></div><?php endforeach; ?>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <label>아이디<input name="username" value="<?= h($username) ?>" required maxlength="20" autocomplete="username"></label>
    <label>닉네임 <small>그림 위에 이 이름이 보여요</small><input name="nickname" value="<?= h($nickname) ?>" required maxlength="12"></label>
    <label>비밀번호<input type="password" name="password" required autocomplete="new-password"></label>
    <label>비밀번호 확인<input type="password" name="password2" required autocomplete="new-password"></label>
    <button class="btn">가입하고 그리러 가기</button>
  </form>
  <p class="alt">이미 계정이 있나요? <a href="login.php">로그인</a></p>
</section>
<?php page_footer();
