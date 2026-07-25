<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProjectLike;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProjectLikeController extends Controller
{
    private array $allowedProjects = ['mirivo', 'carrermode', 'sedh', 'ricettai', 'giftchaos'];

    public function index(): JsonResponse
    {
        $counts = ProjectLike::query()
            ->selectRaw('project_slug, COUNT(*) as count')
            ->groupBy('project_slug')
            ->pluck('count', 'project_slug');

        $result = collect($this->allowedProjects)
            ->mapWithKeys(fn($slug) => [$slug => (int) ($counts[$slug] ?? 0)]);

        return response()->json($result);
    }

    public function toggle(Request $request, string $project): JsonResponse
    {
        if (!in_array($project, $this->allowedProjects, true)) {
            return response()->json(['error' => 'Unknown project'], 404);
        }

        $hash = $this->visitorHash($request);
        $existing = ProjectLike::where('project_slug', $project)
            ->where('visitor_hash', $hash)
            ->first();

        if ($existing) {
            $existing->delete();
            $liked = false;
        } else {
            ProjectLike::create([
                'project_slug' => $project,
                'visitor_hash' => $hash,
            ]);
            $liked = true;
        }

        $count = ProjectLike::where('project_slug', $project)->count();

        return response()->json([
            'project' => $project,
            'liked' => $liked,
            'count' => $count,
        ]);
    }

    private function visitorHash(Request $request): string
    {
        return hash('sha256', $request->ip() . '|' . $request->userAgent());
    }
}