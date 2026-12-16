@if (session('ok') || $errors->any())
<div id="avisos" role="status">
@if (session('ok'))<p class="aviso aviso-ok">@include('partes.icone', ['n' => 'check'])<span>{{ session('ok') }}</span></p>@endif
@foreach ($errors->all() as $e)<p class="aviso aviso-erro">@include('partes.icone', ['n' => 'triangle-alert'])<span>{{ $e }}</span></p>@endforeach
</div>
@endif
