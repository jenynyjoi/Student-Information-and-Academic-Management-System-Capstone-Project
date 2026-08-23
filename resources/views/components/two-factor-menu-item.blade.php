{{--
    The account's own second factor, in the portal user menu.

    One component in eleven portals rather than eleven copies — the same reason
    `correction-modal` is shared by the Student and Parent portals: the moment
    each screen writes its own version they start disagreeing about what the
    school's policy is.

    **Every account gets this, whatever its tier.** Enrolling is open to anybody
    signed in; what differs is who is *made* to. A required role that has not
    enrolled is told so plainly, an optional one is offered it without being
    nagged, and a family account is never told it is required because it never
    is — see `TwoFactor::neverRequiredRoles()`.

    `dark` — pass true on a portal with dark chrome (Super Admin) so the hover
    state does not disappear into the panel behind it.
--}}
@props(['dark' => false])

@php
    $user = auth()->user();
    $enrolled = $user?->two_factor_confirmed_at !== null;
    $required = \App\Support\TwoFactor::isRequiredRole($user);
    $enforced = \App\Support\SecurityPolicy::requiresTwoFactorForPrivileged();

    // Three things worth saying, and never more than one of them.
    $note = match (true) {
        $enrolled => 'On for your account',
        $required && $enforced => 'Required — set it up now',
        $required => 'Required for your role',
        default => 'Add an extra sign-in step',
    };

    $tone = match (true) {
        $enrolled => '#15803d',
        $required => '#c2410c',
        default => '#64748b',
    };
@endphp

<a href="{{ route('two-factor.setup') }}"
   class="flex w-full items-center gap-2.25 rounded-[7px] px-2.5 py-2 text-left text-[12.5px] font-medium no-underline {{ $dark ? 'text-slate-200 hover:bg-white/5' : 'text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-700' }}">
    <iconify-icon width="15" class="flex-none"
        icon="{{ $enrolled ? 'solar:shield-check-linear' : 'solar:shield-keyhole-linear' }}"
        style="color:{{ $tone }}"></iconify-icon>
    <span class="min-w-0 flex-1">
        Two-factor
        <span class="block text-[10.5px] font-normal" style="color:{{ $tone }}">{{ $note }}</span>
    </span>
</a>

<div class="my-1 h-px {{ $dark ? 'bg-slate-700' : 'bg-slate-100 dark:bg-slate-700' }}"></div>
