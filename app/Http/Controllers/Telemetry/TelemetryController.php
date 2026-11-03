<?php

namespace App\Http\Controllers\Telemetry;

use App\Http\Controllers\Controller;
use App\Models\ErrorReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TelemetryController extends Controller
{
    public function reportClientError(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'stack_trace' => ['nullable', 'string', 'max:10000'],
            'url' => ['nullable', 'string', 'max:500'],
            'category' => ['nullable', 'string', 'max:100'],
            'severity' => ['nullable', 'string', 'in:info,warning,error,critical'],
        ]);

        $message = trim($validated['message']);
        $url = $validated['url'] ?? $request->header('Referer') ?? 'client-runtime';
        $category = $validated['category'] ?? 'javascript.runtime';
        $severity = $validated['severity'] ?? 'error';

        // Check for deduplication within last 24 hours
        $existing = ErrorReport::where('source', 'frontend')
            ->where('category', $category)
            ->where('message', $message)
            ->where('status', '!=', 'resolved')
            ->first();

        if ($existing) {
            $existing->increment('occurrence_count');
            $existing->update(['last_seen_at' => now()]);

            return response()->json([
                'success' => true,
                'uuid' => $existing->error_uuid,
                'deduplicated' => true,
            ]);
        }

        $error = ErrorReport::create([
            'error_uuid' => (string) Str::uuid(),
            'source' => 'frontend',
            'severity' => $severity,
            'category' => $category,
            'message' => $message,
            'stack_trace' => $validated['stack_trace'] ?? null,
            'route_or_url' => $url,
            'http_status' => null,
            'user_id' => auth()->id(),
            'occurrence_count' => 1,
            'first_seen_at' => now(),
            'last_seen_at' => now(),
            'status' => 'new',
        ]);

        return response()->json([
            'success' => true,
            'uuid' => $error->error_uuid,
            'deduplicated' => false,
        ], 201);
    }
}
