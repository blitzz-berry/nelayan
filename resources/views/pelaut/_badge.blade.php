@php
    $map = [
        'pending'         => 'is-pending',
        'valid'           => 'is-valid',
        'ditolak'         => 'is-ditolak',
        'perlu_perbaikan' => 'is-perbaikan',
    ];
@endphp
<span class="badge-soft {{ $map[$status] ?? 'is-neutral' }}">{{ str_replace('_', ' ', $status) }}</span>
