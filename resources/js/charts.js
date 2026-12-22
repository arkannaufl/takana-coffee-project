export async function initCashCharts() {
    const containers = document.querySelectorAll('[data-cash-chart]');

    if (containers.length === 0) {
        return;
    }

    const { default: ApexCharts } = await import('apexcharts');

    containers.forEach((container) => {
        const series = JSON.parse(container.dataset.series || '{}');
        const kind = container.dataset.cashChart;
        const height = Number(container.dataset.height || 320);
        const isDark = document.documentElement.classList.contains('dark');
        const labelColor = isDark ? '#d1d5db' : '#374151';

        const base = {
            chart: {
                height,
                fontFamily: 'inherit',
                foreColor: labelColor,
                toolbar: { show: false },
                background: 'transparent',
            },
            dataLabels: { enabled: false },
            legend: { position: 'top', horizontalAlign: 'left' },
            grid: { borderColor: isDark ? '#1f2937' : '#e5e7eb', strokeDashArray: 4 },
            tooltip: {
                y: { formatter: (value) => `Rp ${Number(value).toLocaleString('id-ID')}` },
            },
        };

        const options = kind === 'category'
            ? {
                  ...base,
                  series: [{ name: 'Pengeluaran', data: series.values || [] }],
                  chart: { ...base.chart, type: 'bar' },
                  plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '55%' } },
                  colors: ['#465fff'],
                  xaxis: { categories: series.labels || [] },
              }
            : kind === 'audit'
              ? {
                    ...base,
                    series: [
                        { name: 'Kas Masuk', type: 'column', data: series.masuk || [] },
                        { name: 'Kas Keluar', type: 'column', data: series.keluar || [] },
                        { name: 'Laba Bersih', type: 'line', data: series.net || [] },
                    ],
                    chart: { ...base.chart, type: 'bar', stacked: false },
                    colors: ['#12b76a', '#f04438', '#465fff'],
                    stroke: { width: [0, 0, 3], curve: 'smooth' },
                    plotOptions: { bar: { columnWidth: '55%', borderRadius: 3 } },
                    xaxis: { categories: series.labels || [] },
                }
              : {
                    ...base,
                    series: [
                        { name: 'Kas Masuk', data: series.masuk || [] },
                        { name: 'Kas Keluar', data: series.keluar || [] },
                    ],
                    chart: { ...base.chart, type: 'line' },
                    colors: ['#12b76a', '#f04438'],
                    stroke: { curve: 'smooth', width: 2 },
                    xaxis: { categories: series.labels || [] },
                };

        new ApexCharts(container, options).render();
    });
}
