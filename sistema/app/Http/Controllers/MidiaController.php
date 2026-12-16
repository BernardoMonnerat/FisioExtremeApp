<?php
namespace App\Http\Controllers;

use App\Models\{Acesso, Cliente, Documento, DuvidaVideo, Exercicio, Foto};
use Illuminate\Support\Facades\{Auth, Crypt, Storage};

/** Vídeos e documentos ficam fora da pasta pública: só saem daqui, com a permissão conferida. */
class MidiaController
{
    private function pode(?int $clienteId): bool
    {
        $c = Auth::guard('cliente')->user();
        if ($c?->ativo && $c->cliente && ($clienteId === null || $c->cliente->id === $clienteId)) return true;
        $e = Auth::guard('web')->user();
        return $e?->ativo && $e->clinico() && ($clienteId === null || Cliente::visiveis($e)->whereKey($clienteId)->exists());
    }

    public function exercicio(Exercicio $exercicio)
    {
        abort_unless($exercicio->video && $this->pode($exercicio->cliente_id), 404);
        return response()->file(Storage::disk('local')->path($exercicio->video), ['Content-Type' => $exercicio->video_tipo ?: 'video/mp4']);
    }

    public function video(DuvidaVideo $video)
    {
        abort_unless($video->arquivo && $this->pode($video->cliente_id), 404);
        return response()->file(Storage::disk('local')->path($video->arquivo), ['Content-Type' => $video->tipo ?: 'video/mp4', 'Cache-Control' => 'private, no-store']);
    }

    public function foto(Foto $foto)
    {
        abort_unless($this->pode($foto->cliente_id), 404);
        return response(Crypt::decryptString(Storage::disk('local')->get($foto->arquivo)), 200, ['Content-Type' => 'image/jpeg']);
    }

    public function documento(Documento $documento)
    {
        abort_unless($this->pode($documento->cliente_id), 404);
        if ($e = Auth::guard('web')->user()) Acesso::anotar($e->id, $documento->cliente_id, 'abriu documento');
        return Storage::disk('local')->download($documento->arquivo, $documento->nome);
    }
}
