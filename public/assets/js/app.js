(() => {
    const canvas = document.querySelector('#stock-movements-chart');

    if (!canvas || typeof Chart === 'undefined') {
        return;
    }

    const rows = JSON.parse(canvas.dataset.chart || '[]');
    const labels = rows.map((row) => row.day);

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                { label: 'Entrées', data: rows.map((row) => Number(row.entries)), backgroundColor: '#315edb' },
                { label: 'Sorties', data: rows.map((row) => Number(row.exits)), backgroundColor: '#ef8b48' },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true } },
        },
    });
})();
