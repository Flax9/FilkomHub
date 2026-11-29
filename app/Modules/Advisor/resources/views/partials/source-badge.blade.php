{{--
    Lencana sumber hasil AI (DEF-ADV-021): mode AI "Sumber: AI"; mode cadangan "AI sedang tidak
    tersedia", atau "AI dinonaktifkan" untuk kode ai_dimatikan. Tanpa detail teknis.
    Parameter: $isAi (bool), $fallbackCode (?string, dari FallbackReason::code).
    Dipakai di kartu risiko (dasbor + Dosen PA) dan halaman Rekomendasi.
--}}
@if ($isAi)
    <x-tag tone="info">Sumber: AI</x-tag>
@elseif (($fallbackCode ?? null) === 'ai_dimatikan')
    <x-tag tone="idle">AI dinonaktifkan</x-tag>
@else
    <x-tag tone="warn">AI sedang tidak tersedia</x-tag>
@endif
