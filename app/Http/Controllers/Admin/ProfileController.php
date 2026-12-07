<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProfileRequest;
use App\Services\Admin\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private ProfileService $profile) {}

    public function edit(Request $request): View
    {
        return view('admin.profile.edit', ['user' => $request->user('admin')]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        $this->profile->update($request->user('admin'), $request->validated());

        return back()->with('success', 'Profile updated.');
    }
}
