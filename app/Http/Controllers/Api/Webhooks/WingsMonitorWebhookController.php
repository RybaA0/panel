<?php

namespace Pterodactyl\Http\Controllers\Api\Webhooks;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerLog;
use Pterodactyl\Http\Controllers\Controller;
use Illuminate\Support\Facades\Log;

class WingsMonitorWebhookController extends Controller
{
    /**
     * Accept server error from Wings Monitor WebSocket bridge
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function serverError(Request $request): JsonResponse
    {
        // Verify webhook token from Authorization header
        $authHeader = $request->header('Authorization');
        
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            Log::warning('Wings Monitor webhook: Missing Authorization header');
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $token = substr($authHeader, 7); // Remove "Bearer " prefix
        $expectedToken = config('pterodactyl.wings_monitor.webhook_token');

        if (empty($expectedToken)) {
            Log::warning('Wings Monitor webhook token not configured in .env');
            return response()->json(['error' => 'Webhook not configured'], 500);
        }

        if ($token !== $expectedToken) {
            Log::warning('Wings Monitor webhook: Invalid token received', [
                'received_length' => strlen($token),
                'expected_length' => strlen($expectedToken),
            ]);
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // Validate request data
        $validated = $request->validate([
            'server_id' => 'required|string',
            'level' => 'required|string|in:error,warning,info',
            'type' => 'required|string',
            'message' => 'required|string',
            'details' => 'sometimes|array',
        ]);

        try {
            // Find server by UUID
            $server = Server::where('uuid', 'like', $validated['server_id'] . '%')
                ->orWhere('uuidShort', $validated['server_id'])
                ->first();

            if (!$server) {
                return response()->json([
                    'error' => 'Server not found',
                    'server_id' => $validated['server_id']
                ], 404);
            }

            // Check for duplicate (anti-spam) - nie dodawaj tego samego błędu w ciągu 5 minut
            $recentLog = ServerLog::where('server_id', $server->id)
                ->where('type', $validated['type'])
                ->where('created_at', '>=', now()->subMinutes(5))
                ->first();

            if ($recentLog) {
                return response()->json([
                    'message' => 'Duplicate error ignored (within 5 minutes)',
                    'log_id' => $recentLog->id
                ], 200);
            }

            // Create server log
            $serverLog = ServerLog::create([
                'server_id' => $server->id,
                'level' => $validated['level'],
                'type' => $validated['type'],
                'message' => $validated['message'],
                'details' => json_encode($validated['details'] ?? []),
            ]);

            Log::info('Wings Monitor: Server error logged', [
                'server_id' => $server->id,
                'server_uuid' => $server->uuid,
                'type' => $validated['type'],
                'level' => $validated['level'],
            ]);

            return response()->json([
                'message' => 'Error logged successfully',
                'log_id' => $serverLog->id
            ], 201);

        } catch (\Exception $e) {
            Log::error('Wings Monitor webhook error: ' . $e->getMessage(), [
                'exception' => $e,
                'request_data' => $request->all(),
            ]);

            return response()->json([
                'error' => 'Internal server error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Health check endpoint
     *
     * @return JsonResponse
     */
    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'service' => 'Wings Monitor Webhook',
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}