<svg class="junova-coast" viewBox="0 0 640 560" fill="none" aria-hidden="true" focusable="false">
    <defs>
        <clipPath id="coast-frame"><circle cx="324" cy="283" r="258"/></clipPath>
        <linearGradient id="coast-sky" x2="0" y2="1">
            <stop stop-color="var(--sky)"/>
            <stop offset=".62" stop-color="var(--horizon)"/>
        </linearGradient>
        <linearGradient id="coast-sea" x2=".25" y2="1">
            <stop stop-color="var(--surf)"/>
            <stop offset="1" stop-color="var(--ocean)"/>
        </linearGradient>
        <linearGradient id="coast-beam">
            <stop stop-color="#fff4bd" stop-opacity="0"/>
            <stop offset="1" stop-color="#fff4bd" stop-opacity=".65"/>
        </linearGradient>
        <linearGradient id="coast-tower">
            <stop stop-color="#fbf8de"/>
            <stop offset=".52" stop-color="#e5f5ef"/>
            <stop offset=".53" stop-color="#a1cddc"/>
            <stop offset="1" stop-color="#6a99b1"/>
        </linearGradient>
        <path id="coast-bird" d="M0 0q9-2 14 4 3-8 12-10" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
        <path id="coast-star" d="M0-6Q0 0 5 0 0 0 0 6 0 0-5 0 0 0 0-6" fill="#e3fbff"/>
        <g id="coast-palm">
            <path d="M0 0Q-4-26 3-55" stroke="var(--land)" stroke-width="4"/>
            <path d="M3-52Q-21-52-28-37Q-24-58-5-56Q-18-65-29-61Q-15-74 1-60Q-4-74-15-79Q2-78 7-61Q18-80 35-72Q18-71 12-58Q32-65 43-48Q31-55 13-54Q30-48 27-35Q18-47 7-51Q2-43-10-36Q-9-44 3-52" fill="var(--land)"/>
        </g>
    </defs>

    <g clip-path="url(#coast-frame)">
        <path fill="url(#coast-sky)" d="M0 0h640v360H0z"/>
        <g class="coast-night">
            @foreach ([[154,143],[284,81],[495,160],[194,81],[348,157],[320,46],[120,206],[370,97],[454,92],[209,156],[262,125],[312,193],[174,219],[513,218],[254,63],[478,189],[325,117],[390,54],[226,101],[534,176]] as [$x,$y])
                <circle cx="{{ $x }}" cy="{{ $y }}" r="1.45" fill="#dff9ff" opacity=".85"/>
            @endforeach
            <use href="#coast-star" x="329" y="84"/>
            <use href="#coast-star" x="176" y="119"/>
            <use href="#coast-star" x="298" y="166"/>
            <use href="#coast-star" x="470" y="135"/>
        </g>
        <circle cx="206" cy="244" r="103" fill="var(--sun)" opacity=".07"/>
        <circle cx="206" cy="244" r="82" fill="var(--sun)" opacity=".11"/>
        <circle cx="206" cy="244" r="62" fill="var(--sun)"/>
        <path fill="var(--mist)" opacity=".6" d="M49 227h154q-20-7-50-7-12-12-34-8-25-22-53 1Zm192 35h97q-14-6-29-6-13-9-26-4-14-5-42 10ZM380 197h220l-32-27q-28-1-48 14-18-5-42 6z"/>
        <g color="var(--bird)">
            <use href="#coast-bird" x="232" y="152"/>
            <use href="#coast-bird" transform="translate(270 131) scale(.75)"/>
            <use href="#coast-bird" transform="translate(270 174) scale(.5)"/>
        </g>

        {{-- Costa y reflejos --}}
        <path d="M48 318q24-23 50-19l21 8 39 11Zm140 3 75-16 54-37 26 3 39-26 29 22 58-31 19 4 79-30 60 32v96H48z" fill="var(--ridge)"/>
        <path fill="url(#coast-sea)" d="M0 319h640v245H0z"/>
        <path fill="var(--sun)" opacity=".75" d="M135 319h140l-71 6 38 4-87 3 45-6zm46 18h73l-23 3h-68zm-21 10h69l-24 4h-66zm27 10h48l-43 4h-18zm-20 10h42l-20 4h-32zm0 10h24l-21 3h-15z"/>
        <g stroke="var(--mist)" opacity=".75" stroke-width="2" stroke-linecap="round">
            <path d="M61 332h59m-25 9h46m-25 19h25m-50 16h31m116-15h41m-65 13h21m-110 14h39m-7 17h31m12 13h15m-74 10h45m-7 16h28m16 28h36"/>
        </g>
        <path fill="var(--rock)" d="M296 322l38-10 26-36 78-15 46-17 110-8v201l-322-36 6-21 52-19-25-12 58-11z"/>
        <path fill="var(--land)" d="M244 398l69-30 28-50 108-19 30-32 140-5v310H262l-29-29 60-78-64-9z"/>
        <path d="M201 499q14-43 111-73t51-64l81-19q58 41-84 84t-42 129l-82-11z" fill="var(--rock)"/>
        <path d="M203 496q11-42 108-72t50-63M273 539q-32-62 79-100t114-59" stroke="var(--mist)" stroke-width="3" opacity=".65"/>
        <path d="M177 483q9-34 113-66t57-62l-38 10-35 29-44 14-45 36z" fill="var(--surf)"/>
        <path d="M154 467q13-29 101-55t78-50M190 494q0-43 108-73t55-64" stroke="var(--mist)" stroke-width="3"/>
        <path d="M357 330l-33 56 46-24 33-6-19-23zm76 13 48-11-23 21 5 17zM341 490l63-54 57-22-33 36 70-15-42 50z" fill="var(--ridge)"/>
        <path d="M339 327q70-27 110-30t132-18v45l-81 2-73 17-86-7z" fill="var(--grass)"/>

        {{-- Faro del malecón --}}
        <g transform="translate(410 0)">
            <path class="coast-night" fill="url(#coast-beam)" d="M0 146-351 83v122L0 151z"/>
            <path fill="url(#coast-tower)" d="M-17 171h34l14 135q-29 12-62 0z"/>
            <path fill="#103855" d="M-20 199q20 5 40 0l3 27q-23 6-46 0zm-6 55q26 7 52 0l3 27q-29 8-58 0z"/>
            <path fill="#072a42" d="M-35 164h70v6l-14 9q-21 5-42 0l-14-9zM-6 309v-13a6 6 0 0 1 12 0v13zM-4 236h7v11h-7zm0-50h7v10h-7z"/>
            <path d="M-33 165v-13h66v13m-12 0v-13m-42 13v-13M0 131V95" stroke="#0b2b44" stroke-width="2.7"/>
            <rect x="-16" y="129" width="32" height="35" rx="2" fill="#ffd879" stroke="#103855" stroke-width="4"/>
            <path d="M-6 130v34m12 0v-34" stroke="#103855" stroke-width="2"/>
            <path d="M-24 131q0-6 5-7 5-9 19-16 14 7 19 16 5 1 5 7z" fill="#103855"/>
            <circle cy="106" r="5" fill="#123650"/>
            <circle cy="147" r="21" fill="#ffdb88" opacity=".25"/>
            <circle cy="147" r="6" fill="#fffce3"/>
            <path d="M-36 307q36 11 72 0v9q-36 9-72 0z" fill="var(--land)"/>
        </g>
        <use href="#coast-palm" transform="translate(498 305) scale(1.1)"/>
        <use href="#coast-palm" transform="translate(539 300) scale(.78)"/>
        <use href="#coast-palm" transform="translate(354 319) scale(-.62 .62)"/>
        <path d="M471 340q23-18 42-11t68-17v145l-230 86-41-35 95-29 71-53-33-8 66-62z" fill="var(--land)"/>
        <path d="M107 408h34l-7 6h-20z" fill="#103855"/>
        <path d="M125 405h-16l16-25zm3 0v-19l10 19z" fill="#f9f6dc"/>
    </g>
</svg>
