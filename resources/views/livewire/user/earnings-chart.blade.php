<div x-data="chartComponentData()">
    <div class="grid grid-cols-1 gap-6 mb-6">
        <div class="bg-card-light dark:bg-card-dark p-4 sm:p-6 rounded-xl shadow-md">
            <div class="flex flex-wrap justify-between items-center mb-4 gap-3">
                <h3 class="text-lg sm:text-xl font-semibold text-heading-light dark:text-heading-dark">Statistics Visualization</h3>
            </div>
            <div class="h-[250px] sm:h-[350px] lg:h-[400px]" id="chart" wire:ignore></div>
        </div>
        <div class="bg-card-light dark:bg-card-dark p-4 sm:p-6 rounded-xl shadow-md">
            <h3 class="text-lg sm:text-xl font-semibold text-heading-light dark:text-heading-dark mb-4">Daily Statistics</h3>
            @if ($dailyStats->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4">
                    @foreach ($dailyStats as $dayStats)
                        <div class="p-4 bg-background-light dark:bg-background-dark rounded-lg">
                            <p class="font-semibold text-heading-light dark:text-heading-dark">{{ \Carbon\Carbon::parse($dayStats['date'])->format('l, d M') }}</p>
                            <p class="text-sm text-text-light dark:text-text-dark">{{ $dayStats['views'] }} Clicks &bull; {{ $dayStats['paid_views'] ?? 0 }} Paid</p>
                            <div class="mt-2 text-right">
                                <p class="font-bold text-green-500">${{ $dayStats['publisher_earnings'] >= 0.01 ? number_format($dayStats['publisher_earnings'], 2) : number_format($dayStats['publisher_earnings'], 4) }}</p>
                                <p class="text-sm text-text-light dark:text-text-dark">${{ number_format($dayStats['cpm'], 2) }} CPM</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-gray-600 dark:text-gray-400">No daily statistics available.</p>
            @endif
        </div>
    </div>

    @push('scripts')
    <script>
        function chartComponentData() {
            return {
                chart: null,
                currentData: @json($statsData),
                formatDateLabel(dateStr) {
                    return new Date(dateStr + 'T00:00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                },
                buildSeries(data) {
                    return [
                        { name: 'Views', data: data.map(item => Number(item.views || 0)) },
                        { name: 'Earnings ($)', data: data.map(item => Number(Number(item.publisher_earnings || 0).toFixed(4))) },
                        { name: 'CPM ($)', data: data.map(item => Number(Number(item.cpm || 0).toFixed(2))) }
                    ];
                },
                init() {
                    this.renderChart(this.currentData);

                    Livewire.on('chartDataUpdated', event => {
                        const rows = Array.isArray(event) ? (event[0]?.data ?? event[0]) : (event?.data ?? event);
                        if (Array.isArray(rows)) {
                            this.currentData = rows;
                            this.updateChart(rows);
                        }
                    });

                    window.addEventListener('theme-changed', () => {
                        if (this.chart) {
                            this.chart.destroy();
                            this.chart = null;
                        }
                        this.renderChart(this.currentData);
                    });
                },
                updateChart(data) {
                    if (!this.chart) {
                        this.renderChart(data);
                        return;
                    }

                    this.chart.updateOptions({
                        series: this.buildSeries(data),
                        xaxis: {
                            categories: data.map(item => this.formatDateLabel(item.date))
                        }
                    });
                },
                renderChart(chartData) {
                    const chartElement = document.querySelector('#chart');
                    if (!chartElement || typeof ApexCharts === 'undefined') return;

                    const isDarkMode = document.documentElement.classList.contains('dark');
                    const axisTextColor = isDarkMode ? '#94a3b8' : '#64748b';

                    const options = {
                        chart: {
                            type: 'area',
                            height: '100%',
                            toolbar: { show: false },
                            zoom: { enabled: false },
                            background: 'transparent'
                        },
                        series: this.buildSeries(chartData),
                        xaxis: {
                            categories: chartData.map(item => this.formatDateLabel(item.date)),
                            labels: { style: { colors: axisTextColor } },
                            axisBorder: { show: false },
                            axisTicks: { show: false }
                        },
                        yaxis: [
                            {
                                seriesName: 'Views',
                                title: { text: 'Views', style: { color: axisTextColor } },
                                labels: {
                                    style: { colors: axisTextColor },
                                    formatter: val => Math.round(Number(val || 0))
                                }
                            },
                            {
                                seriesName: 'Earnings ($)',
                                opposite: true,
                                title: { text: 'Earnings ($)', style: { color: axisTextColor } },
                                labels: {
                                    style: { colors: axisTextColor },
                                    formatter: val => '$' + Number(val || 0).toFixed(4)
                                }
                            },
                            {
                                seriesName: 'CPM ($)',
                                show: false,
                                opposite: true,
                                title: { text: 'CPM ($)', style: { color: axisTextColor } },
                                labels: {
                                    formatter: val => '$' + Number(val || 0).toFixed(2)
                                }
                            }
                        ],
                        colors: ['#3b82f6', '#10b981', '#f59e0b'],
                        dataLabels: { enabled: false },
                        stroke: { curve: 'smooth', width: 2 },
                        grid: { borderColor: isDarkMode ? '#334155' : '#e2e8f0', strokeDashArray: 5 },
                        fill: {
                            type: 'gradient',
                            gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.1, stops: [0, 90, 100] }
                        },
                        tooltip: {
                            theme: isDarkMode ? 'dark' : 'light',
                            shared: true,
                            intersect: false
                        },
                        legend: {
                            position: 'bottom',
                            horizontalAlign: 'center',
                            labels: { colors: isDarkMode ? '#ffffff' : '#0f172a' }
                        }
                    };

                    this.chart = new ApexCharts(chartElement, options);
                    this.chart.render();
                }
            };
        }
    </script>
    @endpush
</div>
