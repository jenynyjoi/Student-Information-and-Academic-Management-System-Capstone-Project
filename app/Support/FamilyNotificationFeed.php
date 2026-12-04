<?php

namespace App\Support;

use App\Models\User;

final class FamilyNotificationFeed
{
    /** @return array<int, array<string, string>> */
    public static function for(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        return $user->unreadNotifications
            ->take(10)
            ->map(fn ($notification) => [
                'key' => $notification->id,
                'title' => (string) ($notification->data['title'] ?? 'myMMSC update'),
                'detail' => (string) ($notification->data['body'] ?? ''),
                'screen' => (string) ($notification->data['screen'] ?? 'documents'),
                'icon' => 'solar:bell-linear',
            ])
            ->values()
            ->all();
    }

    public static function count(?User $user): int
    {
        return $user?->unreadNotifications()->count() ?? 0;
    }
}
