@props([
    'phone',
    'message',
    'label' => 'Conversar no WhatsApp',
])

@php
    $chatPhone = is_string($phone) ? preg_replace('/\D/', '', $phone) : '';

    if (is_string($chatPhone) && in_array(strlen($chatPhone), [10, 11], true)) {
        $chatPhone = '55' . $chatPhone;
    } elseif (
        !is_string($chatPhone)
        || !in_array(strlen($chatPhone), [12, 13], true)
        || !str_starts_with($chatPhone, '55')
    ) {
        $chatPhone = null;
    }
@endphp

@if($chatPhone)
    <a
        href="https://wa.me/{{ $chatPhone }}?text={{ urlencode($message) }}"
        target="_blank"
        rel="noopener noreferrer"
        class="mt-2 inline-flex items-center justify-center rounded-md bg-green-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2"
    >
        {{ $label }}
    </a>
@endif
