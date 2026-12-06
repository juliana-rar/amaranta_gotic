@props(['status'])

@php
    $map = [
        'pendiente' => ['Pendiente', 'warning'],
        'confirmada' => ['Confirmada', 'success'],
        'cancelada' => ['Cancelada', 'danger'],
        'completada' => ['Completada', 'info'],
    ];
    [$label, $tone] = $map[$status] ?? [ucfirst((string) $status), 'neutral'];
@endphp

<span class="adm-badge" data-tone="{{ $tone }}"><span class="adm-badge__dot"></span>{{ $label }}</span>
