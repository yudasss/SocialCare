@extends('layouts.app')

@php
    $hidePageHeader = true;
    $breadcrumbs = [
        ['label' => 'Dashboard ' . $roleName, 'url' => '']
    ];
@endphp

@section('dashboard-content')
<div class="space-y-6">
    @if ($user->hasRole(\App\Enums\RoleEnum::SUPER_ADMIN_PLATFORM->value) || $user->isSuperAdmin())
        @include('dashboard.roles.super-admin')
    @elseif ($user->hasRole(\App\Enums\RoleEnum::FINANCE->value))
        @include('dashboard.roles.finance')
    @elseif ($user->hasRole(\App\Enums\RoleEnum::VERIFIKATOR_DONASI->value))
        @include('dashboard.roles.verifikator')
    @elseif ($user->hasRole(\App\Enums\RoleEnum::MANAJER_PROGRAM->value))
        @include('dashboard.roles.manajer-program')
    @elseif ($user->hasRole(\App\Enums\RoleEnum::PETUGAS_SOSIAL->value))
        @include('dashboard.roles.petugas-sosial')
    @elseif ($user->hasRole(\App\Enums\RoleEnum::AUDITOR->value))
        @include('dashboard.roles.auditor')
    @elseif ($user->hasRole(\App\Enums\RoleEnum::RELAWAN->value))
        @include('dashboard.roles.relawan')
    @elseif ($user->hasRole(\App\Enums\RoleEnum::DONATUR->value))
        @include('dashboard.roles.donatur')
    @elseif ($user->hasRole(\App\Enums\RoleEnum::PENERIMA_BANTUAN->value))
        @include('dashboard.roles.mustahik')
    @else
        @include('dashboard.roles.admin-organisasi')
    @endif
</div>

