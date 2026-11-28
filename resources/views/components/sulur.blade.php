{{--
    Sulur batik (prototype revisi 3c): garis currentColor, titik isen oranye FILKOM. Dekoratif.
    Pakai: <x-sulur class="absolute bottom-0 left-0 h-80 w-full text-white" :opacity="0.26" />
--}}
@props(['opacity' => 0.28])

<svg {{ $attributes->merge(['class' => 'pointer-events-none']) }} viewBox="0 0 256 320" fill="none" stroke="currentColor"
     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    <g stroke-opacity="{{ $opacity }}">
        <path stroke-width="2.2" d="M-6 6C14 70 30 112 62 140S118 190 150 214S214 250 240 290S252 312 262 326"/>
        <path stroke-width="1.8" d="M-6 96C20 104 44 120 64 142"/>
        <path stroke-width="1.5" d="M30 110C24 92 40 80 52 88C60 94 56 106 47 104C42 103 42 97 46 96"/>
        <path stroke-width="1.5" d="M150 214C146 186 168 170 184 180C196 188 190 204 178 202C171 201 171 192 177 191"/>
        <path stroke-width="1.4" d="M104 178C120 168 122 150 110 146C101 143 98 154 105 156"/>
        <path stroke-width="1.4" d="M196 246C206 222 230 214 246 220C238 240 218 252 196 246ZM201 243C214 236 228 228 241 222"/>
        <path stroke-width="1.4" d="M82 158C70 176 50 184 34 180C42 162 62 154 82 158ZM78 161C64 168 51 174 39 178"/>
        <path stroke-width="1.3" d="M232 282C222 296 210 302 198 300C204 286 218 280 232 282Z"/>
        <path stroke-width="1.3" d="M14 44C2 40 -2 28 6 22C12 18 18 24 14 30"/>
    </g>
    <g fill="#ec831e" stroke="none">
        <circle cx="40" cy="62" r="2.6"/><circle cx="58" cy="100" r="2.2"/><circle cx="26" cy="128" r="2.2"/>
        <circle cx="122" cy="196" r="2.6"/><circle cx="168" cy="234" r="2.2"/><circle cx="186" cy="214" r="2"/>
        <circle cx="214" cy="264" r="2.6"/><circle cx="96" cy="200" r="2"/>
    </g>
</svg>
