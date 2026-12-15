
@props([
    'showName' => true,
    'iconSize' => '42',
    'light' => false,
])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <svg
        width="{{ $iconSize }}"
        height="{{ $iconSize }}"
        viewBox="0 0 100 100"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        aria-hidden="true"
    >
        <path
            d="M10 70C25 64 38 68 50 81C62 68 75 64 90 70L85 84C71 80 60 84 50 94C40 84 29 80 15 84L10 70Z"
            fill="#312E81"
        />
        <path
            d="M50 81C39 69 26 66 12 70M50 81C61 69 74 66 88 70"
            stroke="white"
            stroke-width="2.5"
            stroke-linecap="round"
        />
        <path
            d="M37 59L43 26L59 10L77 27L61 43L37 59Z"
            fill="#7C3AED"
        />
        <path
            d="M37 59L57 35"
            stroke="white"
            stroke-width="2.5"
            stroke-linecap="round"
        />
        <circle cx="56" cy="36" r="3.5" fill="white"/>
        <path
            d="M15 61C8 43 15 22 31 12M69 12C85 22 92 42 85 59"
            stroke="#A78BFA"
            stroke-width="5"
            stroke-linecap="round"
        />
    </svg>

    @if ($showName)
        <span class="text-2xl font-extrabold tracking-tight {{ $light ? 'text-white' : 'text-indigo-950' }}">
            Ink<span class="text-violet-600">Nest</span>
        </span>
    @endif
</span>
