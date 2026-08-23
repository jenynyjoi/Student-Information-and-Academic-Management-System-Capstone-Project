<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'department',
        'staff_title',
        'status',
        'two_factor_confirmed_at',
        'teaching_grade_levels',
        'last_login_at',
        'must_change_password',
        'password_changed_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    /**
     * Whether this teacher is recorded as taking the given grade level.
     *
     * **A teacher with nothing recorded is treated as appropriate for any
     * grade**, not as appropriate for none. The column was added after the
     * staff were, and an adviser picker that silently dropped every existing
     * teacher would be worse than one that cannot sort them yet.
     */
    public function teachesGrade(?string $gradeLevel): bool
    {
        $levels = (array) ($this->teaching_grade_levels ?? []);

        if ($levels === [] || blank($gradeLevel)) {
            return true;
        }

        return in_array($gradeLevel, $levels, true);
    }

    /** `Grade 11, Grade 12`, or null when nothing has been recorded. */
    public function teachingGradesLabel(): ?string
    {
        $levels = (array) ($this->teaching_grade_levels ?? []);

        return $levels === [] ? null : implode(', ', $levels);
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            // Encrypted at rest: a dump carrying second-factor secrets in
            // the clear hands over the second factor along with the first.
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'teaching_grade_levels' => 'array',
            'last_login_at' => 'datetime',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
        ];
    }

    /**
     * The learner this login belongs to, for a `student` account.
     */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class, 'user_id');
    }

    /**
     * Every child linked to a `parent` account.
     *
     * A guardian with more than one child at MMSC keeps a single login — the
     * enroller reuses an existing account rather than issuing a second — so
     * this is genuinely a collection, and it is what drives the Parent Portal's
     * child switcher.
     */
    public function children(): HasMany
    {
        return $this->hasMany(Student::class, 'parent_user_id');
    }

    /**
     * The grade-level bands a `school_head` account is responsible for.
     *
     * Empty means every level, not none — see App\Support\SchoolHeadScope. A
     * school running one Principal never has to configure anything.
     */
    public function schoolHeadAssignments(): HasMany
    {
        return $this->hasMany(SchoolHeadAssignment::class);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    protected function initials(): Attribute
    {
        return Attribute::make(
            get: fn () => collect(preg_split('/\s+/', trim($this->name)))
                ->filter()
                ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
                ->take(2)
                ->implode(''),
        );
    }
}
