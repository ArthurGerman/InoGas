@props(['titulo' => null, 'subtitulo' => null, 'tag' => null])
<div {{ $attributes->merge(['class' => 'inogas-inner-box']) }}>
    @if($tag)
        <p class="text-[11px] font-bold uppercase tracking-wider opacity-70 mb-1">{{ $tag }}</p>
    @endif
    @if($titulo)
        <h2 class="text-lg font-bold mb-1">{{ $titulo }}</h2>
    @endif
    @if($subtitulo)
        <p class="text-sm opacity-80 mb-4">{{ $subtitulo }}</p>
    @endif
    {{ $slot }}
</div>