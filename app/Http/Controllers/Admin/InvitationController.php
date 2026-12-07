<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AcceptInvitationRequest;
use App\Models\User;
use App\Services\Admin\StaffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The page a person opens from the invite email.
 */
class InvitationController extends Controller
{
    private const INVALID = 'This invitation link is invalid or has expired. Ask the store owner to send it again.';

    public function __construct(private StaffService $staff) {}

    public function show(string $token): View|RedirectResponse
    {
        $invitation = $this->staff->findInvitation($token);
        if (! $invitation) {
            return redirect()->route('admin.login')->with('error', self::INVALID);
        }

        return view('admin.invitations.accept', [
            'invitation' => $invitation,
            'token' => $token,
            'hasAccount' => User::where('email', $invitation->email)->exists(),
        ]);
    }

    public function accept(AcceptInvitationRequest $request, string $token): RedirectResponse
    {
        $invitation = $this->staff->findInvitation($token);
        if (! $invitation) {
            return redirect()->route('admin.login')->with('error', self::INVALID);
        }

        $this->staff->accept($invitation, $request->validated());

        return redirect()->route('admin.dashboard')->with('success', 'Welcome to '.config('shop.name').'!');
    }
}
