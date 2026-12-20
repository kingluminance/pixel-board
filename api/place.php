<?php
// 한 칸 칠하기
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/common.php';

$u = api_user_or_401();
$x = (int)($_POST['x'] ?? -1);
$y = (int)($_POST['y'] ?? -1);
$c = (int)($_POST['c'] ?? -1);

if ($x < 0 || $y < 0 || $x >= BOARD_SIZE || $y >= BOARD_SIZE || $c < 0 || $c >= count(PALETTE)) {
    json_out(['error' => 'bad', 'message' => '잘못된 칸이에요.'], 400);
}

$round = current_round();
if ((int)($_POST['round'] ?? 0) !== (int)$round['id']) {
    json_out(['error' => 'round', 'message' => '주제가 바뀌었어요! 새 캔버스를 불러올게요.'], 409);
}

// 쿨타임: 마지막으로 칠한 시각이 충분히 지났을 때만 갱신된다 (동시에 여러 번 눌러도 1번만 통과)
$now = now();
$limit = date('Y-m-d H:i:s', time() - COOLDOWN_SEC);
$ok = db_exec(
    'UPDATE users SET last_placed_at = ? WHERE id = ? AND (last_placed_at IS NULL OR last_placed_at <= ?)',
    'sis',
    [$now, $u['id'], $limit]
);
if ($ok < 1) {
    $left = max(1, strtotime($u['last_placed_at']) + COOLDOWN_SEC - time());
    json_out(['error' => 'cooldown', 'message' => $left . '초 뒤에 다시 칠할 수 있어요.', 'cooldown' => $left], 429);
}

db_exec(
    'INSERT INTO pixels (round_id, user_id, x, y, color, placed_at) VALUES (?, ?, ?, ?, ?, ?)',
    'iiiiis',
    [$round['id'], $u['id'], $x, $y, $c, $now]
);

json_out([
    'ok' => true,
    'pixel' => [db_insert_id(), $x, $y, $c, $u['nickname'], time()],
    'cooldown' => COOLDOWN_SEC,
]);
