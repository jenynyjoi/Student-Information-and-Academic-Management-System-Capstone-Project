<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SecurityIncident;
use App\Support\AdminSystemNotifier;
use App\Support\SuperAdminPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Security incidents, and whether one is a personal-data breach.
 *
 * **A SECURITY ALERT IS NOT AUTOMATICALLY A BREACH.** Most of what lands here —
 * a burst of failed sign-ins, a failed backup, an export somebody did not
 * expect — will never meet the threshold for notifying anybody. Treating every
 * alert as a breach would either flood the regulator or, far more likely, teach
 * the school to ignore the flag entirely.
 *
 * So notifiability is **a reasoned human decision with the reason on the
 * record**, exactly like a Force Clear or a School Head escalation approval —
 * never a severity threshold firing by itself. There is deliberately no
 * auto-escalation on `critical`: nothing else in this codebase auto-notifies or
 * auto-executes on a severity alone, and this is the last place to start.
 *
 * **Nothing here files anything with anybody.** The system documents and
 * supports the school's own process; a notification is made by a person,
 * through the regulator's own channel, outside this application. What this
 * screen gives them is the record they need to make it: when the school knew,
 * what was affected, what was done, and who decided what.
 */
class SecurityIncidentController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(array_keys(SecurityIncident::TYPES))],
            'severity' => ['required', Rule::in(array_keys(SecurityIncident::SEVERITIES))],
            'discovered_at' => ['required', 'date', 'before_or_equal:now'],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
            'affected_scope' => ['nullable', 'string', 'max:1000'],
        ], [
            'discovered_at.before_or_equal' => 'An incident cannot have been discovered in the future.',
            'description.min' => 'Describe what happened in enough detail for somebody reading this later.',
        ]);

        $incident = SecurityIncident::create([
            'reference' => SecurityIncident::generateReference(),
            'type' => $validated['type'],
            'severity' => $validated['severity'],
            'status' => SecurityIncident::OPEN,
            // When the school KNEW, not when this was typed in — that is the
            // clock a regulator measures from.
            'discovered_at' => $validated['discovered_at'],
            'reported_by' => $request->user()->id,
            'reporter_name' => $request->user()->name,
            'description' => $validated['description'],
            'affected_scope' => $validated['affected_scope'] ?? null,
            // Deliberately null: nobody has assessed it yet, and that is a real
            // state rather than a "no".
            'notifiable' => null,
        ]);

        $incident->recordEvent('status', 'Incident logged as '.$incident->severityLabel().'.', $request->user());

        AuditLog::record(
            'Security incident logged — '.$incident->reference.' ('.$incident->typeLabel().', '.$incident->severityLabel().')',
            'Super Admin — Security Incidents',
            'security',
            $incident->severity === 'critical' ? 'warning' : 'info',
        );

        AdminSystemNotifier::send(
            'Security incident logged',
            'A new security incident was recorded in the Super Administrator portal.',
            [
                'Incident reference' => $incident->reference,
                'Type' => $incident->typeLabel(),
                'Severity' => $incident->severityLabel(),
                'Reported by' => $incident->reporter_name,
            ],
        );

        return $this->fresh('Incident '.$incident->reference.' logged.');
    }

    /** Move an incident along, with a line on the history saying why. */
    public function updateStatus(Request $request, SecurityIncident $incident): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(SecurityIncident::STATUS_LABELS))],
            'note' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'note.required' => 'Say what changed — the history is the evidence this was handled.',
        ]);

        if ($incident->status === $validated['status']) {
            throw ValidationException::withMessages(['status' => 'That is already the status.']);
        }

        $was = $incident->statusLabel();
        $incident->forceFill(['status' => $validated['status']])->save();

        $incident->recordEvent(
            'status',
            $was.' → '.$incident->statusLabel().' — '.$validated['note'],
            $request->user(),
        );

        AuditLog::record(
            'Security incident '.$incident->reference.': '.$was.' → '.$incident->statusLabel(),
            'Super Admin — Security Incidents',
            'security',
            'info',
        );

        return $this->fresh('Incident '.$incident->reference.' is now '.strtolower($incident->statusLabel()).'.');
    }

    /** What was done to stop it, and how it ended. */
    public function recordAction(Request $request, SecurityIncident $incident): JsonResponse
    {
        $validated = $request->validate([
            'containment_action' => ['nullable', 'string', 'max:2000'],
            'resolution' => ['nullable', 'string', 'max:2000'],
        ]);

        if (blank($validated['containment_action'] ?? null) && blank($validated['resolution'] ?? null)) {
            throw ValidationException::withMessages([
                'containment_action' => 'Nothing to record.',
            ]);
        }

        $incident->fill($validated)->save();

        foreach (array_filter($validated) as $field => $value) {
            $incident->recordEvent(
                $field === 'resolution' ? 'note' : 'containment',
                ($field === 'resolution' ? 'Resolution' : 'Containment').': '.$value,
                $request->user(),
            );
        }

        return $this->fresh('Recorded on '.$incident->reference.'.');
    }

    /**
     * Decide whether this is a notifiable personal-data breach.
     *
     * **Both answers demand a reason**, and that is the point: "we looked at
     * this and concluded it is not notifiable" is a position the school may one
     * day have to defend, and it is worth exactly as much of a written record
     * as a decision to report.
     *
     * Revisable, because facts change as an investigation goes on — but every
     * revision lands on the append-only history rather than overwriting what
     * was believed before.
     */
    public function decideNotifiability(Request $request, SecurityIncident $incident): JsonResponse
    {
        $validated = $request->validate([
            'notifiable' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'min:20', 'max:2000'],
        ], [
            'reason.required' => 'Record the reasoning — a decision either way may have to be explained later.',
            'reason.min' => 'Give the actual reasoning, not a word.',
        ]);

        $was = $incident->notifiabilityLabel();

        $incident->forceFill([
            'notifiable' => $validated['notifiable'],
            'notifiability_reason' => $validated['reason'],
            'notifiability_decided_at' => now(),
            'notifiability_decided_by' => $request->user()->id,
        ])->save();

        $incident->recordEvent(
            'notifiability',
            $was.' → '.$incident->notifiabilityLabel().' — '.$validated['reason'],
            $request->user(),
        );

        AuditLog::record(
            'Breach assessment on '.$incident->reference.': '.$incident->notifiabilityLabel()
                .' — '.$validated['reason'],
            'Super Admin — Security Incidents',
            'security',
            // Concluding something IS notifiable starts a real clock for the
            // school, so it is not an info-level note.
            $validated['notifiable'] ? 'warning' : 'info',
        );

        if ($validated['notifiable']) {
            AdminSystemNotifier::send(
                'Security incident assessed as notifiable',
                'A security incident was assessed as a notifiable personal-data breach. The system does not file reports externally.',
                [
                    'Incident reference' => $incident->reference,
                    'Decision recorded by' => $request->user()->name,
                ],
            );
        }

        return $this->fresh(
            $validated['notifiable']
                ? 'Recorded as notifiable. Reporting is done by your Data Protection Officer through the regulator\'s own channel — this system does not file it.'
                : 'Recorded as not notifiable, with your reasoning on the incident.',
        );
    }

    /**
     * Where the school has got to with reporting.
     *
     * Recorded by a person. Nothing here transmits anything.
     */
    public function updateNotification(Request $request, SecurityIncident $incident): JsonResponse
    {
        $validated = $request->validate([
            'notification_status' => ['required', Rule::in(array_keys(SecurityIncident::NOTIFICATION_STATES))],
            'notification_note' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($incident->notifiable === null) {
            throw ValidationException::withMessages([
                'notification_status' => 'Assess whether this is notifiable first — that decision is what the reporting follows from.',
            ]);
        }

        $incident->fill($validated)->save();

        $incident->recordEvent(
            'notifiability',
            'Reporting: '.SecurityIncident::NOTIFICATION_STATES[$validated['notification_status']]
                .(filled($validated['notification_note'] ?? null) ? ' — '.$validated['notification_note'] : ''),
            $request->user(),
        );

        return $this->fresh('Reporting status recorded on '.$incident->reference.'.');
    }

    private function fresh(string $message): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'message' => $message,
            'incidents' => SuperAdminPresenter::incidents(),
        ]);
    }
}
