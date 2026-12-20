<?php
// ===== DB 설정 =====
// 로컬(XAMPP)과 닷홈을 주소로 구분한다.
$isLocal = in_array($_SERVER['SERVER_NAME'] ?? 'localhost', ['localhost', '127.0.0.1'], true)
    || PHP_SAPI === 'cli';

if ($isLocal) {
    define('DB_HOST', '127.0.0.1');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'pixelboard');
} else {
    // 닷홈: DB명과 사용자는 닷홈 아이디와 같다.
    define('DB_HOST', 'localhost');
    define('DB_USER', 'dhkdgnleh');
    define('DB_PASS', '');          // ← 닷홈 DB 비밀번호를 여기에 직접 입력
    define('DB_NAME', 'dhkdgnleh');
}

// ===== 게임 설정 =====
define('BOARD_SIZE', 32);         // 캔버스 한 변 칸 수
define('COOLDOWN_SEC', 3);        // 한 칸 칠한 뒤 기다리는 시간(초)
define('ROUND_MINUTES', 1440);    // 한 주제가 유지되는 시간(분) = 24시간
define('DONE_VOTES', 3);          // 완성 투표 최대 필요 인원 (참여자가 적으면 참여자 수만큼)
define('MIN_PIXELS_TO_VOTE', 30); // 이만큼 칠해져야 완성 투표 가능
define('AVATAR_MAX_BYTES', 2 * 1024 * 1024);

// 16색 팔레트 (인덱스 0~15)
define('PALETTE', [
    '#FFFFFF', '#C2C3C7', '#5F574F', '#1D1D21',
    '#FF004D', '#FFA300', '#FFEC27', '#00E436',
    '#008751', '#29ADFF', '#1D2B53', '#7E2553',
    '#FF77A8', '#FFCCAA', '#AB5236', '#83769C',
]);
