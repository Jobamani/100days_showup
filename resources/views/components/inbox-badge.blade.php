@props(['count' => 0])

@if ($count > 0)
    @php($label = $count > 99 ? '99+' : $count)
    <span data-inbox-badge="{{ $label }}"
          class="ms-1 inline-flex min-w-5 items-center justify-center rounded-full bg-accent px-1.5 text-xs font-medium text-white">
        {{ $label }}<span class="sr-only"> unread</span>
    </span>
@endif