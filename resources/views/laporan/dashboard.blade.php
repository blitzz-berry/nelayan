@extends('layouts.app')
@section('title', 'Dashboard Laporan')

@section('content')
<div class="page-head">
    <div>
        <h4>Dashboard Pimpinan</h4>
        <div class="page-sub">Gambaran umum data pelaut</div>
    </div>
    <a href="{{ route('laporan.index') }}" class="btn btn-primary"><i class="bi bi-funnel"></i> Laporan &amp; Filter</a>
</div>

<div class="row g-3 mb-4">
    @foreach([
        ['Total Pelaut', $stats['total_pelaut'], 'primary', 'people'],
        ['Pending', $stats['pending'], 'warning', 'hourglass-split'],
        ['Valid', $stats['valid'], 'success', 'check-circle'],
        ['Ditolak', $stats['ditolak'], 'danger', 'x-circle'],
        ['Wilayah Aktif', $stats['wilayah_aktif'], 'info', 'geo-alt'],
    ] as [$label, $val, $color, $icon])
        <div class="col-6 col-lg">
            <div class="card stat-card h-100"><div class="card-body stat">
                <span class="stat__icon tint-{{ $color }}"><i class="bi bi-{{ $icon }}"></i></span>
                <div>
                    <div class="stat__num">{{ $val }}</div>
                    <div class="stat__label">{{ $label }}</div>
                </div>
            </div></div>
        </div>
    @endforeach
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header"><i class="bi bi-bar-chart-line"></i> Grafik Pelaut per Wilayah</div>
    <div class="card-body"><canvas id="chartWilayah" height="90"></canvas></div>
</div>

<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-table"></i> Pelaut per Wilayah</span>
        <a href="{{ route('laporan.index') }}" class="btn btn-sm btn-primary">Laporan Detail &amp; Filter</a>
    </div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead class="table-light"><tr><th>Wilayah</th><th>Jumlah</th><th style="width:50%">Grafik</th></tr></thead>
            <tbody>
                @php($max = $pelautPerWilayah->max('total') ?: 1)
                @forelse($pelautPerWilayah as $row)
                    <tr>
                        <td>{{ $row->wilayah->nama_wilayah ?? 'Tidak diketahui' }}</td>
                        <td>{{ $row->total }}</td>
                        <td>
                            <div class="progress" style="height:20px;">
                                <div class="progress-bar bg-success" style="width: {{ round($row->total / $max * 100) }}%">{{ $row->total }}</div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-3">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
    new Chart(document.getElementById('chartWilayah'), {
        type: 'bar',
        data: {
            labels: @json($pelautPerWilayah->map(fn($r) => $r->wilayah->nama_wilayah ?? 'N/A')),
            datasets: [{
                label: 'Jumlah Pelaut',
                data: @json($pelautPerWilayah->pluck('total')),
                backgroundColor: '#198754',
            }],
        },
        options: { scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }, plugins: { legend: { display: false } } },
    });
</script>
@endpush
