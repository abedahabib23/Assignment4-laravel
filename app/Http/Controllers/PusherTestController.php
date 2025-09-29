<?php

namespace App\Http\Controllers;


use Illuminate\Http\Request;
use Pusher\Pusher;
use Illuminate\Support\Facades\Log;
class PusherTestController extends Controller
{
    public function testDirect()
    {
        try {
            // Test 1: Direct Pusher connection
            $pusher = new Pusher(
                env('PUSHER_APP_KEY'),
                env('PUSHER_APP_SECRET'),
                env('PUSHER_APP_ID'),
                [
                    'cluster' => env('PUSHER_APP_CLUSTER'),
                    'useTLS' => true
                ]
            );

            $result = $pusher->trigger('test-channel', 'test-event', [
                'message' => 'Direct Pusher test successful!',
                'timestamp' => now()
            ]);

            Log::info('Direct Pusher test result:', ['result' => $result]);

            return response()->json([
                'status' => 'success',
                'message' => 'Direct Pusher test sent',
                'result' => $result
            ]);

        } catch (\Exception $e) {
            Log::error('Direct Pusher test failed:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

     public function testBroadcast()
    {
        try {
            // Test 2: Using Laravel's broadcast facade
            broadcast(new \App\Events\TaskCreated($task = \App\Models\Task::first()));

            return response()->json([
                'status' => 'success',
                'message' => 'Laravel broadcast test sent'
            ]);

        } catch (\Exception $e) {
            Log::error('Laravel broadcast test failed:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function checkConfig()
    {
        // Test 3: Check configuration
        return response()->json([
            'broadcast_driver' => config('broadcasting.default'),
            'pusher_config' => config('broadcasting.connections.pusher'),
            'env_values' => [
                'PUSHER_APP_ID' => env('PUSHER_APP_ID'),
                'PUSHER_APP_KEY' => env('PUSHER_APP_KEY'),
                'PUSHER_APP_SECRET' => env('PUSHER_APP_SECRET') ? 'SET' : 'NOT SET',
                'PUSHER_APP_CLUSTER' => env('PUSHER_APP_CLUSTER'),
            ]
        ]);
    }
}
