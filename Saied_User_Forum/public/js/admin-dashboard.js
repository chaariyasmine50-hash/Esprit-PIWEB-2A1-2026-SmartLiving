(() => {
  const locale = document.documentElement.lang || 'en';
  const monthLabelFormatter = new Intl.DateTimeFormat(locale, { month: 'short', timeZone: 'UTC' });
  const monthTitleFormatter = new Intl.DateTimeFormat(locale, { month: 'long', year: 'numeric', timeZone: 'UTC' });
  const numberFormatter = new Intl.NumberFormat(locale);
  const formatMonth = (value, formatter) => {
    const match = /^(\d{4})-(\d{2})$/.exec(String(value));
    if (!match) return String(value);
    return formatter.format(new Date(Date.UTC(Number(match[1]), Number(match[2]) - 1, 1)));
  };
  const colors = {
    users: '#0f766e',
    posts: '#2563eb',
    comments: '#16a34a',
    reactions: '#7c3aed',
    reports: '#dc2626',
    warnings: '#d97706'
  };

  const drawChart = canvas => {
    const rows = JSON.parse(canvas.dataset.series || '[]');
    const keys = (canvas.dataset.keys || '').split(',').filter(Boolean);
    const labels = (canvas.dataset.labels || '').split(',');
    const bounds = canvas.getBoundingClientRect();
    if (!bounds.width || !rows.length || !keys.length) return;

    const ratio = window.devicePixelRatio || 1;
    canvas.width = Math.round(bounds.width * ratio);
    canvas.height = Math.round(bounds.height * ratio);
    const context = canvas.getContext('2d');
    context.scale(ratio, ratio);
    context.direction = document.documentElement.dir === 'rtl' ? 'rtl' : 'ltr';

    const width = bounds.width;
    const height = bounds.height;
    const margin = { top: 16, right: 12, bottom: 36, left: 36 };
    const chartWidth = width - margin.left - margin.right;
    const chartHeight = height - margin.top - margin.bottom;
    const maxValue = Math.max(1, ...rows.flatMap(row => keys.map(key => Number(row[key]) || 0)));
    const slotWidth = chartWidth / rows.length;
    const barWidth = Math.max(2, Math.min(16, (slotWidth * 0.72) / keys.length));

    context.clearRect(0, 0, width, height);
    context.font = '11px system-ui, sans-serif';
    context.textBaseline = 'middle';
    context.fillStyle = '#64748b';
    context.strokeStyle = '#e2e8f0';
    context.lineWidth = 1;

    for (let tick = 0; tick <= 4; tick++) {
      const value = Math.round(maxValue * tick / 4);
      const y = margin.top + chartHeight - (chartHeight * tick / 4);
      context.beginPath();
      context.moveTo(margin.left, y);
      context.lineTo(width - margin.right, y);
      context.stroke();
      context.textAlign = 'right';
      context.fillText(numberFormatter.format(value), margin.left - 7, y);
    }

    rows.forEach((row, rowIndex) => {
      const center = margin.left + rowIndex * slotWidth + slotWidth / 2;
      keys.forEach((key, keyIndex) => {
        const value = Number(row[key]) || 0;
        const barHeight = (value / maxValue) * chartHeight;
        const x = center + (keyIndex - (keys.length - 1) / 2) * barWidth - barWidth / 2;
        context.fillStyle = colors[key] || '#475569';
        context.fillRect(x, margin.top + chartHeight - barHeight, barWidth - 1, barHeight);
      });
      if (rowIndex % 2 === 0 || rows.length < 8) {
        context.fillStyle = '#64748b';
        context.textAlign = 'center';
        context.fillText(formatMonth(row.label, monthLabelFormatter), center, height - 14);
      }
    });

    canvas.onpointermove = event => {
      const x = event.offsetX - margin.left;
      const index = Math.max(0, Math.min(rows.length - 1, Math.floor(x / slotWidth)));
      const row = rows[index];
      canvas.title = formatMonth(row.label, monthTitleFormatter) + ': ' + keys.map((key, i) =>
        (labels[i] || key) + ' ' + numberFormatter.format(Number(row[key]) || 0)
      ).join(', ');
    };
  };

  const charts = [...document.querySelectorAll('canvas[data-dashboard-chart]')];
  if (!charts.length) return;
  charts.forEach(drawChart);
  if ('ResizeObserver' in window) {
    const observer = new ResizeObserver(entries => entries.forEach(entry => drawChart(entry.target)));
    charts.forEach(chart => observer.observe(chart));
  } else {
    window.addEventListener('resize', () => charts.forEach(drawChart));
  }
})();
