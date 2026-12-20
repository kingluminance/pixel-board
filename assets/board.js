// 한 칸씩 — 메인 캔버스
(function () {
  const PB = window.PB;
  const N = PB.size;
  const canvas = document.getElementById('board');
  const ctx = canvas.getContext('2d');
  const CELL = canvas.width / N;
  const $ = (id) => document.getElementById(id);

  // 칸마다 마지막 상태: {c, nick, ts}
  let grid = new Array(N * N).fill(null);
  let roundId = PB.round;
  let since = 0;
  let color = 4;
  let hover = null;
  let feed = [];
  let ends = 0;
  let offset = 0; // 서버시간 - 내시간
  let coolUntil = 0;
  let coolTotal = 1;
  let busy = false;
  let endPolledFor = 0;

  // ---------- 그리기 ----------
  function draw() {
    ctx.fillStyle = '#F7F3EA';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    for (let i = 0; i < N * N; i++) {
      const g = grid[i];
      if (g) {
        ctx.fillStyle = PB.palette[g.c];
        ctx.fillRect((i % N) * CELL, Math.floor(i / N) * CELL, CELL, CELL);
      }
    }
    // 격자
    ctx.strokeStyle = 'rgba(29,29,33,.07)';
    ctx.lineWidth = 1;
    ctx.beginPath();
    for (let k = 1; k < N; k++) {
      ctx.moveTo(k * CELL + 0.5, 0); ctx.lineTo(k * CELL + 0.5, canvas.height);
      ctx.moveTo(0, k * CELL + 0.5); ctx.lineTo(canvas.width, k * CELL + 0.5);
    }
    ctx.stroke();
    // 마우스 올린 칸 미리보기
    if (hover) {
      const x = hover.x * CELL, y = hover.y * CELL;
      if (PB.loggedIn && !coolingDown()) {
        ctx.globalAlpha = 0.6;
        ctx.fillStyle = PB.palette[color];
        ctx.fillRect(x, y, CELL, CELL);
        ctx.globalAlpha = 1;
      }
      ctx.strokeStyle = '#1D1D21';
      ctx.lineWidth = 3;
      ctx.strokeRect(x + 1.5, y + 1.5, CELL - 3, CELL - 3);
    }
  }

  function apply(p) {
    // p = [id, x, y, c, nick, ts]
    grid[p[2] * N + p[1]] = { c: p[3], nick: p[4], ts: p[5] };
    if (p[0] > since) since = p[0];
    feed.unshift(p);
  }

  // ---------- 서버와 주고받기 ----------
  async function poll() {
    try {
      const res = await fetch(`api/state.php?round=${roundId}&since=${since}`, { cache: 'no-store' });
      const data = await res.json();
      if (data.round.id !== roundId) {
        // 주제가 바뀜 → 새 캔버스
        const old = $('topic').textContent;
        roundId = data.round.id;
        grid = new Array(N * N).fill(null);
        since = 0;
        feed = [];
        toast(`'${old}' 완성! 새 주제는 '${data.round.title}'`, 5000);
      }
      data.pixels.forEach(apply);
      feed = feed.slice(0, 12);
      render(data);
    } catch (e) {
      console.warn(e);
    }
  }

  function render(data) {
    offset = data.now - Date.now() / 1000;
    ends = data.round.ends;
    $('topic').textContent = data.round.title;
    $('people').textContent = data.round.people;
    $('count').textContent = data.round.pixels;
    if (data.me && data.me.cooldown > 0 && !coolingDown()) startCool(data.me.cooldown);

    // 투표
    const v = data.vote;
    const dots = $('dots');
    dots.innerHTML = '';
    for (let i = 0; i < v.needed; i++) {
      const d = document.createElement('i');
      if (i < v.count) d.className = 'on';
      dots.appendChild(d);
    }
    const btn = $('voteBtn');
    btn.textContent = v.mine ? '투표 취소' : '완성 투표';
    btn.classList.toggle('ghost', v.mine);
    if (PB.loggedIn) {
      btn.disabled = !v.can;
      $('votehint').textContent = !v.joined
        ? '한 칸이라도 칠해야 완성 투표에 참여할 수 있어요.'
        : data.round.pixels < v.min_pixels
          ? `${v.min_pixels}칸 이상 칠해지면 투표할 수 있어요. (지금 ${data.round.pixels}칸)`
          : `참여자 ${v.needed}명이 투표하면 완성! 갤러리에 걸리고 다음 주제로 넘어가요.`;
    }

    // 피드
    const ol = $('feed');
    ol.innerHTML = '';
    if (!feed.length) {
      ol.innerHTML = '<li class="empty">아직 아무도 안 칠했어요. 첫 칸의 주인공이 되어보세요.</li>';
    } else {
      feed.forEach((p) => {
        const li = document.createElement('li');
        const sw = document.createElement('span');
        sw.className = 'sw';
        sw.style.background = PB.palette[p[3]];
        const b = document.createElement('b');
        b.textContent = p[4];
        const s = document.createElement('small');
        s.textContent = `(${p[1]}, ${p[2]}) · ${ago(p[5])}`;
        li.append(sw, b, s);
        ol.appendChild(li);
      });
    }

    // 직전 완성작
    const last = $('last');
    if (data.last_round) {
      last.hidden = false;
      last.href = `round.php?id=${data.last_round.id}`;
      last.innerHTML = '';
      const sp = document.createElement('span');
      sp.className = 'eyebrow';
      sp.textContent = '직전 완성작';
      const b = document.createElement('b');
      b.textContent = data.last_round.title + ' 다시보기 →';
      last.append(sp, b);
    }
    draw();
  }

  async function place(x, y) {
    if (!PB.loggedIn) {
      toast('로그인하면 칠할 수 있어요!');
      return;
    }
    if (coolingDown() || busy) {
      shake();
      return;
    }
    busy = true;
    const prev = grid[y * N + x];
    grid[y * N + x] = { c: color, nick: '나', ts: Date.now() / 1000 };
    startCool(3);
    draw();
    try {
      const body = new URLSearchParams({ x, y, c: color, round: roundId, csrf: PB.csrf });
      const res = await fetch('api/place.php', { method: 'POST', body });
      const data = await res.json();
      if (!res.ok) {
        grid[y * N + x] = prev;
        if (data.cooldown) startCool(data.cooldown); else coolUntil = 0;
        toast(data.message || '칠하지 못했어요.');
        if (data.error === 'round') poll();
      } else {
        startCool(data.cooldown);
      }
    } catch (e) {
      grid[y * N + x] = prev;
      coolUntil = 0;
      toast('연결이 끊겼어요. 잠시 후 다시 시도해 주세요.');
    }
    busy = false;
    draw();
    poll();
  }

  // ---------- 쿨타임 ----------
  function coolingDown() { return Date.now() < coolUntil; }
  function startCool(sec) {
    coolTotal = sec;
    coolUntil = Date.now() + sec * 1000;
  }
  function tickCool() {
    const bar = $('coolbar');
    if (bar) {
      const left = Math.max(0, coolUntil - Date.now());
      bar.style.width = (100 - (left / (coolTotal * 1000)) * 100) + '%';
      $('cool').classList.toggle('ready', left === 0);
      $('cooltext').textContent = left > 0 ? `${Math.ceil(left / 1000)}초 쉬는 중…` : '칠할 수 있어요! 칸을 누르세요';
    }
    canvas.style.cursor = PB.loggedIn && coolingDown() ? 'wait' : 'crosshair';
    // 남은 시간
    if (ends) {
      let s = Math.max(0, Math.floor(ends - (Date.now() / 1000 + offset)));
      const hh = String(Math.floor(s / 3600)).padStart(2, '0');
      const mm = String(Math.floor((s % 3600) / 60)).padStart(2, '0');
      const ss = String(s % 60).padStart(2, '0');
      $('timer').textContent = `${hh}:${mm}:${ss}`;
      if (s === 0 && endPolledFor !== ends) {
        endPolledFor = ends;
        setTimeout(poll, 1500);
      }
    }
    requestAnimationFrame(tickCool);
  }

  // ---------- 입력 ----------
  function cellAt(e) {
    const r = canvas.getBoundingClientRect();
    const x = Math.floor(((e.clientX - r.left) / r.width) * N);
    const y = Math.floor(((e.clientY - r.top) / r.height) * N);
    if (x < 0 || y < 0 || x >= N || y >= N) return null;
    return { x, y };
  }

  canvas.addEventListener('mousemove', (e) => {
    const c = cellAt(e);
    const tip = $('tip');
    if (!c) return;
    if (!hover || hover.x !== c.x || hover.y !== c.y) {
      hover = c;
      draw();
    }
    const g = grid[c.y * N + c.x];
    tip.hidden = false;
    tip.textContent = g ? `(${c.x}, ${c.y}) · ${g.nick} · ${ago(g.ts)}` : `(${c.x}, ${c.y}) · 빈칸`;
    const r = canvas.getBoundingClientRect();
    const box = canvas.parentElement.getBoundingClientRect();
    tip.style.left = (e.clientX - box.left + 14) + 'px';
    tip.style.top = (e.clientY - box.top + 14) + 'px';
    void r;
  });
  canvas.addEventListener('mouseleave', () => {
    hover = null;
    $('tip').hidden = true;
    draw();
  });
  canvas.addEventListener('click', (e) => {
    const c = cellAt(e);
    if (c) place(c.x, c.y);
  });

  document.querySelectorAll('#palette button').forEach((b) => {
    b.addEventListener('click', () => {
      document.querySelector('#palette .on')?.classList.remove('on');
      b.classList.add('on');
      color = +b.dataset.c;
      draw();
    });
  });
  // 숫자키 1~9, 0으로도 색 고르기
  document.addEventListener('keydown', (e) => {
    if (e.target.tagName === 'INPUT') return;
    const k = '1234567890'.indexOf(e.key);
    if (k >= 0) document.querySelectorAll('#palette button')[k]?.click();
  });

  $('voteBtn').addEventListener('click', async () => {
    const body = new URLSearchParams({ round: roundId, csrf: PB.csrf });
    const res = await fetch('api/vote.php', { method: 'POST', body });
    const data = await res.json();
    if (!res.ok) toast(data.message);
    else if (data.ended) toast('완성! 갤러리에 걸었어요 🎉', 4000);
    poll();
  });

  // ---------- 작은 도우미 ----------
  function ago(ts) {
    const d = Math.max(0, Math.floor(Date.now() / 1000 + offset - ts));
    if (d < 10) return '방금';
    if (d < 60) return `${d}초 전`;
    if (d < 3600) return `${Math.floor(d / 60)}분 전`;
    if (d < 86400) return `${Math.floor(d / 3600)}시간 전`;
    return `${Math.floor(d / 86400)}일 전`;
  }
  let toastTimer;
  function toast(msg, ms = 2600) {
    const t = $('toast');
    t.textContent = msg;
    t.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => (t.hidden = true), ms);
  }
  function shake() {
    canvas.parentElement.classList.remove('shake');
    void canvas.offsetWidth;
    canvas.parentElement.classList.add('shake');
  }

  draw();
  poll();
  setInterval(poll, 2000);
  requestAnimationFrame(tickCool);
})();
