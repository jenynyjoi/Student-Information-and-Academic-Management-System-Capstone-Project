<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

/*
| Real-time sync channels.
|
| These carry nothing but topic names — a signal to invalidate and refetch,
| never the authoritative record. See App\Support\RealtimeSync.
*/

// Every Registrar screen this session wires up (Admission Review, Sectioning,
// Enrollment Status, the correction/transfer queues) shares one workspace
// channel — the queues are small and a Registrar watching one tab usually
// cares about the others too, so per-screen channels would only add
// subscribe/unsubscribe churn for no real isolation benefit.
Broadcast::channel('registrar.workspace', function ($user) {
    return $user->role === 'registrar';
});

// A learner's own record — dashboard, My Information, clearance, their
// correction/transfer requests.
Broadcast::channel('student.{id}', function ($user, $id) {
    return $user->role === 'student' && (int) $user->id === (int) $id;
});

// A guardian's own account — every linked child re-fetches through this one
// channel, same as the Parent Portal's own child switcher reads one payload.
Broadcast::channel('parent.{id}', function ($user, $id) {
    return $user->role === 'parent' && (int) $user->id === (int) $id;
});
