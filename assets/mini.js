// 썸네일: data-grid 문자열('.'=빈칸, 0~f=색)을 캔버스에 그린다
(function () {
  const { size, palette } = window.PB;
  document.querySelectorAll('canvas.mini').forEach((cv) => {
    const g = cv.dataset.grid || '';
    cv.width = size;
    cv.height = size;
    const ctx = cv.getContext('2d');
    ctx.fillStyle = '#F7F3EA';
    ctx.fillRect(0, 0, size, size);
    for (let i = 0; i < g.length; i++) {
      if (g[i] === '.') continue;
      ctx.fillStyle = palette[parseInt(g[i], 16)];
      ctx.fillRect(i % size, Math.floor(i / size), 1, 1);
    }
  });
})();
