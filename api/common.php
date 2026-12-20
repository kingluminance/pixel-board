<?php
// API 공통: 라운드 정보 + 투표 + 내 쿨타임

function round_payload($round)
{
    $u = current_user();
    $rid = (int)$round['id'];

    $agg = db_one(
        'SELECT COUNT(*) AS pixels, COUNT(DISTINCT user_id) AS people FROM pixels WHERE round_id = ?',
        'i',
        [$rid]
    );
    $votes = db_one('SELECT COUNT(*) AS c FROM votes WHERE round_id = ?', 'i', [$rid]);

    $mine = false;
    $joined = false;
    $cooldown = 0;
    if ($u) {
        $mine = (bool)db_one('SELECT 1 AS x FROM votes WHERE round_id = ? AND user_id = ?', 'ii', [$rid, $u['id']]);
        $joined = (bool)db_one('SELECT 1 AS x FROM pixels WHERE round_id = ? AND user_id = ? LIMIT 1', 'ii', [$rid, $u['id']]);
        if ($u['last_placed_at']) {
            $cooldown = max(0, strtotime($u['last_placed_at']) + COOLDOWN_SEC - time());
        }
    }

    $last = db_one(
        "SELECT r.id, t.title FROM rounds r JOIN topics t ON t.id = r.topic_id
         WHERE r.ended_at IS NOT NULL ORDER BY r.ended_at DESC LIMIT 1"
    );

    return [
        'now' => time(),
        'round' => [
            'id' => $rid,
            'title' => $round['title'],
            'started' => strtotime($round['started_at']),
            'ends' => strtotime($round['ends_at']),
            'pixels' => (int)$agg['pixels'],
            'people' => (int)$agg['people'],
        ],
        'vote' => [
            'count' => (int)$votes['c'],
            'needed' => votes_needed($rid),
            'mine' => $mine,
            'can' => $u && $joined && (int)$agg['pixels'] >= MIN_PIXELS_TO_VOTE,
            'min_pixels' => MIN_PIXELS_TO_VOTE,
            'joined' => $joined,
        ],
        'me' => $u ? ['nickname' => $u['nickname'], 'cooldown' => $cooldown] : null,
        'last_round' => $last ? ['id' => (int)$last['id'], 'title' => $last['title']] : null,
    ];
}

function api_user_or_401()
{
    $u = current_user();
    if (!$u) json_out(['error' => 'login', 'message' => '로그인하면 칠할 수 있어요.'], 401);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) {
        json_out(['error' => 'csrf', 'message' => '새로고침 후 다시 시도해 주세요.'], 403);
    }
    return $u;
}
