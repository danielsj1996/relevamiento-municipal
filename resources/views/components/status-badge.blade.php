@props(['status'])

@php
    $statusClass = match ($status) {
        'Recibido', 'Pendiente' => 'status-badge--pending',
        'En análisis', 'Derivado', 'En seguimiento', 'En proceso', 'Asignado' => 'status-badge--progress',
        'Finalizado', 'Solucionado', 'Cerrado' => 'status-badge--resolved',
        'Desestimado' => 'status-badge--muted',
        default => 'status-badge--muted',
    };
@endphp

<span {{ $attributes->class(['status-badge', $statusClass]) }}>{{ $status }}</span>
