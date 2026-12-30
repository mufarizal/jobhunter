<?php

namespace App\Http\Controllers;

use App\Services\AiTools\AiToolRegistry;
use App\Services\AiTools\JobSearchAgent;
use App\Services\AiTools\RemotiveSearchTool;
use App\Services\AiTools\SourcePageInspectionTool;
use App\Services\JobDiscovery\RemotiveConnector;
use App\Services\OllamaClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class AiSearchAgentController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'keywords' => ['sometimes', 'array', 'max:8'],
            'keywords.*' => ['string', 'min:2', 'max:100'],
            'locations' => ['sometimes', 'array', 'max:5'],
            'locations.*' => ['string', 'min:2', 'max:100'],
            'model' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);

        $registry = new AiToolRegistry([
            new RemotiveSearchTool(new RemotiveConnector),
            new SourcePageInspectionTool,
        ]);

        try {
            $result = (new JobSearchAgent(new OllamaClient, $registry))->run([
                'keywords' => $validated['keywords'] ?? [],
                'locations' => $validated['locations'] ?? [],
                'work_preferences' => ['Remote'],
            ], $validated['model'] ?? null);

            return response()->json($result);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => 'failed',
                'message' => 'The AI search agent could not complete the request.',
            ], 503);
        }
    }
}
