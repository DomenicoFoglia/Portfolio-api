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
            'name' => $validated['name'],
            'message' => $validated['message'],
            'visitor_hash' => $hash,
        ]);

        return response()->json([
            'id' => $greeting->id,
            'name' => $greeting->name,
            'message' => $greeting->message,
            'created_at' => $greeting->created_at,
        ], 201);
    }

    private function visitorHash(Request $request): string
    {
        return hash('sha256', $request->ip() . '|' . $request->userAgent());
    }
}