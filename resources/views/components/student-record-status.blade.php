@props(['status', 'label' => null])

@php
    $variant = match (strtolower($status)) {
        'approved', 'verified', 'resolved', 'assigned' => 'success',
        'rejected', 'overdue' => 'danger',
        'submitted', 'under_review', 'under review', 'for_verification', 'for verification', 'in_progress', 'pending' => 'warning',
        default => 'light',
    };
@endphp

<x-status-badge :variant="$variant" class="rounded-pill">{{ $label ?? ucfirst(str_replace('_', ' ', $status)) }}</x-status-badge>
