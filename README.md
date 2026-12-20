# 한 칸씩 — 다같이 그리는 픽셀 낙서판

고급웹프로그래밍 기말 과제 · PHP + MySQL(MySQLi) · 배포: http://dhkdgnleh.dothome.co.kr

주제가 하나 나오면 접속한 사람들이 32×32 캔버스에 **한 칸씩** 칠해서 그림 하나를 같이 완성한다.
참여자가 "다 그렸다" 투표를 하거나 24시간이 지나면 그림이 갤러리에 걸리고, 다음 주제가 나온다.

## 기능

| 기능 | 파일 | 쓴 기술 |
|---|---|---|
| 회원가입·로그인·로그아웃 | register.php, login.php, logout.php | 세션, `password_hash`/`password_verify`, CSRF 토큰 |
| 공용 캔버스 (2초마다 갱신) | index.php, assets/board.js, api/state.php | fetch + JSON, `since` 이후 기록만 조회 |
| 한 칸 칠하기 + 3초 쿨타임 | api/place.php | INSERT, 조건부 UPDATE로 동시 클릭 방지 |
| 완성 투표 → 다음 주제 | api/vote.php | 복합 기본키, `COUNT`, `GET_LOCK` |
| 주제 자동 교체 | inc/bootstrap.php `current_round()` | 날짜 비교, 제안 주제 우선 → 무작위 |
| 갤러리 (검색·페이지) | gallery.php, assets/mini.js | `LEFT JOIN` + `GROUP BY`, `LIKE`, `LIMIT/OFFSET` |
| 타임랩스 재생·PNG 저장 | round.php, assets/replay.js | 칠한 순서대로 다시 그리기 |
| 참여자 순위·색 통계·격전지 | round.php | `GROUP BY ... ORDER BY COUNT(*)` |
| 주제 제안 (등록·수정·삭제) | topics.php | CRUD, 본인 것만 수정·삭제 |
| 마이페이지 (프로필 사진 업로드) | mypage.php | `$_FILES`, `getimagesize` 검사, 무작위 파일명 |

보안: 모든 SQL은 prepared statement, 출력은 `htmlspecialchars`, POST마다 CSRF 토큰, 업로드 폴더 스크립트 실행 차단.

## DB 테이블

- `users` 회원 · `topics` 주제 (`suggested_by` → users)
- `rounds` 주제 하나를 그리는 한 판 (`topic_id` → topics)
- `pixels` 칠한 기록 전부 (`round_id`, `user_id`) — 최종 그림 = 칸마다 마지막 기록
- `votes` 완성 투표 (`round_id` + `user_id` 복합 기본키)

## 닷홈 배포 순서

1. **DB 만들기**: http://dhkdgnleh.dothome.co.kr/myadmin 로그인 → 왼쪽 `dhkdgnleh` DB 선택 → **SQL** 탭
   - `schema.sql` 내용 전체 붙여넣고 실행
   - 이어서 `demo_seed.sql` 내용 붙여넣고 실행 (갤러리 데모 그림 3장, 선택)
2. **config.php 수정**: `DB_PASS` 의 `''` 안에 닷홈 DB 비밀번호 입력
3. **FTP 업로드** (FileZilla → `/html` 폴더): 아래만 올린다
   ```
   index.php  login.php  logout.php  register.php  mypage.php
   gallery.php  round.php  topics.php  config.php
   api/   assets/   inc/   uploads/(.htaccess 포함)
   ```
   `schema.sql`, `demo_seed.sql`, `tools/`, `README.md` 는 올리지 않는다.
4. **uploads 권한**: FileZilla에서 `uploads` 폴더 우클릭 → 파일 권한 → `707` (프로필 사진 저장용)
5. http://dhkdgnleh.dothome.co.kr 접속 → 가입 → 한 칸 칠해보기

## 로컬 실행 (XAMPP)

```
mysql -uroot -e "CREATE DATABASE pixelboard CHARACTER SET utf8mb4"
mysql -uroot pixelboard < schema.sql
mysql -uroot pixelboard < demo_seed.sql
php -S localhost:8080
```

## 설정 (config.php)

`BOARD_SIZE` 캔버스 크기 · `COOLDOWN_SEC` 쿨타임 · `ROUND_MINUTES` 주제 유지 시간 · `DONE_VOTES` 완성 투표 인원 · `MIN_PIXELS_TO_VOTE` 투표 가능 최소 칸 수
