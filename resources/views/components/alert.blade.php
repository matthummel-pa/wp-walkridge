@props([
  'type' => null,
  'message' => null,
])

@php($class = match ($type) {
  'success' => 'alert alert--success',
  'caution', 'warning' => 'alert alert--warning',
  default => 'alert',
})

<div {{ $attributes->merge(['class' => $class]) }}>
  {!! wp_kses_post((string) ($message ?? $slot)) !!}
</div>
