{{--
    Badge status (F.3). Warna + teks, tidak mengandalkan warna saja.
    <x-badge kind="booking" status="Diajukan" />  -> "Menunggu persetujuan" (warn)
    kind: booking | ticket | damage | room | doc | level | plan | esc
--}}
@props(['kind', 'status'])
@php($s = \App\Shared\Ui\StatusTone::for($kind, $status))
<span {{ $attributes->class('inline-flex items-center rounded-label px-2 py-0.5 text-xs font-semibold ring-1 ring-inset whitespace-nowrap '.$s['classes']) }}>{{ $s['label'] }}</span>
