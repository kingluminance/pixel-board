<?php
// 데모용 완성 그림 3장을 만드는 SQL 생성기 (배포 안 함)
// 사용: php tools/make_demo_seed.php > demo_seed.sql
mt_srand(20261220);
const N = 32;

$users = [
    ['demo_gom', '곰두리'], ['demo_dak', '닭갈비러버'], ['demo_night', '새벽코딩'],
    ['demo_pix', '픽셀장인'], ['demo_cc', '춘천토박이'],
];

function blank($c) { return array_fill(0, N * N, $c); }
function inCircle($x, $y, $cx, $cy, $r) { return ($x - $cx) ** 2 + ($y - $cy) ** 2 <= $r * $r + $r * 0.3; }

// 각 그림: [layer => [[x,y,color], ...]] 레이어 순서대로 칠함 (배경은 마지막)
function snowman() {
    $L = [[], [], [], []];
    for ($y = 0; $y < N; $y++) for ($x = 0; $x < N; $x++) {
        if ($y >= 26) { $L[3][] = [$x, $y, 0]; continue; }
        if (inCircle($x, $y, 16, 20, 6.5) || inCircle($x, $y, 16, 11, 4.5)) { $L[0][] = [$x, $y, 0]; continue; }
        $L[3][] = [$x, $y, (($x * 7 + $y * 13) % 37 === 0) ? 6 : 10];
    }
    foreach ([[14, 10], [18, 10], [16, 18], [16, 21], [16, 24]] as $p) $L[1][] = [$p[0], $p[1], 3];
    $L[1][] = [16, 12, 5]; $L[1][] = [17, 12, 5];
    for ($x = 12; $x <= 20; $x++) $L[1][] = [$x, 15, 4];
    $L[1][] = [19, 16, 4]; $L[1][] = [19, 17, 4];
    for ($x = 12; $x <= 20; $x++) $L[2][] = [$x, 7, 3];
    for ($y = 3; $y <= 6; $y++) for ($x = 13; $x <= 19; $x++) $L[2][] = [$x, $y, 3];
    for ($x = 13; $x <= 19; $x++) $L[2][] = [$x, 6, 4];
    // 팔
    foreach ([[9, 17], [8, 16], [7, 15], [23, 17], [24, 16], [25, 15], [25, 14]] as $p) $L[2][] = [$p[0], $p[1], 14];
    return $L;
}

function cat() {
    $L = [[], [], [], []];
    for ($y = 0; $y < N; $y++) for ($x = 0; $x < N; $x++) {
        $ear = ($y >= 5 && $y <= 12) && (abs($x - 9) <= ($y - 5) * 0.6 || abs($x - 23) <= ($y - 5) * 0.6);
        if (inCircle($x, $y, 16, 18, 10) || $ear) {
            $c = 5;
            if (($y > 20 && inCircle($x, $y, 16, 23, 5))) $c = 0;          // 입 주변 흰 털
            if ($ear && ($y >= 8) && (abs($x - 9) <= ($y - 8) * 0.4 || abs($x - 23) <= ($y - 8) * 0.4)) $c = 12;
            if ($y <= 12 && $y >= 9 && in_array($x, [15, 16, 17], true) && $y < 12) $c = 14;  // 이마 줄무늬
            $L[0][] = [$x, $y, $c];
            continue;
        }
        $L[3][] = [$x, $y, (($x + $y) % 2 === 0) ? 13 : 12];
    }
    foreach ([[12, 16], [12, 17], [20, 16], [20, 17], [11, 16], [21, 16]] as $p) $L[1][] = [$p[0], $p[1], 3];
    $L[1][] = [12, 15, 0]; $L[1][] = [20, 15, 0];
    $L[1][] = [16, 20, 12]; $L[1][] = [15, 20, 12]; $L[1][] = [17, 20, 12];
    $L[1][] = [16, 21, 3]; $L[1][] = [15, 22, 3]; $L[1][] = [17, 22, 3];
    foreach ([[5, 19], [6, 19], [7, 19], [5, 22], [6, 21], [7, 21], [25, 19], [26, 19], [27, 19], [25, 21], [26, 21], [27, 22]] as $p) $L[2][] = [$p[0], $p[1], 2];
    return $L;
}

