<?php
// 캔버스 상태 조회 (2초마다 호출). since 이후에 칠해진 칸만 돌려준다.
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/common.php';

$round = current_round();
$since = max(0, (int)($_GET['since'] ?? 0));
if ((int)($_GET['round'] ?? 0) !== (int)$round['id']) {
    $since = 0; // 라운드가 바뀌었으면 처음부터
}

$rows = db_all(
    'SELECT p.id, p.x, p.y, p.color, p.placed_at, u.nickname
     FROM pixels p JOIN users u ON u.id = p.user_id
     WHERE p.round_id = ? AND p.id > ? ORDER BY p.id LIMIT 5000',
    'ii',
    [$round['id'], $since]
);
$pixels = [];
foreach ($rows as $p) {
    $pixels[] = [(int)$p['id'], (int)$p['x'], (int)$p['y'], (int)$p['color'], $p['nickname'], strtotime($p['placed_at'])];
}

$out = round_payload($round);
$out['pixels'] = $pixels;
json_out($out);