{{-- Script Chart.js Helper Functions --}}
<script>
function dashboardTrendChart() {
    return {
        chart: null,
        chartType: 'bar',
        init() {
            this.$nextTick(() => this.renderChart());
        },
        setType(nextType) {
            if (this.chartType === nextType) return;
            this.chartType = nextType;
            this.renderChart();
        },
        renderChart() {
            const canvas = this.$refs.trendCanvas;
            if (!canvas || typeof window.Chart === 'undefined') return;

            if (this.chart) {
                this.chart.destroy();
                this.chart = null;
            }

            const labels = @json($monthlyTrends['labels'] ?? []);
            const donations = @json($monthlyTrends['donations'] ?? []);
            const distributions = @json($monthlyTrends['distributions'] ?? []);

            const ctx = canvas.getContext('2d');
            const height = canvas.clientHeight || 260;

            const orangeBarGrad = ctx.createLinearGradient(0, 0, 0, height);
            orangeBarGrad.addColorStop(0, 'rgba(207, 62, 9, 0.98)');
            orangeBarGrad.addColorStop(1, 'rgba(249, 115, 22, 0.72)');

            const inkBarGrad = ctx.createLinearGradient(0, 0, 0, height);
            inkBarGrad.addColorStop(0, 'rgba(15, 23, 42, 0.92)');
            inkBarGrad.addColorStop(1, 'rgba(71, 85, 105, 0.70)');

            const orangeAreaGrad = ctx.createLinearGradient(0, 0, 0, height);
            orangeAreaGrad.addColorStop(0, 'rgba(207, 62, 9, 0.28)');
            orangeAreaGrad.addColorStop(1, 'rgba(207, 62, 9, 0.01)');

            const inkAreaGrad = ctx.createLinearGradient(0, 0, 0, height);
            inkAreaGrad.addColorStop(0, 'rgba(15, 23, 42, 0.14)');
            inkAreaGrad.addColorStop(1, 'rgba(15, 23, 42, 0.01)');

            const isBar = this.chartType === 'bar';

            this.chart = new window.Chart(ctx, {
                type: this.chartType,
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Pemasukan Donasi',
                            data: donations,
                            borderColor: '#cf3e09',
                            backgroundColor: isBar ? orangeBarGrad : orangeAreaGrad,
                            borderWidth: isBar ? 0 : 3,
                            borderRadius: isBar ? 10 : 0,
                            borderSkipped: false,
                            barPercentage: 0.74,
                            categoryPercentage: 0.54,
                            maxBarThickness: 28,
                            fill: !isBar,
                            tension: 0.38,
                            pointBackgroundColor: '#cf3e09',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointRadius: isBar ? 0 : 4,
                            pointHoverRadius: 6,
                        },
                        {
                            label: 'Penyaluran Bantuan',
                            data: distributions,
                            borderColor: '#0f172a',
                            backgroundColor: isBar ? inkBarGrad : inkAreaGrad,
                            borderWidth: isBar ? 0 : 2.5,
                            borderRadius: isBar ? 10 : 0,
                            borderSkipped: false,
                            barPercentage: 0.74,
                            categoryPercentage: 0.54,
                            maxBarThickness: 28,
                            fill: !isBar,
                            tension: 0.38,
                            pointBackgroundColor: '#0f172a',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointRadius: isBar ? 0 : 4,
                            pointHoverRadius: 6,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: {
                            display: false,
                        },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            titleColor: '#fdfbf7',
                            bodyColor: '#ffffff',
                            borderColor: 'rgba(255, 255, 255, 0.12)',
                            borderWidth: 1,
                            padding: 12,
                            cornerRadius: 12,
                            displayColors: true,
                            usePointStyle: true,
                            boxPadding: 5,
                            callbacks: {
                                label: function(context) {
                                    const label = context.dataset.label || '';
                                    const formatted = 'Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.y || 0);
                                    return ' ' + label + ': ' + formatted;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            border: { display: false },
                            ticks: {
                                maxTicksLimit: 5,
                                color: '#57534e',
                                font: { size: 11, weight: '600' },
                                padding: 8,
                                callback: function(value) {
                                    if (value >= 1000000) {
                                        return 'Rp ' + (value / 1000000).toFixed(1) + ' Jt';
                                    }
                                    if (value >= 1000) {
                                        return 'Rp ' + Math.round(value / 1000) + ' Rb';
                                    }
                                    return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                                }
                            },
                            grid: {
                                color: 'rgba(226, 216, 199, 0.75)',
                                tickLength: 0,
                            }
                        },
                        x: {
                            border: { display: false },
                            ticks: {
                                color: '#57534e',
                                font: { size: 11, weight: '700' },
                                padding: 6,
                            },
                            grid: { display: false }
                        }
                    }
                }
            });
        }
    };
}

function dashboardCategoryChart() {
    return {
        chart: null,
        init() {
            this.$nextTick(() => {
                const canvas = this.$refs.categoryCanvas;
                if (!canvas || typeof window.Chart === 'undefined') return;
                const labels = @json($categoryDistribution['labels'] ?? []);
                const counts = @json($categoryDistribution['counts'] ?? []);
                if (!labels || labels.length === 0) return;

                const total = counts.reduce((acc, v) => acc + Number(v || 0), 0);
                const ctx = canvas.getContext('2d');

                this.chart = new window.Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: labels,
                        datasets: [{
                            data: counts,
                            backgroundColor: ['#cf3e09', '#0f172a', '#047857', '#d97706', '#57534e', '#9c2d05'],
                            borderWidth: 0,
                            borderRadius: 8,
                            spacing: 5,
                            hoverOffset: 6,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false,
                            },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                titleColor: '#fdfbf7',
                                bodyColor: '#ffffff',
                                padding: 12,
                                cornerRadius: 12,
                                displayColors: true,
                                usePointStyle: true,
                                boxPadding: 5,
                                callbacks: {
                                    label: function(context) {
                                        const val = Number(context.parsed || 0);
                                        const pct = total > 0 ? Math.round((val / total) * 100) : 0;
                                        return ' ' + val + ' program (' + pct + '%)';
                                    }
                                }
                            }
                        },
                        cutout: '76%'
                    }
                });
            });
        }
    };
}
</script>
@endsection
