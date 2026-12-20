<?php
// 모든 페이지가 맨 처음 불러오는 공통 파일: 설정, DB 연결, 세션, 도우미 함수
require_once __DIR__ . '/../config.php';

date_default_timezone_set('Asia/Seoul');
mysqli_report(MYSQLI_REPORT_OFF); // 에러는 직접 확인

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$conn = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$conn) {
    http_response_code(500);
    die('DB 연결 실패: ' . htmlspecialchars(mysqli_connect_error()));
}
mysqli_set_charset($conn, 'utf8mb4');

// ---------- DB 도우미 (prepared statement로 SQL 인젝션 방지) ----------

function db_stmt($sql, $types = '', $params = [])
{
    global $conn;
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        throw new RuntimeException('SQL 준비 실패: ' . mysqli_error($conn));
    }
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    if (!mysqli_stmt_execute($stmt)) {
        $err = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('SQL 실행 실패: ' . $err);
    }
    return $stmt;
}

// SELECT 결과 전체를 연관배열 목록으로
function db_all($sql, $types = '', $params = [])
{
    $stmt = db_stmt($sql, $types, $params);
    $rows = [];
    if (function_exists('mysqli_stmt_get_result')) {
        $res = mysqli_stmt_get_result($stmt);
        while ($res && ($row = mysqli_fetch_assoc($res))) {
            $rows[] = $row;
        }
    } else {
        // mysqlnd 없는 서버 대비
        $meta = mysqli_stmt_result_metadata($stmt);
        if ($meta) {
            $row = [];
            $refs = [];
            foreach (mysqli_fetch_fields($meta) as $f) {
                $row[$f->name] = null;
                $refs[] = &$row[$f->name];
            }
            mysqli_stmt_bind_result($stmt, ...$refs);
            while (mysqli_stmt_fetch($stmt)) {
                $copy = [];
                foreach ($row as $k => $v) {
                    $copy[$k] = $v;
                }
                $rows[] = $copy;
            }
        }
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

function db_one($sql, $types = '', $params = [])
{
    $rows = db_all($sql, $types, $params);
    return $rows ? $rows[0] : null;
}

// INSERT/UPDATE/DELETE: 바뀐 행 수 반환
function db_exec($sql, $types = '', $params = [])
{
    $stmt = db_stmt($sql, $types, $params);
    $n = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $n;
}

function db_insert_id()
{
    global $conn;
    return mysqli_insert_id($conn);
}

function now()
{
    return date('Y-m-d H:i:s');
}

// ---------- 출력 도우미 ----------

function h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function flash($msg = null, $type = 'info')
{
    if ($msg !== null) {
        $_SESSION['flash'] = [$msg, $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function json_out($data, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function time_ago($datetime)
{
    $d = time() - strtotime($datetime);
    if ($d < 60) return '방금';
    if ($d < 3600) return floor($d / 60) . '분 전';
    if ($d < 86400) return floor($d / 3600) . '시간 전';
    return floor($d / 86400) . '일 전';
}

function avatar_url($user)
{
    return !empty($user['avatar']) ? 'uploads/' . $user['avatar'] : null;
}

// ---------- 로그인 / CSRF ----------

function current_user()
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['uid'])) {
            $user = db_one('SELECT * FROM users WHERE id = ?', 'i', [$_SESSION['uid']]);
            if (!$user) {
                unset($_SESSION['uid']);
            }
        }
    }
    return $user;
}

function require_login()
{
    if (!current_user()) {
        flash('로그인이 필요해요.', 'error');
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI']));
    }
    return current_user();
}

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_ok()
{
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    return is_string($t) && $t !== '' && hash_equals(csrf_token(), $t);
}

// ---------- 라운드(주제) 관리 ----------

// 지금 진행 중인 라운드를 돌려준다. 시간이 끝났으면 닫고 새 주제로 다음 라운드를 연다.
function current_round()
{
    $r = db_one(
        'SELECT r.*, t.title FROM rounds r JOIN topics t ON t.id = r.topic_id
         WHERE r.ended_at IS NULL ORDER BY r.id DESC LIMIT 1'
    );
    if ($r && $r['ends_at'] > now()) {
        return $r;
    }

    // 동시에 여러 요청이 새 라운드를 만들지 않도록 잠금
    db_one("SELECT GET_LOCK('pixelboard_round', 5) AS l");
    try {
        $r = db_one(
            'SELECT r.*, t.title FROM rounds r JOIN topics t ON t.id = r.topic_id
             WHERE r.ended_at IS NULL ORDER BY r.id DESC LIMIT 1'
        );
        if ($r && $r['ends_at'] > now()) {
            return $r;
        }
        if ($r) {
            close_round($r, 'time');
        }
        return start_round();
    } finally {
        db_one("SELECT RELEASE_LOCK('pixelboard_round') AS l");
    }
}

function close_round($r, $reason)
{
    $count = db_one('SELECT COUNT(*) AS c FROM pixels WHERE round_id = ?', 'i', [$r['id']]);
    if ((int)$count['c'] === 0) {
        // 아무도 안 그린 라운드는 지우고, 주제는 다시 뽑힐 수 있게 되돌린다
        db_exec('DELETE FROM rounds WHERE id = ?', 'i', [$r['id']]);
        db_exec('UPDATE topics SET used_at = NULL WHERE id = ?', 'i', [$r['topic_id']]);
        return;
    }
    $endedAt = $reason === 'time' ? $r['ends_at'] : now();
    db_exec(
        'UPDATE rounds SET ended_at = ?, end_reason = ? WHERE id = ? AND ended_at IS NULL',
        'ssi',
        [$endedAt, $reason, $r['id']]
    );
}

function start_round()
{
    // 1) 사용자가 제안한 주제 먼저(먼저 낸 순서) 2) 안 쓴 기본 주제 무작위 3) 가장 오래전에 쓴 주제
    $t = db_one('SELECT id FROM topics WHERE used_at IS NULL AND suggested_by IS NOT NULL ORDER BY id LIMIT 1')
        ?: db_one('SELECT id FROM topics WHERE used_at IS NULL ORDER BY RAND() LIMIT 1')
        ?: db_one('SELECT id FROM topics ORDER BY used_at ASC LIMIT 1');

    if (!$t) {
        db_exec("INSERT INTO topics (title, created_at) VALUES ('자유 주제', ?)", 's', [now()]);
        $t = ['id' => db_insert_id()];
    }
    $now = now();
    $ends = date('Y-m-d H:i:s', time() + ROUND_MINUTES * 60);
    db_exec('UPDATE topics SET used_at = ? WHERE id = ?', 'si', [$now, $t['id']]);
    db_exec('INSERT INTO rounds (topic_id, started_at, ends_at) VALUES (?, ?, ?)', 'iss', [$t['id'], $now, $ends]);
    $id = db_insert_id();
    return db_one('SELECT r.*, t.title FROM rounds r JOIN topics t ON t.id = r.topic_id WHERE r.id = ?', 'i', [$id]);
}

// 완성 투표에 필요한 인원: 참여자가 적으면 참여자 수만큼
function votes_needed($roundId)
{
    $p = db_one('SELECT COUNT(DISTINCT user_id) AS c FROM pixels WHERE round_id = ?', 'i', [$roundId]);
    return max(1, min(DONE_VOTES, (int)$p['c']));
}

// 라운드 최종 그림을 칸 수만큼의 문자열로 ('.' = 빈칸, 0~f = 색 번호)
function round_grids($roundIds)
{
    $grids = [];
    if (!$roundIds) return $grids;
    $n = BOARD_SIZE * BOARD_SIZE;
    foreach ($roundIds as $id) {
        $grids[$id] = str_repeat('.', $n);
    }
    $in = implode(',', array_fill(0, count($roundIds), '?'));
    $rows = db_all(
        "SELECT round_id, x, y, color FROM pixels WHERE round_id IN ($in) ORDER BY id",
        str_repeat('i', count($roundIds)),
        array_values($roundIds)
    );
    foreach ($rows as $p) {
        $grids[$p['round_id']][$p['y'] * BOARD_SIZE + $p['x']] = dechex($p['color']);
    }
    return $grids;
}
