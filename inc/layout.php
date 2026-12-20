<?php
function page_header($title, $active = '')
{
    $u = current_user();
    $nav = [
        'index.php'   => ['draw', '지금 그리기'],
        'gallery.php' => ['gallery', '갤러리'],
        'topics.php'  => ['topics', '주제 제안'],
    ];
    ?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · 한 칸씩</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/galmuri@latest/dist/galmuri.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/static/pretendard.min.css">
<link rel="stylesheet" href="assets/style.css?v=1">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 4 4'><rect width='2' height='2' fill='%23FF004D'/><rect x='2' y='2' width='2' height='2' fill='%2329ADFF'/><rect x='2' width='2' height='2' fill='%23FFEC27'/><rect y='2' width='2' height='2' fill='%231D1D21'/></svg>">
</head>
<body>
<header class="top">
  <a class="logo" href="index.php"><span class="logo-mark"><i></i><i></i><i></i><i></i></span>한 칸씩</a>
  <nav>
    <?php foreach ($nav as $href => [$key, $label]): ?>
      <a href="<?= $href ?>" class="<?= $active === $key ? 'on' : '' ?>"><?= $label ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="me">
    <?php if ($u): ?>
      <a class="me-link <?= $active === 'me' ? 'on' : '' ?>" href="mypage.php">
        <?php if (avatar_url($u)): ?><img src="<?= h(avatar_url($u)) ?>" alt=""><?php else: ?><span class="ava-empty"><?= h(mb_substr($u['nickname'], 0, 1)) ?></span><?php endif; ?>
        <?= h($u['nickname']) ?>
      </a>
      <a class="ghost" href="logout.php">로그아웃</a>
    <?php else: ?>
      <a class="ghost" href="login.php">로그인</a>
      <a class="btn small" href="register.php">가입하기</a>
    <?php endif; ?>
  </div>
</header>
<main>
<?php if ($f = flash()): ?>
  <div class="flash <?= h($f[1]) ?>"><?= h($f[0]) ?></div>
<?php endif;
}

function page_footer()
{
    ?>
</main>
<footer class="foot">한 칸씩 — 주제가 나오면 다같이 한 칸씩 칠해서 그림 하나를 완성하는 픽셀 낙서판 · 고급웹프로그래밍 기말 과제</footer>
</body>
</html>
<?php
}
