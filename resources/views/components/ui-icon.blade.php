{{-- Ikon Lucide. Hanya untuk navigasi, status, dan tombol ikon; tombol berlabel tidak diberi ikon (F.3). --}}
@props(['name'])
{{ svg('lucide-'.$name, trim('shrink-0 '.$attributes->get('class', 'h-5 w-5')), ['aria-hidden' => 'true', 'stroke-width' => '2']) }}
