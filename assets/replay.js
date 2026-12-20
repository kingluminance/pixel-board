// 완성작 타임랩스 재생
(function () {
  const { size: N, palette } = window.PB;
  const { names, steps, title } = window.REPLAY;
  const cv = document.getElementById('replay');
  const ctx = cv.getContext('2d');
  const CELL = cv.width / N;
  const scrub = document.getElementById('scrub');
  const playBtn = document.getElementById('play');
  const who = document.getElementById('who');
  const stepEl = document.getElementById('step');

  let pos = steps.length; // 지금까지 그린 단계 수
  let playing = false;
  let speed = 4;
  let acc = 0;
  let lastT = 0;

  function drawUpTo(n) {
    ctx.fillStyle = '#F7F3EA';
    ctx.fillRect(0, 0, cv.width, cv.height);
    for (let i = 0; i < n; i++) {
      const s = steps[i];
      ctx.fillStyle = palette[s[2]];
      ctx.fillRect(s[0] * CELL, s[1] * CELL, CELL, CELL);
    }
    if (playing && n > 0 && n < steps.length) {
      const s = steps[n - 1];
      ctx.strokeStyle = '#1D1D21';
      ctx.lineWidth = 3;
      ctx.strokeRect(s[0] * CELL + 1.5, s[1] * CELL + 1.5, CELL - 3, CELL - 3);
      who.textContent = `${names[s[3]]} 님이 칠하는 중`;
      who.hidden = false;
    } else {
      who.hidden = true;
    }
    scrub.value = n;
    stepEl.textContent = `${n} / ${steps.length}`;
  }

  function frame(t) {
    if (!playing) return;
    const dt = lastT ? t - lastT : 16;
    lastT = t;
    // 기본: 초당 칸 수 = 전체 길이에 맞춰 약 12초에 끝나도록 × 속도
    const perSec = Math.max(8, steps.length / 12) * (speed / 4);
    acc += (dt / 1000) * perSec;
    const add = Math.floor(acc);
    if (add > 0) {
      acc -= add;
      pos = Math.min(steps.length, pos + add);
      drawUpTo(pos);
    }
    if (pos >= steps.length) {
      stop();
      return;
    }
    requestAnimationFrame(frame);
  }

  function start() {
    if (pos >= steps.length) pos = 0;
    playing = true;
    lastT = 0;
    acc = 0;
    playBtn.textContent = '❚❚ 멈춤';
    requestAnimationFrame(frame);
  }
  function stop() {
    playing = false;
    playBtn.textContent = '▶ 재생';
    drawUpTo(pos);
  }

  playBtn.addEventListener('click', () => (playing ? stop() : start()));
  scrub.addEventListener('input', () => {
    pos = +scrub.value;
    drawUpTo(pos);
  });
  document.querySelectorAll('[data-speed]').forEach((b) => {
    b.addEventListener('click', () => {
      document.querySelector('[data-speed].on')?.classList.remove('on');
      b.classList.add('on');
      speed = +b.dataset.speed;
    });
  });
  document.getElementById('png').addEventListener('click', () => {
    // 완성본을 칸당 16px 이미지로 저장
    const out = document.createElement('canvas');
    out.width = out.height = N * 16;
    const o = out.getContext('2d');
    o.fillStyle = '#F7F3EA';
    o.fillRect(0, 0, out.width, out.height);
    steps.forEach((s) => {
      o.fillStyle = palette[s[2]];
      o.fillRect(s[0] * 16, s[1] * 16, 16, 16);
    });
    const a = document.createElement('a');
    a.download = `한칸씩-${title}.png`;
    a.href = out.toDataURL('image/png');
    a.click();
  });

  drawUpTo(pos);
})();
