<?php
// 완성 투표 (누르면 투표, 한 번 더 누르면 취소)
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/common.php';

$u = api_user_or_401();
$round = current_round();
$rid = (int)$round['id'];

if ((int)($_POST['round'] ?? 0) !== $rid) {
    json_out(['error' => 'round', 'message' => '주제가 이미 바뀌었어요.'], 409);
}

$p = round_payload($round);
if (!$p['vote']['can']) {
    $msg = !$p['vote']['joined']
        ? '이번 그림에 한 칸이라도 칠해야 투표할 수 있어요.'
        : MIN_PIXELS_TO_VOTE . '칸 이상 칠해져야 완성 투표를 할 수 있어요.';
    json_out(['error' => 'vote', 'message' => $msg], 403);
}

if ($p['vote']['mine']) {
    db_exec('DELETE FROM votes WHERE round_id = ? AND user_id = ?', 'ii', [$rid, $u['id']]);
} else {
    db_exec('INSERT IGNORE INTO votes (round_id, user_id) VALUES (?, ?)', 'ii', [$rid, $u['id']]);
}

$count = db_one('SELECT COUNT(*) AS c FROM votes WHERE round_id = ?', 'i', [$rid]);
if ((int)$count['c'] >= votes_needed($rid)) {
    db_one("SELECT GET_LOCK('pixelboard_round', 5) AS l");
    // 다른 요청이 먼저 닫았을 수 있으니 잠근 뒤 다시 확인
    if (db_one('SELECT id FROM rounds WHERE id = ? AND ended_at IS NULL', 'i', [$rid])) {
        close_round($round, 'vote');
        start_round();
    }
    db_one("SELECT RELEASE_LOCK('pixelboard_round') AS l");
    json_out(['ok' => true, 'ended' => $rid]);
}

json_out(['ok' => true] + round_payload($round));
