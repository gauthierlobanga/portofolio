@props(['type'])

<div {{ $attributes->class(['relative isolate mx-auto w-full max-w-[34rem]']) }} data-hero-svg-motion x-data="heroSvgMotion" aria-hidden="true">
    <div class="pointer-events-none absolute inset-8 rounded-full bg-emerald-500/[0.07] blur-3xl dark:bg-emerald-300/[0.06]"></div>
    <div class="pointer-events-none absolute right-8 top-8 size-56 rounded-full bg-slate-400/[0.035] blur-3xl dark:bg-white/[0.025]"></div>

    <svg data-hero-svg class="relative block h-auto w-full overflow-visible" viewBox="60 4 520 476" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="index-hero-panel" x1="140" y1="110" x2="500" y2="370" gradientUnits="userSpaceOnUse">
                <stop stop-color="#FFFFFF" />
                <stop offset="1" stop-color="#F0FDF4" />
            </linearGradient>
            <linearGradient id="index-hero-accent" x1="250" y1="100" x2="420" y2="340" gradientUnits="userSpaceOnUse">
                <stop stop-color="#34D399" />
                <stop offset="1" stop-color="#047857" />
            </linearGradient>
            <linearGradient id="index-hero-secondary" x1="330" y1="100" x2="490" y2="330" gradientUnits="userSpaceOnUse">
                <stop stop-color="#34D399" />
                <stop offset="1" stop-color="#0F766E" />
            </linearGradient>
            <linearGradient id="index-hero-deep" x1="350" y1="120" x2="500" y2="350" gradientUnits="userSpaceOnUse">
                <stop stop-color="#6EE7B7" />
                <stop offset="1" stop-color="#047857" />
            </linearGradient>
            <linearGradient id="index-hero-accent-strong" x1="90" y1="250" x2="230" y2="340" gradientUnits="userSpaceOnUse">
                <stop stop-color="#34D399" />
                <stop offset=".52" stop-color="#059669" />
                <stop offset="1" stop-color="#047857" />
            </linearGradient>
            <linearGradient id="index-hero-secondary-soft" x1="430" y1="220" x2="550" y2="330" gradientUnits="userSpaceOnUse">
                <stop stop-color="#6EE7B7" />
                <stop offset=".55" stop-color="#059669" />
                <stop offset="1" stop-color="#065F46" />
            </linearGradient>
            <radialGradient id="index-hero-halo" cx="330" cy="236" r="225" gradientUnits="userSpaceOnUse">
                <stop stop-color="#34D399" stop-opacity=".14" />
                <stop offset=".68" stop-color="#6EE7B7" stop-opacity=".045" />
                <stop offset="1" stop-color="#6EE7B7" stop-opacity="0" />
            </radialGradient>
            <filter id="index-hero-shadow" x="48" y="46" width="544" height="420" filterUnits="userSpaceOnUse">
                <feGaussianBlur in="SourceAlpha" stdDeviation="12" />
                <feOffset dy="16" />
                <feColorMatrix values="0 0 0 0 0.08 0 0 0 0 0.04 0 0 0 0 0.2 0 0 0 0.3 0" />
                <feBlend in2="SourceGraphic" result="shape" />
            </filter>
        </defs>

        <circle cx="330" cy="236" r="225" fill="url(#index-hero-halo)" />
        @if ($type !== 'home')
        <circle data-hero-orbit cx="330" cy="236" r="207" stroke="url(#index-hero-accent-strong)" stroke-opacity=".2" stroke-dasharray="3 12" />
        <circle cx="330" cy="236" r="232" stroke="#94A3B8" stroke-opacity=".05" />
        <path d="m127 341 197-108 190 104-197 109-190-105Z" stroke="#94A3B8" stroke-opacity=".12" />

        <g filter="url(#index-hero-shadow)">
            <path d="m91 270 54-30 54 30-54 30-54-30Z" fill="url(#index-hero-accent-strong)" />
            <path d="m91 270 54 30v38l-54-30v-38Z" fill="#047857" />
            <path d="m145 300 54-30v38l-54 30v-38Z" fill="#047857" />
            <path d="m438 258 48-27 48 27-48 27-48-27Z" fill="url(#index-hero-secondary-soft)" />
            <path d="m438 258 48 27v39l-48-27v-39Z" fill="#059669" />
            <path d="m486 285 48-27v39l-48 27v-39Z" fill="#064E3B" />
            <path d="m385 126 41-23 41 23-41 23-41-23Z" fill="url(#index-hero-deep)" />
            <path d="m385 126 41 23v31l-41-23v-31Z" fill="#047857" />
            <path d="m426 149 41-23v31l-41 23v-31Z" fill="#065F46" />
        </g>

        <g fill="none" stroke="#FFFFFF" stroke-linecap="round" stroke-linejoin="round">
            <path data-hero-trace d="m77 246 42-23 31 17 26-15" stroke-opacity=".84" stroke-width="2.5" />
            <path data-hero-trace d="m476 211 36-20 38 22" stroke-opacity=".8" stroke-width="2.5" />
            <path data-hero-trace d="m121 252 22-12m341 72 26-15" stroke="#6EE7B7" stroke-opacity=".9" stroke-width="3" />
        </g>
        <circle data-hero-node cx="77" cy="246" r="4" fill="#FFFFFF" />
        <circle data-hero-node cx="176" cy="225" r="4" fill="#A7F3D0" />
        <circle data-hero-node cx="550" cy="213" r="4" fill="#6EE7B7" />
        <circle data-hero-node cx="510" cy="309" r="4" fill="#FFFFFF" />
        @endif

        @if ($type === 'home')
            <g data-hero-core filter="url(#index-hero-shadow)">
                <path d="m91 306 239-137 239 137-239 138L91 306Z" fill="#A7F3D0" />
                <path d="m91 295 239-137 239 137v16L330 449 91 311v-16Z" fill="#B9DCD0" />
                <path d="m91 295 239-137 239 137-239 138L91 295Z" fill="url(#index-hero-panel)" stroke="#D1FAE5" stroke-width="2" />
                <path d="m103 295 227-130 227 130-227 131L103 295Z" stroke="#94A3B8" stroke-opacity=".11" />
                <path d="m153 324 177-101 177 101m-278-58 101 58 101-58m-151 87 151-87m-101 116V165m-76 174V209m152 174V209" stroke="#0F766E" stroke-opacity=".075" stroke-width="1.5" />

                <path d="m269 225 168-96 118 68-168 97-118-69Z" fill="#047857" />
                <path d="m269 211 168-96 118 68-168 97-118-69Z" fill="url(#index-hero-secondary)" stroke="#A7F3D0" stroke-opacity=".85" stroke-width="2" />
                <path d="m290 211 71-41m-49 56 91-52m-69 77 52-30" stroke="#D1FAE5" stroke-opacity=".72" stroke-width="7" stroke-linecap="round" />
                <path d="m405 183 28-16m-22 31 36-21" stroke="#FFFFFF" stroke-opacity=".92" stroke-width="8" stroke-linecap="round" />
                <ellipse cx="474" cy="199" rx="31" ry="17" transform="rotate(-30 474 199)" fill="#FFFFFF" fill-opacity=".2" />
                <ellipse cx="474" cy="199" rx="21" ry="12" transform="rotate(-30 474 199)" fill="#F0FDF4" />
                <path d="m468 193 15 6-15 9v-15Z" fill="#047857" />

                <path d="m119 256 168-96 132 76-168 97-132-77Z" fill="#0B1F1A" />
                <path d="m119 256 132 77v15l-132-77v-15Zm132 77 168-97v15l-168 97v-15Z" fill="#08120E" />
                <path d="m119 242 168-96 132 76-168 97-132-77Z" fill="#14213A" stroke="#475569" stroke-width="2" />
                <path d="m136 242 15-9m8 24 29-17m-20 30 36-21m-20 30 15-9m5-61 20-11m-9 25 32-18m-20 30 31-18m-18 28 15-9m10-61 20-11m-8 24 32-18m-19 30 15-9" stroke="#CBD5E1" stroke-opacity=".5" stroke-width="4" stroke-linecap="round" />
                <path d="m141 246 12-7m20 33 20-12m37-68 17-10m22 37 23-13" stroke="#34D399" stroke-width="4" stroke-linecap="round" />
                <path d="m168 253 11-6m48 37 16-9m35-74 20-12" stroke="#A78BFA" stroke-width="4" stroke-linecap="round" />
                <circle cx="139" cy="237" r="3.5" fill="#FB7185" />
                <circle cx="151" cy="230" r="3.5" fill="#FBBF24" />
                <circle cx="163" cy="223" r="3.5" fill="#34D399" />

                <path d="m338 321 80-46 81 47v12l-81 47-80-47v-13Z" fill="#D1FAE5" />
                <path d="m338 310 80-46 81 47-81 47-80-48Z" fill="#FFFFFF" stroke="#D1FAE5" stroke-width="2" />
                <ellipse cx="418" cy="311" rx="23" ry="13" transform="rotate(-30 418 311)" fill="none" stroke="#D1FAE5" stroke-width="8" />
                <path d="M438 299a23 13 -30 0 1 -20 25" fill="none" stroke="url(#index-hero-accent-strong)" stroke-width="8" stroke-linecap="round" />
                <path d="m365 328 13-7m7 18 13-7m8 18 13-7m10 8 13-8" stroke="#6EE7B7" stroke-width="6" stroke-linecap="round" />
                <path d="m442 327 13-8" stroke="#14213A" stroke-width="6" stroke-linecap="round" />
            </g>

            <g data-hero-float transform="rotate(3 509 99)">
                <path d="m451 99 57-33 59 34-58 33-58-34Z" fill="#14213A" stroke="#4B5A70" stroke-width="3" />
                <path d="m464 105 44 25 44-25" stroke="#334155" stroke-width="4" stroke-linecap="round" />
                <path d="M508 132v19" stroke="#FBBF24" stroke-width="3" stroke-linecap="round" />
                <path d="m508 150-7 15h14l-7-15Z" fill="#F59E0B" />
                <circle cx="508" cy="99" r="5" fill="#FBBF24" />
            </g>

            <path data-hero-trace d="m113 210 34-20m384 157 31-18" stroke="#059669" stroke-opacity=".62" stroke-width="2.5" stroke-linecap="round" stroke-dasharray="3 8" />
            <circle data-hero-node cx="110" cy="208" r="5" fill="#34D399" />
            <circle data-hero-node cx="529" cy="347" r="5" fill="#A78BFA" />
            <circle data-hero-node cx="472" cy="199" r="4" fill="#FBBF24" />
        @elseif ($type === 'blog')
            <g data-hero-core filter="url(#index-hero-shadow)" transform="rotate(-7 324 230)">
                <path d="M206 116h208l47 48v186H206V116Z" fill="#A7F3D0" />
                <path d="M218 104h208l47 48v186H218V104Z" fill="url(#index-hero-panel)" stroke="#A7F3D0" stroke-width="2" />
                <path d="M426 104v48h47" fill="#D1FAE5" stroke="#A7F3D0" stroke-width="2" />
                <rect x="244" y="132" width="76" height="7" rx="3.5" fill="#059669" fill-opacity=".45" />
                <rect x="244" y="153" width="172" height="8" rx="4" fill="#0F766E" fill-opacity=".78" />
                <rect x="244" y="170" width="150" height="5" rx="2.5" fill="#64748B" fill-opacity=".3" />
                <rect x="244" y="182" width="165" height="5" rx="2.5" fill="#64748B" fill-opacity=".22" />
                <rect x="244" y="202" width="196" height="83" rx="10" fill="url(#index-hero-accent)" />
                <path d="m264 259 36-32 26 20 24-19 42 39H264v-8Z" fill="#ECFDF5" fill-opacity=".9" />
                <circle cx="397" cy="222" r="8" fill="#A7F3D0" />
                <rect x="244" y="300" width="111" height="6" rx="3" fill="#0F766E" fill-opacity=".65" />
                <rect x="244" y="314" width="161" height="5" rx="2.5" fill="#64748B" fill-opacity=".25" />
            </g>
            <g data-hero-float transform="rotate(8 468 194)">
                <rect x="433" y="123" width="88" height="112" rx="14" fill="#FFFFFF" stroke="#D1FAE5" stroke-width="2" />
                <circle cx="477" cy="158" r="20" fill="#D1FAE5" />
                <path d="m466 160 8-8 7 6 6-5 9 10h-30v-3Z" fill="#059669" />
                <rect x="449" y="191" width="56" height="5" rx="2.5" fill="#0F766E" fill-opacity=".7" />
                <rect x="449" y="203" width="42" height="4" rx="2" fill="#64748B" fill-opacity=".3" />
            </g>
            <circle data-hero-node cx="183" cy="155" r="24" fill="#A7F3D0" />
            <path d="m183 142 4 9 10 1-7 7 2 10-9-5-9 5 2-10-7-7 10-1 4-9Z" fill="#047857" />
            <circle data-hero-node cx="493" cy="302" r="5" fill="#8B5CF6" />
        @elseif ($type === 'projects')
            <g data-hero-core filter="url(#index-hero-shadow)" transform="rotate(-6 323 230)">
                <rect x="173" y="117" width="300" height="231" rx="18" fill="#A7F3D0" />
                <rect x="184" y="105" width="300" height="231" rx="18" fill="url(#index-hero-panel)" stroke="#A7F3D0" stroke-width="2" />
                <path d="M184 125a20 20 0 0 1 20-20h260a20 20 0 0 1 20 20v17H184v-17Z" fill="#ECFDF5" />
                <circle cx="205" cy="124" r="4" fill="#94A3B8" />
                <circle cx="220" cy="124" r="4" fill="#6EE7B7" />
                <circle cx="235" cy="124" r="4" fill="#34D399" />
                <rect x="205" y="161" width="125" height="124" rx="12" fill="url(#index-hero-secondary)" />
                <path d="m217 262 35-39 25 19 20-24 22 42v25H217v-23Z" fill="#ECFDF5" fill-opacity=".92" />
                <circle cx="301" cy="181" r="9" fill="#A7F3D0" />
                <rect x="346" y="162" width="116" height="9" rx="4.5" fill="#0F766E" fill-opacity=".76" />
                <rect x="346" y="181" width="98" height="5" rx="2.5" fill="#64748B" fill-opacity=".3" />
                <rect x="346" y="193" width="108" height="5" rx="2.5" fill="#64748B" fill-opacity=".22" />
                <rect x="346" y="216" width="112" height="54" rx="9" fill="#ECFDF5" />
                <path d="m358 256 20-18 15 11 15-15 38 25h-88v-3Z" fill="#059669" fill-opacity=".72" />
                <rect x="205" y="302" width="88" height="7" rx="3.5" fill="#0F766E" fill-opacity=".58" />
                <rect x="346" y="294" width="116" height="18" rx="9" fill="#D1FAE5" />
            </g>
            <g data-hero-float transform="rotate(9 481 320)">
                <rect x="446" y="276" width="76" height="72" rx="13" fill="#FFFFFF" stroke="#D1FAE5" stroke-width="2" />
                <path d="m465 301 9-9 9 9-9 9-9-9Z" fill="#34D399" />
                <path d="m484 320 9-9 9 9-9 9-9-9Z" fill="#059669" />
                <path d="m456 329 8-8 8 8-8 8-8-8Z" fill="#6EE7B7" />
            </g>
            <path data-hero-node d="m156 184 11-11 11 11-11 11-11-11Z" fill="#6EE7B7" />
            <circle data-hero-node cx="493" cy="162" r="5" fill="#8B5CF6" />
        @elseif ($type === 'services')
            <g data-hero-core filter="url(#index-hero-shadow)" transform="rotate(-7 325 234)">
                <rect x="186" y="122" width="286" height="217" rx="18" fill="url(#index-hero-panel)" stroke="#A7F3D0" stroke-width="2" />
                <path d="M186 143a21 21 0 0 1 21-21h244a21 21 0 0 1 21 21v19H186v-19Z" fill="#ECFDF5" />
                <circle cx="208" cy="143" r="4" fill="#94A3B8" />
                <circle cx="223" cy="143" r="4" fill="#6EE7B7" />
                <circle cx="238" cy="143" r="4" fill="#34D399" />
                <rect x="213" y="185" width="94" height="116" rx="12" fill="#0B1F1A" />
                <path d="m231 218-10 10 10 10m19-20 10 10-10 10m24-22-9 24" stroke="#6EE7B7" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
                <rect x="325" y="186" width="119" height="49" rx="11" fill="#D1FAE5" />
                <circle cx="349" cy="210" r="11" fill="url(#index-hero-secondary)" />
                <rect x="369" y="204" width="56" height="5" rx="2.5" fill="#047857" fill-opacity=".64" />
                <rect x="369" y="215" width="39" height="4" rx="2" fill="#64748B" fill-opacity=".32" />
                <rect x="325" y="247" width="119" height="54" rx="11" fill="#D1FAE5" />
                <circle cx="349" cy="274" r="11" fill="url(#index-hero-accent)" />
                <path d="m344 274 4 4 7-8" stroke="#ECFDF5" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                <rect x="369" y="267" width="56" height="5" rx="2.5" fill="#047857" fill-opacity=".7" />
                <rect x="369" y="278" width="39" height="4" rx="2" fill="#64748B" fill-opacity=".32" />
            </g>
            <path d="m308 208 32-19m-32 80 32 19" stroke="#059669" stroke-width="3" stroke-linecap="round" stroke-dasharray="4 7" />
            <circle data-hero-node cx="327" cy="199" r="6" fill="#6EE7B7" />
            <circle data-hero-node cx="342" cy="287" r="6" fill="#8B5CF6" />
            <path data-hero-node d="m496 206 13 13-13 13-13-13 13-13Z" fill="#A7F3D0" />
        @elseif ($type === 'formations')
            <g data-hero-core filter="url(#index-hero-shadow)" transform="rotate(-6 325 239)">
                <path d="M177 158c42-22 87-22 137 0v168c-50-22-95-22-137 0V158Z" fill="#A7F3D0" />
                <path d="M189 145c42-22 87-22 137 0v168c-50-22-95-22-137 0V145Z" fill="url(#index-hero-panel)" stroke="#A7F3D0" stroke-width="2" />
                <path d="M326 145c50-22 95-22 137 0v168c-42-22-87-22-137 0V145Z" fill="#F8FAFC" stroke="#A7F3D0" stroke-width="2" />
                <path d="M326 145v168" stroke="#059669" stroke-opacity=".32" stroke-width="3" />
                <rect x="210" y="177" width="79" height="7" rx="3.5" fill="#047857" fill-opacity=".72" />
                <rect x="210" y="197" width="91" height="5" rx="2.5" fill="#64748B" fill-opacity=".28" />
                <rect x="210" y="210" width="82" height="5" rx="2.5" fill="#64748B" fill-opacity=".22" />
                <rect x="210" y="236" width="82" height="42" rx="8" fill="url(#index-hero-accent)" />
                <path d="m224 263 14-13 11 8 12-11 17 16h-54Z" fill="#ECFDF5" />
                <rect x="352" y="177" width="81" height="7" rx="3.5" fill="#0F766E" fill-opacity=".72" />
                <rect x="352" y="197" width="89" height="5" rx="2.5" fill="#64748B" fill-opacity=".28" />
                <rect x="352" y="210" width="74" height="5" rx="2.5" fill="#64748B" fill-opacity=".22" />
                <circle cx="385" cy="258" r="27" fill="#D1FAE5" />
                <path d="M385 240v19l13 8" stroke="#0F766E" stroke-width="4" stroke-linecap="round" />
            </g>
            <path d="m457 117 25-11 25 11-25 11-25-11Z" fill="#059669" />
            <path d="M468 122v11c8 5 20 5 28 0v-11" stroke="#0F766E" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
            <circle data-hero-node cx="175" cy="244" r="9" fill="#6EE7B7" />
            <path data-hero-trace d="M164 338c44-28 91-27 140-3m21 0c41-21 77-22 119-5" stroke="#059669" stroke-width="3" stroke-linecap="round" stroke-dasharray="3 9" />
        @elseif ($type === 'competitions')
            <g data-hero-core filter="url(#index-hero-shadow)" transform="rotate(-6 324 230)">
                <rect x="176" y="133" width="282" height="199" rx="17" fill="#0B1F1A" />
                <rect x="187" y="121" width="282" height="199" rx="17" fill="#08120E" stroke="#1F3B32" stroke-width="2" />
                <path d="M187 145a24 24 0 0 1 24-24h234a24 24 0 0 1 24 24v14H187v-14Z" fill="#0C1815" />
                <circle cx="210" cy="142" r="4" fill="#94A3B8" />
                <circle cx="225" cy="142" r="4" fill="#6EE7B7" />
                <circle cx="240" cy="142" r="4" fill="#34D399" />
                <path d="m219 188 10-10 10 10-10 10-10-10Zm0 28 10-10 10 10-10 10-10-10Z" fill="#6EE7B7" />
                <path d="M250 188h90m-90 28h68m-99 28h121m-121 28h83" stroke="#94A3B8" stroke-opacity=".62" stroke-width="5" stroke-linecap="round" />
                <path d="M362 184h70v68h-70z" fill="#064E3B" />
                <path d="m378 218 12-12 12 12 12-17 8 9" stroke="#A7F3D0" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M202 290h252" stroke="#1F3B32" stroke-width="2" />
                <rect x="207" y="298" width="102" height="6" rx="3" fill="#34D399" />
            </g>
            <g data-hero-float transform="rotate(8 484 194)">
                <path d="M456 130h50v12c0 14-11 25-25 25s-25-11-25-25v-12Z" fill="url(#index-hero-accent)" />
                <path d="M456 137h-14v6c0 12 8 19 20 20m44-26h14v6c0 12-8 19-20 20" stroke="#059669" stroke-width="5" stroke-linecap="round" />
                <path d="M481 167v19m-17 9h34m-27-9h20l7 9h-34l7-9Z" fill="#6EE7B7" stroke="#047857" stroke-width="2" stroke-linejoin="round" />
                <path d="m481 115 5 10 11 2-8 7 2 11-10-5-10 5 2-11-8-7 11-2 5-10Z" fill="#A7F3D0" />
            </g>
            <circle data-hero-node cx="172" cy="157" r="5" fill="#059669" />
            <path data-hero-node d="m495 290 10 10-10 10-10-10 10-10Z" fill="#6EE7B7" />
        @elseif ($type === 'community')
            <g data-hero-core filter="url(#index-hero-shadow)" transform="rotate(-5 323 230)">
                <rect x="174" y="129" width="302" height="218" rx="19" fill="#A7F3D0" />
                <rect x="186" y="116" width="302" height="218" rx="19" fill="url(#index-hero-panel)" stroke="#A7F3D0" stroke-width="2" />
                <path d="M186 137a21 21 0 0 1 21-21h260a21 21 0 0 1 21 21v20H186v-20Z" fill="#ECFDF5" />
                <circle cx="209" cy="138" r="4" fill="#94A3B8" />
                <circle cx="224" cy="138" r="4" fill="#6EE7B7" />
                <circle cx="239" cy="138" r="4" fill="#34D399" />
                <rect x="207" y="176" width="260" height="113" rx="13" fill="#F0FDF4" stroke="#A7F3D0" />
                <path d="M252 230h56m-56 0-19-19m19 19-19 19m116-19h-56m56 0 19-19m-19 19 19 19" stroke="#059669" stroke-opacity=".48" stroke-width="3" stroke-linecap="round" />
                <circle cx="336" cy="230" r="37" fill="#D1FAE5" />
                <circle cx="336" cy="220" r="10" fill="url(#index-hero-secondary)" />
                <path d="M317 250c2-13 9-20 19-20s17 7 19 20" fill="url(#index-hero-secondary)" />
                <circle cx="234" cy="211" r="16" fill="#A7F3D0" />
                <circle cx="234" cy="207" r="5" fill="#047857" />
                <path d="M224 220c1-7 5-10 10-10s9 3 10 10" fill="#047857" />
                <circle cx="438" cy="211" r="16" fill="#D1FAE5" />
                <circle cx="438" cy="207" r="5" fill="#047857" />
                <path d="M428 220c1-7 5-10 10-10s9 3 10 10" fill="#047857" />
                <rect x="207" y="304" width="91" height="7" rx="3.5" fill="#047857" fill-opacity=".68" />
                <rect x="310" y="304" width="68" height="7" rx="3.5" fill="#0F766E" fill-opacity=".42" />
                <rect x="390" y="304" width="77" height="7" rx="3.5" fill="#64748B" fill-opacity=".2" />
            </g>
            <g data-hero-float transform="rotate(8 482 176)">
                <rect x="444" y="112" width="80" height="89" rx="15" fill="#FFFFFF" stroke="#D1FAE5" stroke-width="2" />
                <path d="M462 141h42v25h-22l-10 8v-8h-10v-25Z" fill="url(#index-hero-accent)" />
                <circle cx="473" cy="153" r="2" fill="#ECFDF5" />
                <circle cx="483" cy="153" r="2" fill="#ECFDF5" />
                <circle cx="493" cy="153" r="2" fill="#ECFDF5" />
            </g>
            <circle data-hero-node cx="166" cy="191" r="7" fill="#6EE7B7" />
            <path d="m494 281 11 11-11 11-11-11 11-11Z" fill="url(#index-hero-deep)" />
        @elseif ($type === 'work')
            <g data-hero-core filter="url(#index-hero-shadow)" transform="rotate(-5 323 230)">
                <rect x="169" y="128" width="306" height="218" rx="19" fill="#A7F3D0" />
                <rect x="181" y="115" width="306" height="218" rx="19" fill="url(#index-hero-panel)" stroke="#A7F3D0" stroke-width="2" />
                <path d="M181 136a21 21 0 0 1 21-21h264a21 21 0 0 1 21 21v20H181v-20Z" fill="#ECFDF5" />
                <circle cx="204" cy="137" r="4" fill="#94A3B8" />
                <circle cx="219" cy="137" r="4" fill="#6EE7B7" />
                <circle cx="234" cy="137" r="4" fill="#34D399" />
                <rect x="204" y="176" width="142" height="127" rx="12" fill="#F0FDF4" stroke="#D1FAE5" />
                <path d="M226 196v83" stroke="#6EE7B7" stroke-width="3" stroke-linecap="round" />
                <circle cx="226" cy="198" r="8" fill="url(#index-hero-accent)" />
                <circle cx="226" cy="226" r="8" fill="url(#index-hero-secondary)" />
                <circle cx="226" cy="254" r="8" fill="url(#index-hero-deep)" />
                <circle cx="226" cy="282" r="8" fill="#CBD5E1" />
                <rect x="243" y="195" width="81" height="6" rx="3" fill="#0F766E" fill-opacity=".78" />
                <rect x="243" y="207" width="65" height="4" rx="2" fill="#64748B" fill-opacity=".3" />
                <rect x="243" y="223" width="70" height="6" rx="3" fill="#0F766E" fill-opacity=".68" />
                <rect x="243" y="235" width="55" height="4" rx="2" fill="#64748B" fill-opacity=".3" />
                <rect x="243" y="251" width="76" height="6" rx="3" fill="#047857" fill-opacity=".62" />
                <rect x="243" y="263" width="60" height="4" rx="2" fill="#64748B" fill-opacity=".3" />
                <rect x="243" y="279" width="63" height="6" rx="3" fill="#94A3B8" fill-opacity=".62" />
                <rect x="359" y="176" width="105" height="127" rx="12" fill="#F8FAFC" stroke="#D1FAE5" />
                <circle cx="411" cy="218" r="26" fill="#D1FAE5" />
                <path d="M411 192a26 26 0 0 1 24 16l-24 10v-26Z" fill="url(#index-hero-secondary)" />
                <path d="M435 208a26 26 0 0 1-37 33l13-23 24-10Z" fill="url(#index-hero-deep)" />
                <circle cx="411" cy="218" r="12" fill="#F8FAFC" />
                <rect x="378" y="259" width="67" height="6" rx="3" fill="#0F766E" fill-opacity=".68" />
                <rect x="387" y="273" width="49" height="4" rx="2" fill="#64748B" fill-opacity=".28" />
            </g>
            <g data-hero-float transform="rotate(8 492 184)">
                <rect x="453" y="112" width="78" height="88" rx="15" fill="#FFFFFF" stroke="#D1FAE5" stroke-width="2" />
                <path d="M472 168v-15l11-12 9 7 14-17" stroke="url(#index-hero-accent)" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
                <circle cx="472" cy="168" r="4" fill="#34D399" />
                <circle cx="502" cy="131" r="4" fill="#059669" />
            </g>
            <path data-hero-node d="m167 277 10 10-10 10-10-10 10-10Z" fill="#6EE7B7" />
            <circle data-hero-node cx="505" cy="283" r="6" fill="#8B5CF6" />
        @endif
    </svg>
</div>
