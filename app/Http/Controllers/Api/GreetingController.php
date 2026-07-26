<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Greeting;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class GreetingController extends Controller
{
    public function index(): JsonResponse
    {
        $greetings = Greeting::query()
            ->where('is_hidden', false)
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get(['id', 'name', 'message', 'created_at']);

        return response()->json($greetings);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:60',
            'message' => 'required|string|max:500',
            'website' => 'nullable|string|max:0',
        ]);

        // Antibot, i bot lo compilano automaticaemnte pensando sia un campo vero. Se lo fanno finge 
        // successo (200) ma non salva
        if (!empty($request->input('website'))) {
            return response()->json(['ok' => true], 200);
        }

        // Sanitizzazione: rimuove tag HTML e trima
        $cleanName = strip_tags(trim($validated['name']));
        $cleanMessage = strip_tags(trim($validated['message']));

        // Blocca messaggi con troppi link (spam tipico)
        $urlCount = preg_match_all('/https?:\/\//i', $cleanMessage);
        if ($urlCount > 2) {
            return response()->json([
                'error' => 'Il messaggio contiene troppi link.',
            ], 422);
        }

        // Blocca messaggi troppo corti dopo il trim (spam bot spesso invia stringhe di 1-2 char)
        if (mb_strlen($cleanName) < 2 || mb_strlen($cleanMessage) < 3) {
            return response()->json([
                'error' => 'Nome o messaggio troppo corti.',
            ], 422);
        }

        $hash = $this->visitorHash($request);

        $recent = Greeting::where('visitor_hash', $hash)
            ->where('created_at', '>', Carbon::now()->subHours(24))
            ->exists();

        if ($recent) {
            return response()->json([
                'error' => 'Hai già lasciato un saluto nelle ultime 24 ore. Grazie!',
            ], 429);
        }

        $greeting = Greeting::create([
            'name' => $cleanName,
            'message' => $cleanMessage,
            'visitor_hash' => $hash,
        ]);

        return response()->json([
            'id' => $greeting->id,
            'name' => $cleanName,
            'message' => $cleanMessage,
            'created_at' => $greeting->created_at,
        ], 201);
    }

    private function visitorHash(Request $request): string
    {
        return hash('sha256', $request->ip() . '|' . $request->userAgent());
    }
}