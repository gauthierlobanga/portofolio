@props(['class' => 'size-6'])

<svg data-assistant-robot {{ $attributes->class($class) }} viewBox="0 0 96 96" fill="none" aria-hidden="true">
    <g data-robot-head>
        <g data-robot-antenna>
            <path d="M48 14V8" stroke="currentColor" stroke-width="4" stroke-linecap="round" />
            <circle cx="48" cy="7" r="4" class="fill-emerald-300" />
        </g>
        <rect x="6" y="39" width="11" height="19" rx="5.5" fill="currentColor" opacity=".82" />
        <rect x="79" y="39" width="11" height="19" rx="5.5" fill="currentColor" opacity=".82" />
        <rect x="14" y="14" width="68" height="68" rx="25" fill="currentColor" />
        <path d="M26 25C30 20 37 17 47 17H55" stroke="white" stroke-opacity=".2" stroke-width="3" stroke-linecap="round" />
        <rect x="26" y="35" width="18" height="29" rx="9" class="fill-white" />
        <rect x="52" y="35" width="18" height="29" rx="9" class="fill-white" />
        <circle data-robot-pupil cx="35" cy="49" r="4.25" fill="#064e3b" />
        <circle data-robot-pupil cx="61" cy="49" r="4.25" fill="#064e3b" />
        <path d="M40 70C44.5 74.5 51.5 74.5 56 70" stroke="white" stroke-width="3.5" stroke-linecap="round" />
        <circle cx="22" cy="54" r="2" fill="white" fill-opacity=".5" />
    </g>
</svg>
