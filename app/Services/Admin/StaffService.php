<?php

namespace App\Services\Admin;

use App\Enums\StoreRole;
use App\Exceptions\ServiceException;
use App\Mail\Admin\StaffInvitationMail;
use App\Models\StoreInvitation;
use App\Models\User;
use App\Tenancy\CurrentStore;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * People who work in the current store: invite, change role, remove, accept an invite.
 * Only managers and staff are invited; the owner cannot be changed or removed here.
 */
class StaffService
{
    private const INVITE_DAYS = 7;

    public function __construct(private CurrentStore $store, private PlanLimitService $limits) {}

    /** Owners first, then managers, then staff */
    public function members(): Collection
    {
        $order = array_flip(array_map(fn (StoreRole $r) => $r->value, StoreRole::cases()));

        return $this->store->get()->users()->orderBy('name')->get()
            ->sortBy(fn (User $u) => $order[$u->pivot->role])
            ->values();
    }

    public function pendingInvitations(): Collection
    {
        return StoreInvitation::with('inviter:id,name')->latest()->get();
    }

    /**
     * Emails an invite link. Inviting the same email again replaces the old link.
     *
     * @return string the invite link (shown once to the owner so it can also be sent by WhatsApp etc.)
     */
    public function invite(string $email, StoreRole $role, User $by): string
    {
        $email = Str::lower(trim($email));
        $member = $this->store->get()->users()->where('email', $email)->exists();
        if ($member) {
            throw new ServiceException("{$email} already works in this store.");
        }

        $invitation = StoreInvitation::firstOrNew(['email' => $email]);
        if (! $invitation->exists) {
            $this->limits->ensureCanAddStaff();
        }
        $invitation->fill(['role' => $role, 'invited_by' => $by->id]);

        return $this->sendLink($invitation);
    }

    public function resend(StoreInvitation $invitation): string
    {
        return $this->sendLink($invitation);
    }

    public function revoke(StoreInvitation $invitation): void
    {
        $invitation->delete();
    }

    public function changeRole(User $member, StoreRole $role, User $by): void
    {
        $this->guardMember($member, $by, 'change your own role');

        $this->store->get()->users()->updateExistingPivot($member->id, ['role' => $role->value]);
        $member->forgetStoreRoles();
    }

    public function remove(User $member, User $by): void
    {
        $this->guardMember($member, $by, 'remove yourself');

        $this->store->get()->users()->detach($member->id);
        $member->forgetStoreRoles();
    }

    /** Valid (not expired) invitation for a link token, or null */
    public function findInvitation(string $token): ?StoreInvitation
    {
        return StoreInvitation::valid()->firstWhere('token', hash('sha256', $token));
    }

    /**
     * Joins the store and logs in.
     * An existing account proves it is theirs with its password; a new person picks a name and password.
     *
     * @param  array{name?: string, password: string}  $data
     */
    public function accept(StoreInvitation $invitation, array $data): User
    {
        $user = User::firstWhere('email', $invitation->email);

        if ($user && ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['password' => 'Wrong password for '.$invitation->email.'.']);
        }

        $user = DB::transaction(function () use ($invitation, $data, $user) {
            $user ??= User::create([
                'name' => $data['name'],
                'email' => $invitation->email,
                'password' => $data['password'],
            ]);

            $store = $this->store->get();
            if (! $user->belongsToStore($store)) {
                $store->users()->attach($user->id, ['role' => $invitation->role->value]);
                $user->forgetStoreRoles();
            }

            $invitation->delete();

            return $user;
        });

        Auth::guard('admin')->login($user);
        session()->regenerate();

        return $user;
    }

    private function sendLink(StoreInvitation $invitation): string
    {
        $token = Str::random(48);
        $invitation->fill([
            'token' => hash('sha256', $token),
            'expires_at' => now()->addDays(self::INVITE_DAYS),
        ])->save();

        $link = route('admin.invitations.show', $token);
        Mail::to($invitation->email)->send(new StaffInvitationMail($this->store->get(), $invitation, $link));

        return $link;
    }

    private function guardMember(User $member, User $by, string $selfAction): void
    {
        $role = $member->roleIn($this->store->get());

        if ($role === null) {
            abort(404);
        }
        if ($member->is($by)) {
            throw new ServiceException("You cannot {$selfAction}.");
        }
        if ($role === StoreRole::Owner) {
            throw new ServiceException('The store owner cannot be changed or removed.');
        }
    }
}
