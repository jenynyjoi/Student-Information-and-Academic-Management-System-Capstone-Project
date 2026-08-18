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

// A Class Adviser's own workspace — their roster, clearance board and the
// academic encoding screen. Per-adviser rather than shared, because two
// advisers hold different sections and have no reason to refetch each other's.
Broadcast::channel('adviser.{id}', function ($user, $id) {
    return $user->role === 'adviser' && (int) $user->id === (int) $id;
});

// The Guidance Office. Per-counselor rather than a shared office channel:
// what rides here triggers a refetch of a payload containing the confidential
// counseling log, so the channel is scoped as tightly as the data behind it.
Broadcast::channel('guidance.{id}', function ($user, $id) {
    return $user->role === 'guidance' && (int) $user->id === (int) $id;
});

// The Library desk. Shared rather than per-librarian, unlike Guidance: nothing
// behind these topics is confidential, and a school with two people on the desk
// wants one current queue between them.
Broadcast::channel('library.workspace', function ($user) {
    return $user->role === 'library';
});

// Accounting's window. The Library posting an assessment, or the Canteen
// escalating a balance, grows the Cashier's queue without anybody walking over
// to tell them — the point of routing both offices' money through Accounting.
Broadcast::channel('accounting.workspace', function ($user) {
    return $user->role === 'accounting';
});

// The canteen counter. Shared like the library desk: nothing behind these
// topics is confidential, and two people serving want one current queue.
Broadcast::channel('canteen.workspace', function ($user) {
    return $user->role === 'canteen';
});

// The School Head's workspace. Shared rather than per-holder: a school running
// separate Elementary/JHS/SHS principals filters the *payload* by grade level,
// and the signal riding this channel carries nothing to scope.
Broadcast::channel('school-head.workspace', function ($user) {
    return $user->role === 'school_head';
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
