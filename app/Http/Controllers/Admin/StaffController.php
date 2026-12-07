<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StoreRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InviteStaffRequest;
use App\Http\Requests\Admin\UpdateStaffRoleRequest;
use App\Models\StoreInvitation;
use App\Models\User;
use App\Services\Admin\StaffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function __construct(private StaffService $staff) {}

    public function index(): View
    {
        return view('admin.staff.index', [
            'members' => $this->staff->members(),
            'invitations' => $this->staff->pendingInvitations(),
        ]);
    }

    public function invite(InviteStaffRequest $request): RedirectResponse
    {
        $link = $this->staff->invite($request->validated('email'), StoreRole::from($request->validated('role')), $request->user('admin'));

        return back()->with('success', 'Invitation sent to '.$request->validated('email').'.')->with('invite_link', $link);
    }

    public function resend(StoreInvitation $invitation): RedirectResponse
    {
        $link = $this->staff->resend($invitation);

        return back()->with('success', "Invitation sent again to {$invitation->email}.")->with('invite_link', $link);
    }

    public function revoke(StoreInvitation $invitation): RedirectResponse
    {
        $this->staff->revoke($invitation);

        return back()->with('success', "Invitation for {$invitation->email} cancelled.");
    }

    public function updateRole(UpdateStaffRoleRequest $request, User $member): RedirectResponse
    {
        $role = StoreRole::from($request->validated('role'));
        $this->staff->changeRole($member, $role, $request->user('admin'));

        return back()->with('success', "{$member->name} is now {$role->label()}.");
    }

    public function destroy(Request $request, User $member): RedirectResponse
    {
        $this->staff->remove($member, $request->user('admin'));

        return back()->with('success', "{$member->name} was removed from this store.");
    }
}