function mushroom() {
    $L = [[], [], [], []];
    for ($y = 0; $y < N; $y++) for ($x = 0; $x < N; $x++) {
        $cap = $y <= 17 && (($x - 16) ** 2) / 144 + (($y - 17) ** 2) / 100 <= 1;
        $stem = $y >= 17 && $y <= 27 && $x >= 12 && $x <= 20 && !($y >= 25 && ($x == 12 || $x == 20));
        if ($cap) {
            $dot = inCircle($x, $y, 11, 12, 2) || inCircle($x, $y, 20, 10, 2.5) || inCircle($x, $y, 16, 15, 1.2) || inCircle($x, $y, 7, 16, 1);
            $L[0][] = [$x, $y, $dot ? 0 : 4];
        } elseif ($stem) {
            $L[0][] = [$x, $y, 13];
        } elseif ($y >= 28) {
            $L[3][] = [$x, $y, ($x % 3 === 0) ? 8 : 7];
        } else {
            $cloud = inCircle($x, $y, 5, 4, 2) || inCircle($x, $y, 8, 4, 2.5) || inCircle($x, $y, 25, 6, 2) || inCircle($x, $y, 27, 5, 1.5);
            $L[3][] = [$x, $y, $cloud ? 0 : 9];
        }
    }
    foreach ([[14, 21], [18, 21], [14, 22], [18, 22]] as $p) $L[1][] = [$p[0], $p[1], 3];
    foreach ([[15, 24], [16, 25], [17, 24]] as $p) $L[1][] = [$p[0], $p[1], 4];
    foreach ([[4, 27], [5, 26], [26, 27], [27, 26], [28, 27]] as $p) $L[2][] = [$p[0], $p[1], 8];
    return $L;
}

$arts = [
    ['눈사람', 'snowman', '2026-12-17 20:10:00'],
    ['고양이', 'cat', '2026-12-18 13:40:00'],
    ['버섯', 'mushroom', '2026-12-19 21:05:00'],
];

$q = function ($s) { return "'" . addslashes($s) . "'"; };
echo "-- 데모 데이터: 완성 그림 3장 (schema.sql 다음에 실행)\nSET NAMES utf8mb4;\n";
foreach ($users as $i => [$un, $nick]) {
    // '!' 해시는 password_verify가 항상 실패 → 로그인 불가 데모 계정
    echo "INSERT INTO users (username, password_hash, nickname, created_at) VALUES ({$q($un)}, '!', {$q($nick)}, '2026-12-16 12:00:00');\n";
    echo "SET @u$i = LAST_INSERT_ID();\n";
}

foreach ($arts as $ai => [$title, $fn, $start]) {
    $layers = $fn();
    $steps = [];
    foreach ($layers as $li => $cells) {
        shuffle($cells);
        // 레이어 안에서는 대충 섞이되 사람이 그리듯 덩어리지게: 위에서 아래로 정렬 + 흔들기
        usort($cells, function ($a, $b) { return ($a[1] + mt_rand(-3, 3)) <=> ($b[1] + mt_rand(-3, 3)); });
        foreach ($cells as $c) $steps[] = $c;
        // 실수 → 덮어쓰기 몇 개 (격전지)
        if ($li === 1 && $cells) {
            $c = $cells[0];
            for ($k = 0; $k < 4; $k++) $steps[] = [$c[0], $c[1], [4, 9, 6, $c[2]][$k]];
        }
    }
    $t = strtotime($start);
    $startTs = $t;
    echo "\nINSERT IGNORE INTO topics (title, created_at) VALUES ({$q($title)}, '2026-12-16 12:00:00');\n";
    echo "UPDATE topics SET used_at = '$start' WHERE title = {$q($title)};\n";
    echo "SET @t = (SELECT id FROM topics WHERE title = {$q($title)});\n";
    $rows = [];
    $weights = [0, 0, 0, 1, 1, 2, 2, 3, 3, 3, 4];
    foreach ($steps as $s) {
        $t += mt_rand(1, 6);
        $u = $weights[mt_rand(0, count($weights) - 1)];
        $rows[] = sprintf("(@r, @u%d, %d, %d, %d, '%s')", $u, $s[0], $s[1], $s[2], date('Y-m-d H:i:s', $t));
    }
    $end = date('Y-m-d H:i:s', $t + 40);
    echo "INSERT INTO rounds (topic_id, started_at, ends_at, ended_at, end_reason) VALUES (@t, '$start', '" . date('Y-m-d H:i:s', $startTs + 86400) . "', '$end', 'vote');\n";
    echo "SET @r = LAST_INSERT_ID();\n";
    foreach (array_chunk($rows, 300) as $chunk) {
        echo "INSERT INTO pixels (round_id, user_id, x, y, color, placed_at) VALUES\n" . implode(",\n", $chunk) . ";\n";
    }
    echo "INSERT INTO votes (round_id, user_id) VALUES (@r, @u0), (@r, @u1), (@r, @u3);\n";
}
