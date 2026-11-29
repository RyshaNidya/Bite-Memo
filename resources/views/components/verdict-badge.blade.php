@props(['verdict' => null])
@php
    $color = match ($verdict) { 'recommended' => 'green', 'avoid' => 'red', default => 'zinc' };
    $label = match ($verdict) { 'recommended' => 'Recommended', 'avoid' => 'Avoid', default => 'Okay' };
@endphp
@if ($verdict)
    <flux:badge size="sm" :color="$color">{{ $label }}</flux:badge>
@endif