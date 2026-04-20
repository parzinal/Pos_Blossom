(() => {
    const root = document.querySelector('[data-live-dashboard]');
    if (!root) {
        return;
    }

    const endpoint = root.getAttribute('data-endpoint');
    if (!endpoint) {
        return;
    }

    const refreshMsRaw = Number(root.getAttribute('data-refresh-ms') || '25000');
    const refreshMs = Number.isFinite(refreshMsRaw) && refreshMsRaw > 0 ? refreshMsRaw : 25000;

    const statElements = new Map();
    root.querySelectorAll('[data-stat]').forEach((element) => {
        const key = element.getAttribute('data-stat');
        if (!key) {
            return;
        }

        statElements.set(key, element);
        const text = (element.textContent || '').replace(/[^0-9.-]/g, '');
        const current = Number(text || '0');
        element.setAttribute('data-current', Number.isFinite(current) ? String(current) : '0');
    });

    const liveTimeElement = root.querySelector('[data-live-time]');
    const chartCanvas = root.querySelector('[data-trend-chart]');

    let chart = null;
    let refreshTimer = null;
    let liveClockTimer = null;
    let liveClockValue = new Date();

    function safeNumber(value) {
        const numeric = Number(value || 0);
        if (!Number.isFinite(numeric)) {
            return 0;
        }

        const limit = 1_000_000_000_000_000;
        return Math.max(-limit, Math.min(limit, numeric));
    }

    function formatCompact(value, digits = 2) {
        const abs = Math.abs(value);
        if (abs >= 1_000_000_000) {
            return `${(value / 1_000_000_000).toFixed(digits)}B`;
        }
        if (abs >= 1_000_000) {
            return `${(value / 1_000_000).toFixed(digits)}M`;
        }
        if (abs >= 1_000) {
            return `${(value / 1_000).toFixed(1)}K`;
        }

        return value.toFixed(digits);
    }

    function formatValue(value, format) {
        const numeric = safeNumber(value);
        if (format === 'currency') {
            if (Math.abs(numeric) >= 10_000_000) {
                return `PHP ${formatCompact(numeric, 2)}`;
            }

            return `PHP ${new Intl.NumberFormat('en-PH', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            }).format(numeric)}`;
        }

        if (Math.abs(numeric) >= 1_000_000) {
            return formatCompact(numeric, 2);
        }

        return new Intl.NumberFormat('en-US').format(Math.round(numeric));
    }

    function animateStat(element, targetValue) {
        const rafId = Number(element.getAttribute('data-raf-id') || '0');
        if (rafId > 0) {
            cancelAnimationFrame(rafId);
        }

        const startValue = safeNumber(element.getAttribute('data-current') || '0');
        const safeStart = Number.isFinite(startValue) ? startValue : 0;
        const safeTarget = safeNumber(targetValue);
        const format = element.getAttribute('data-format') || 'number';

        if (Math.abs(safeTarget - safeStart) < 0.0001) {
            element.textContent = formatValue(safeTarget, format);
            element.setAttribute('data-current', String(safeTarget));
            return;
        }

        const duration = 700;
        const startAt = performance.now();

        function step(now) {
            const elapsed = Math.min(1, (now - startAt) / duration);
            const eased = 1 - Math.pow(1 - elapsed, 3);
            const value = safeStart + (safeTarget - safeStart) * eased;

            element.textContent = formatValue(value, format);
            if (elapsed < 1) {
                const nextRaf = requestAnimationFrame(step);
                element.setAttribute('data-raf-id', String(nextRaf));
                return;
            }

            element.setAttribute('data-current', String(safeTarget));
            element.removeAttribute('data-raf-id');
            element.classList.add('kpi-bump');
            setTimeout(() => element.classList.remove('kpi-bump'), 280);
        }

        const initialRaf = requestAnimationFrame(step);
        element.setAttribute('data-raf-id', String(initialRaf));
    }

    function updateStats(stats) {
        if (!stats || typeof stats !== 'object') {
            return;
        }

        Object.entries(stats).forEach(([key, value]) => {
            const element = statElements.get(key);
            if (!element) {
                return;
            }

            animateStat(element, Number(value || 0));
        });
    }

    function renderLiveTime(value) {
        if (!liveTimeElement) {
            return;
        }

        const parsed = value instanceof Date ? value : new Date();
        const timeValue = Number.isNaN(parsed.getTime()) ? new Date() : parsed;

        liveTimeElement.textContent = timeValue.toLocaleTimeString('en-PH', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
        });
    }

    function syncLiveClock(generatedAt) {
        const parsed = generatedAt ? new Date(generatedAt) : new Date();
        liveClockValue = Number.isNaN(parsed.getTime()) ? new Date() : parsed;
        renderLiveTime(liveClockValue);

        if (liveClockTimer !== null) {
            return;
        }

        liveClockTimer = window.setInterval(() => {
            if (!(liveClockValue instanceof Date) || Number.isNaN(liveClockValue.getTime())) {
                liveClockValue = new Date();
            } else {
                liveClockValue = new Date(liveClockValue.getTime() + 1000);
            }

            renderLiveTime(liveClockValue);
        }, 1000);
    }

    function buildChartConfig(labels, values) {
        return {
            type: 'line',
            data: {
                labels,
                datasets: [
                    {
                        label: 'Sales',
                        data: values,
                        borderColor: 'rgba(122, 0, 25, 1)',
                        backgroundColor: 'rgba(122, 0, 25, 0.2)',
                        borderWidth: 2.5,
                        tension: 0.33,
                        fill: true,
                        pointRadius: 3,
                        pointHoverRadius: 4,
                        pointBackgroundColor: 'rgba(242, 201, 76, 1)',
                        pointBorderColor: 'rgba(47, 50, 55, 0.92)',
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label(context) {
                                const number = Number(context.raw || 0);
                                return `PHP ${number.toLocaleString('en-PH', {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2,
                                })}`;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { color: 'rgba(148, 163, 184, 0.24)' },
                        ticks: { color: 'rgba(75, 85, 99, 0.9)' },
                    },
                    y: {
                        grid: { color: 'rgba(148, 163, 184, 0.24)' },
                        ticks: {
                            color: 'rgba(75, 85, 99, 0.9)',
                            callback(value) {
                                return `PHP ${Number(value || 0).toLocaleString('en-PH')}`;
                            },
                        },
                    },
                },
            },
        };
    }

    function updateTrend(trendData) {
        if (!chartCanvas || typeof Chart === 'undefined') {
            return;
        }

        const trend = Array.isArray(trendData) ? trendData : [];
        const labels = trend.map((item) => String(item.label || item.date || ''));
        const values = trend.map((item) => Number(item.value || 0));

        if (!chart) {
            chart = new Chart(chartCanvas, buildChartConfig(labels, values));
            return;
        }

        chart.data.labels = labels;
        chart.data.datasets[0].data = values;
        chart.update();
    }

    async function refreshDashboard() {
        try {
            const response = await fetch(endpoint, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                return;
            }

            const payload = await response.json();
            updateStats(payload.stats || {});
            updateTrend(payload.trend || []);
            syncLiveClock(payload.generated_at || null);
        } catch (error) {
            // Keep the existing dashboard values when refresh fails.
        }
    }

    syncLiveClock(null);
    refreshDashboard();

    refreshTimer = window.setInterval(refreshDashboard, refreshMs);
    window.addEventListener('beforeunload', () => {
        if (refreshTimer !== null) {
            clearInterval(refreshTimer);
        }

        if (liveClockTimer !== null) {
            clearInterval(liveClockTimer);
        }

        statElements.forEach((element) => {
            const rafId = Number(element.getAttribute('data-raf-id') || '0');
            if (rafId > 0) {
                cancelAnimationFrame(rafId);
            }
        });
    });
})();
