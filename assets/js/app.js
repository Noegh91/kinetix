(() => {
    const navToggle = document.querySelector('[data-nav-toggle]');
    const nav = document.querySelector('[data-nav]');
    if (navToggle && nav) {
        navToggle.addEventListener('click', () => {
            const expanded = navToggle.getAttribute('aria-expanded') === 'true';
            navToggle.setAttribute('aria-expanded', String(!expanded));
            nav.classList.toggle('open', !expanded);
        });
    }

    document.querySelectorAll('[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm') || '¿Confirmas esta acción?';
            if (!window.confirm(message)) event.preventDefault();
        });
    });

    const chartCanvas = document.getElementById('attendance-chart');
    if (chartCanvas && window.Chart) {
        fetch('api.php?action=asistencias_semana', { headers: { Accept: 'application/json' } })
            .then((response) => {
                if (!response.ok) throw new Error('No se pudieron cargar las asistencias.');
                return response.json();
            })
            .then((payload) => {
                if (!Array.isArray(payload.data)) throw new Error('La respuesta de asistencias no es válida.');
                new Chart(chartCanvas, {
                    type: 'bar',
                    data: {
                        labels: payload.data.map((item) => item.dia),
                        datasets: [{
                            label: 'Asistencias',
                            data: payload.data.map((item) => Number(item.total)),
                            backgroundColor: '#C6FF00',
                            borderRadius: 6,
                            maxBarThickness: 42
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { ticks: { color: '#94A3B8' }, grid: { display: false } },
                            y: { beginAtZero: true, ticks: { color: '#94A3B8', precision: 0 }, grid: { color: '#2A2F39' } }
                        }
                    }
                });
            })
            .catch(() => {
                const message = document.createElement('p');
                message.className = 'field-help';
                message.textContent = 'No fue posible cargar la gráfica de asistencias.';
                chartCanvas.parentElement.append(message);
            });
    }
})();
