<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Support\RegistrarNotificationFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegistrarNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(RegistrarNotificationFeed::payload($request->user()));
    }

    public function read(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'notification_key' => ['required', 'string', 'max:255'],
        ]);
        $feed = RegistrarNotificationFeed::payload($request->user());
        abort_unless(
            in_array($validated['notification_key'], array_column($feed['notifications'], 'id'), true),
            404,
        );

        $now = now();
        DB::table('registrar_notification_reads')->updateOrInsert(
            [
                'user_id' => $request->user()->id,
                'notification_key' => $validated['notification_key'],
            ],
            ['read_at' => $now, 'created_at' => $now, 'updated_at' => $now],
        );

        return response()->json(RegistrarNotificationFeed::payload($request->user()));
    }

    public function readAll(Request $request): JsonResponse
    {
        $feed = RegistrarNotificationFeed::payload($request->user());
        $now = now();
        $rows = array_map(fn (array $item) => [
            'user_id' => $request->user()->id,
            'notification_key' => $item['id'],
            'read_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ], $feed['notifications']);

        if ($rows !== []) {
            DB::table('registrar_notification_reads')->upsert(
                $rows,
                ['user_id', 'notification_key'],
                ['read_at', 'updated_at'],
            );
        }

        return response()->json(RegistrarNotificationFeed::payload($request->user()));
    }
}
