<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class SchoolOwnerAccountService
{
    public const UNASSIGNED_SCHOOL_ROLE = 'System placeholder (unassigned)';

    public function isUnassigned(?User $user): bool
    {
        return $user !== null
            && $user->user_type === 'school_owner'
            && $user->school_role === self::UNASSIGNED_SCHOOL_ROLE;
    }

    /**
     * Generate a stable, non-deliverable placeholder address for a row in an
     * import file. This lets the same row be recognized after a batch retry.
     */
    public function importPlaceholderEmail(string $fingerprint, int $rowNumber): string
    {
        return 'unassigned+'.Str::lower($fingerprint).'.'.$rowNumber.'@owners.findursch.invalid';
    }

    /**
     * Create an inactive internal owner placeholder for an imported school.
     * The reserved .invalid address cannot receive email; no invitation is sent.
     *
     * A stable email and preloaded role may be supplied by the chunked importer
     * to make retries safe and avoid repeating a role lookup for every school.
     */
    public function createUnassigned(int $districtId, ?string $email = null, ?Role $role = null): User
    {
        $role ??= Role::findOrCreate('school_owner', 'web');
        $email ??= 'unassigned+'.Str::uuid().'@owners.findursch.invalid';

        $existing = User::query()->where('email', $email)->first();
        if ($existing) {
            if (! $this->isUnassigned($existing) || (int) $existing->district_id !== $districtId) {
                throw new \LogicException('The import placeholder address is already assigned to a different account.');
            }

            if (! $existing->hasRole('school_owner')) {
                $existing->assignRole($role);
            }

            return $existing;
        }

        $owner = new User([
            'name' => 'Unassigned School Owner',
            'email' => $email,
            'password' => Str::random(64),
            'phone' => null,
            'school_role' => self::UNASSIGNED_SCHOOL_ROLE,
            'district_id' => $districtId,
        ]);

        // Set system-only fields before the first save: one user INSERT instead
        // of INSERT followed by an UPDATE.
        $owner->forceFill([
            'user_type' => 'school_owner',
            'status' => 'inactive',
            'owner_invitation_pending' => false,
        ]);
        $owner->save();
        $owner->assignRole($role);

        return $owner;
    }

    /**
     * @return array{user: User, created: bool, invitation_pending: bool}
     */
    public function resolveOrCreate(array $details, int $districtId): array
    {
        $owner = null;

        if (filled($details['user_id'] ?? null)) {
            $owner = User::query()->findOrFail((int) $details['user_id']);
        } else {
            $email = Str::lower(trim((string) ($details['email'] ?? '')));
            if ($email === '') {
                throw ValidationException::withMessages([
                    'owner_email' => ['Enter the school representative’s email address.'],
                ]);
            }

            $owner = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        }

        if ($owner) {
            if ($owner->user_type !== 'school_owner') {
                throw ValidationException::withMessages([
                    'owner_email' => ['This email already belongs to a different type of FindUrSch account. Use an existing school-owner account or another email address.'],
                    'owner_user_id' => ['Select an existing school-owner account.'],
                ]);
            }

            if (in_array($owner->status, ['suspended', 'banned'], true) ||
                ($owner->status === 'inactive' && ! $owner->owner_invitation_pending)) {
                throw ValidationException::withMessages([
                    'owner_user_id' => ['This school-owner account is inactive or restricted. Reactivate it from account management before assigning it.'],
                    'owner_email' => ['This school-owner account is inactive or restricted. Reactivate it from account management before assigning it.'],
                ]);
            }

            Role::findOrCreate('school_owner', 'web');
            if (! $owner->hasRole('school_owner')) {
                $owner->assignRole('school_owner');
            }

            return [
                'user' => $owner,
                'created' => false,
                'invitation_pending' => (bool) $owner->owner_invitation_pending,
            ];
        }

        $name = trim((string) ($details['name'] ?? ''));
        if (mb_strlen($name) < 2) {
            throw ValidationException::withMessages([
                'owner_name' => ['Enter the school representative’s full name.'],
            ]);
        }

        $email = Str::lower(trim((string) ($details['email'] ?? '')));
        $owner = User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Str::random(64),
            'phone' => filled($details['phone'] ?? null) ? trim((string) $details['phone']) : null,
            'school_role' => 'School representative',
            'district_id' => $districtId,
        ]);

        $owner->forceFill([
            'user_type' => 'school_owner',
            'status' => 'inactive',
            'owner_invitation_pending' => true,
        ])->save();

        Role::findOrCreate('school_owner', 'web');
        $owner->assignRole('school_owner');

        return [
            'user' => $owner,
            'created' => true,
            'invitation_pending' => true,
        ];
    }

    public function sendInvitation(User $owner): string
    {
        return Password::broker()->sendResetLink(['email' => $owner->email]);
    }
}
