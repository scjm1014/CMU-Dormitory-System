@props(['name'])

<svg class="student-portal-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('layout-dashboard')
            <rect x="3" y="3" width="7" height="9" rx="1" />
            <rect x="14" y="3" width="7" height="5" rx="1" />
            <rect x="3" y="16" width="7" height="5" rx="1" />
            <rect x="14" y="12" width="7" height="9" rx="1" />
            @break
        @case('file-text')
            <path d="M5 3h9l5 5v13H5zM14 3v5h5M8 12h8m-8 4h6" />
            @break
        @case('door-open')
            <path d="M3 21h18M6 21V5l10-2v18M16 5h3v16m-9-9v1" />
            @break
        @case('credit-card')
            <rect x="2.5" y="5" width="19" height="14" rx="2" />
            <path d="M3 10h18M6 15h4" />
            @break
        @case('wrench')
            <path d="M20 4a5 5 0 0 1-6.3 7.3l-8 8a2 2 0 0 1-2.8-2.8l8-8A5 5 0 0 1 17 3l-2.8 3 2.8 2.7z" />
            @break
        @case('circle-alert')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7.5v5m0 4h.01" />
            @break
        @case('bell')
            <path d="M5 17h14l-1.5-2.5v-4a5.5 5.5 0 0 0-11 0v4zM10 20a2.2 2.2 0 0 0 4 0" />
            @break
        @case('megaphone')
            <path d="M3 9h5l11-5v14L8 14H3zm4 5 2 6h3l-2-5m9-6h2m-2 4h2" />
            @break
        @case('user')
            <circle cx="12" cy="7" r="3.5" />
            <path d="M5 21v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2" />
            @break
    @endswitch
</svg>
