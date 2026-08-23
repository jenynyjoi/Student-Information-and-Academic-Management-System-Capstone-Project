# Operations runbook — SISAM / MMSC

Procedures that have to happen in a particular order, or at a particular time,
and that nothing in the application can carry out on its own.

Anything the code *can* enforce is enforced in the code and is not repeated here
— a runbook that restates a rule the system already applies is a second copy of
that rule, and the two drift. What is written down here is the part that depends
on a person choosing a moment.

---

## Turning on two-factor authentication

**Status: built, tested, and deliberately switched OFF.**

`require_2fa_for_privileged` defaults to off. A real TOTP challenge stands behind
it (`App\Support\TwoFactor`), so switching it on immediately confines every
**required** role to the enrollment screen on its next request:

| Tier | Roles |
|---|---|
| Required | Super Admin, Admin, Registrar, Accounting, School Head, Guidance, Class Adviser |
| Optional — may enrol, never compelled | Canteen, Library |
| Never required — cannot be compelled at all | Student, Parent |

Anybody may enrol whatever their tier; every portal offers it from the account
menu. Only the required tier is confined — and it is confined immediately,
including an account in the middle of something: the Cashier with a parent at the
window, the Registrar part-way through an enrollment batch.

The control is right. The **rollout order** is what decides whether it survives
contact with a working school or gets switched back off by lunchtime.

### The order

1. **Super Administrator and Administrator enroll first, while the switch is
   still off.** Both accounts can reach *Set Up Two-Factor* voluntarily — there
   is a link on the Security Policy screen, or go to `/setup-2fa`. They are the
   only accounts that can turn enforcement back off, so they are the ones who
   must have walked the flow before anybody else is required to.

   Specifically confirm **the recovery codes are shown and can be saved**. Two
   bugs in that exact path were caught in a browser rather than by the test
   suite — the codes were generated and never displayed, and the fix for that
   initially rotated the secret out from under the authenticator it had just
   been paired with. Both are fixed and have regression tests, and it is still
   the part of this flow worth watching a real person complete.

2. **Give the staff advance notice**, before their next sign-in forces them
   through it. Tell them: what an authenticator app is and to install one, that
   a phone is needed at sign-in from that date, and that the recovery codes are
   shown **once** and must be kept somewhere other than the phone.

3. **Flip the switch during a quiet period.** Never enrollment week, never the
   first day of classes, never a payment deadline. Early in a day is better than
   late — somebody has to be available to help.

4. **Watch the first day.** *Super Admin → Security Logs* records every
   enrollment and every recovery-code use. A recovery code being spent is
   audited at warning: it means somebody has lost their authenticator, and they
   will need help before their codes run out.

### What the application already checks for you

Switching it on is **not** a bare toggle. `SecurityPolicyController` refuses
outright while the Super Administrator and Administrator accounts are not
themselves enrolled, and if anybody else is still unenrolled it names them,
states that they will be sent to the enrollment screen, and requires an explicit
acknowledgement. That decision is audited at warning level.

The checklist is also rendered live beside the toggle, with the real enrolled
count — so it cannot go stale the way this document can.

### Backing it out

Turn `require_2fa_for_privileged` off from *Super Admin → Security Policy*. It is
immediate; nothing is un-enrolled, and anybody who enrolled keeps their second
factor and is challenged only once enforcement is on again.

If **every** privileged account is locked out — nobody enrolled, nobody holding
a recovery code — the only way back is at the database:

```sql
UPDATE security_policies SET require_2fa_for_privileged = false;
```

then clear the cache (`php artisan cache:clear`), since `SecurityPolicy` is
cached and invalidated on write. Step 1 above exists precisely so this is never
needed.

---

## Database backups

**Status: implemented, and currently unavailable on the deployment host.**

`pg_dump` is not on this machine's PATH, so *Super Admin → Database Backups*
reports honestly that it cannot take one and refuses the button rather than
failing at it. `SystemHealth` reads **UNKNOWN**, never green, for the same
reason. Installing the PostgreSQL client tools — or setting `MMSC_PG_DUMP` to
the full path — is all that is needed; nothing else changes.

### Before the first real backup

- **Record `APP_KEY` somewhere outside this application, now.** Backups are
  encrypted with a key derived from it. A restore on a rebuilt server with a
  fresh `APP_KEY` will fail, and the dumps are then unreadable. This is the one
  operational cost of encrypting them, and it is real. See "Backups at rest" in
  `CLAUDE.md` for why encrypting the dump was chosen over relying on the storage
  destination.
- **Test a restore into a scratch database before relying on one.** A backup
  nobody has ever restored is a backup nobody knows works.

### Restoring

A restore is the most consequential action in the system. It demands a written
reason and an explicit acknowledgement, and its audit entry is written *before*
it runs — a successful restore takes the database back past its own record.

The restore runs inside a single transaction with `ON_ERROR_STOP=1`, so it either
lands completely or rolls back to exactly where the school was. A truncated or
altered backup file is refused rather than half-restored.

---

## Dependency vulnerabilities

`composer audit` runs in CI (`.github/workflows/ci.yml`) on every push and pull
request, **and on a weekly schedule** — a dependency does not have to change for
a new advisory to be published against it, so push-triggered runs alone would
miss one disclosed in a quiet week. It fails the build rather than warning; an
advisory that only warns is one nobody reads.

Before a deploy, run the whole gate locally:

```bash
composer check      # composer audit + pint --test + php artisan test
```

This was added after six advisories in `league/commonmark` were found by running
`composer audit` by hand for the first time. That is not a schedule.

---

## Security incidents

*Super Admin → Security Incidents* holds the lifecycle and the notifiability
assessment. Two things about it are human judgement and cannot be enforced in
code:

- **`Discovered at` is when the school first had reasonable belief**, not when
  somebody typed the record in. It is the field a regulator's clock is measured
  from. Nothing can check this for you.
- **Reporting is done by the Data Protection Officer**, through the National
  Privacy Commission's own channel. This system records the assessment and the
  reasoning; it never files anything with anybody, and it never decides
  notifiability on its own.
