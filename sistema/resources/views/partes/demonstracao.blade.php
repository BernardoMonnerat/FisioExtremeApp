{{-- Vídeo da clínica quando existe; senão, o corpo 3D. --}}
@if ($x->video)<video src="/midia/exercicio/{{ $x->id }}#t=0.1" muted playsinline preload="metadata" aria-label="Vídeo: {{ $x->nome }}"></video>
@else<div class="palco-mini" data-corpo="{{ $x->desenho }}" data-parado data-nome="{{ $x->nome }}"></div>@endif
