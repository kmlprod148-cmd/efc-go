<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TtsController extends Controller
{
    private const VOICE = 'fr-FR-DeniseNeural';

    public function __invoke(Request $request): Response
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'max:220'],
        ]);

        $text = trim(preg_replace('/\s+/u', ' ', $data['q']) ?? '');
        if ($text === '') {
            abort(422, 'Texte vide');
        }

        $voice = self::VOICE;
        $base = rtrim((string) config('tts.daemon', 'http://127.0.0.1:8765'), '/');

        try {
            $response = Http::timeout(60)
                ->get($base.'/tts', [
                    'q' => $text,
                    'voice' => $voice,
                ]);

            if ($response->successful() && strlen($response->body()) > 800) {
                return response($response->body(), 200, [
                    'Content-Type' => 'audio/mpeg',
                    'Cache-Control' => 'no-cache, no-store, must-revalidate',
                    'X-TTS-Voice' => $voice,
                    'X-TTS-Engine' => 'denise-neural-fr',
                    'Content-Length' => strlen($response->body()),
                ]);
            }

            Log::warning('TTS daemon réponse invalide', [
                'status' => $response->status(),
                'len' => strlen($response->body()),
                'body' => Str::limit($response->body(), 200),
            ]);
        } catch (\Throwable $e) {
            Log::error('TTS daemon unreachable: '.$e->getMessage());
        }

        abort(502, 'Voix féminine FR indisponible — démarrez le serveur TTS (scripts/tts_server.py)');
    }
}
