<?php

namespace Tests\Feature\Admin;

use App\Enums\StoreRole;
use App\Mail\Admin\StaffInvitationMail;
use App\Models\Category;
use App\Models\StoreInvitation;
use App\Models\User;
use App\Tenancy\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StaffTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->owner = $this->storeUser(['name' => 'Owner', 'email' => 'owner@test.com', 'password' => 'secret123']);
    }

    private function member(string $email, StoreRole $role): User
    {
        return $this->storeUser(['name' => ucfirst(strtok($email, '@')), 'email' => $email], $role);
    }

    /** Invites by email as the owner and returns the link from the email */
    private function invite(string $email, string $role = 'staff'): string
    {
        $this->actingAs($this->owner, 'admin')
            ->post(route('admin.staff.invite'), ['email' => $email, 'role' => $role])
            ->assertSessionHas('success');

        $link = null;
        Mail::assertSent(StaffInvitationMail::class, function ($mail) use ($email, &$link) {
            $link = $mail->link;

            return $mail->hasTo(strtolower($email));
        });

        return $link;
    }

    public function test_staff_only_reaches_orders_and_stock(): void
    {
        $this->actingAs($this->member('staff@test.com', StoreRole::Staff), 'admin');

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.orders.index'));
        $this->get(route('admin.orders.index'))->assertOk()
            ->assertDontSee(route('admin.products.index'))->assertDontSee(route('admin.staff.index'))->assertDontSee(route('admin.dashboard').'"', false);
        $this->get(route('admin.stock.index'))->assertOk();
        $this->get(route('admin.profile.edit'))->assertOk();

        foreach (['admin.products.index', 'admin.products.create', 'admin.categories.index', 'admin.banners.index', 'admin.staff.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        $this->post(route('admin.categories.store'), ['name' => 'Nope'])->assertForbidden();
        $this->assertSame(0, Category::count());
    }

    public function test_manager_manages_catalog_but_not_staff(): void
    {
        $this->actingAs($this->member('manager@test.com', StoreRole::Manager), 'admin');

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Recent orders');
        $this->get(route('admin.products.index'))->assertOk();
        $this->post(route('admin.categories.store'), ['name' => 'Bags'])->assertSessionHas('success');

        $this->get(route('admin.staff.index'))->assertForbidden();
        $this->post(route('admin.staff.invite'), ['email' => 'x@test.com', 'role' => 'staff'])->assertForbidden();
        Mail::assertNothingSent();
    }

    public function test_owner_sees_team_and_invites_by_email(): void
    {
        $this->member('staff@test.com', StoreRole::Staff);

        $this->actingAs($this->owner, 'admin')->get(route('admin.staff.index'))
            ->assertOk()->assertSee('owner@test.com')->assertSee('staff@test.com');

        $link = $this->invite('New.Person@Test.com', 'manager');

        $invitation = StoreInvitation::sole();
        $this->assertSame('new.person@test.com', $invitation->email);
        $this->assertSame(StoreRole::Manager, $invitation->role);
        $this->assertNotSame(basename($link), $invitation->token, 'Only a hash of the token is stored');
        $this->assertStringStartsWith($this->store->url('admin/invitations/'), $link);

        $this->get(route('admin.staff.index'))->assertSee('new.person@test.com')->assertSee('Pending invitations');
    }

    public function test_invite_rules(): void
    {
        $this->member('staff@test.com', StoreRole::Staff);
        $this->actingAs($this->owner, 'admin');

        $this->post(route('admin.staff.invite'), ['email' => 'staff@test.com', 'role' => 'staff'])
            ->assertSessionHas('error', 'staff@test.com already works in this store.');
        $this->post(route('admin.staff.invite'), ['email' => 'x@test.com', 'role' => 'owner'])->assertSessionHasErrors('role');
        $this->post(route('admin.staff.invite'), ['email' => 'not-an-email', 'role' => 'staff'])->assertSessionHasErrors('email');

        // Inviting the same email again keeps one invitation with a new link
        $this->invite('x@test.com');
        $this->invite('x@test.com', 'manager');
        $this->assertSame(1, StoreInvitation::count());
        $this->assertSame(StoreRole::Manager, StoreInvitation::sole()->role);
    }

    public function test_new_person_accepts_and_is_logged_in(): void
    {
        $link = $this->invite('rina@test.com');
        auth('admin')->logout();

        $this->get($link)->assertOk()->assertSee('Join Teststore')->assertSee('Choose a password');

        $this->post($link, ['name' => 'Rina', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');

        $this->post($link, ['name' => 'Rina', 'password' => 'secret123', 'password_confirmation' => 'secret123'])
            ->assertRedirect(route('admin.dashboard'));

        $rina = User::firstWhere('email', 'rina@test.com');
        $this->assertAuthenticatedAs($rina, 'admin');
        $this->assertSame(StoreRole::Staff, $rina->roleIn($this->store));
        $this->assertSame(0, StoreInvitation::count());

        // The link is used up
        $this->get($link)->assertRedirect(route('admin.login'))->assertSessionHas('error');
    }

    public function test_person_with_an_account_in_another_store_joins_with_their_password(): void
    {
        $other = $this->createStore('othershop');
        $karim = $this->storeUser(['name' => 'Karim', 'email' => 'karim@test.com', 'password' => 'karimpass'], StoreRole::Owner, $other);

        $link = $this->invite('karim@test.com', 'manager');
        auth('admin')->logout();

        $this->get($link)->assertOk()->assertSee('You already have an account');
        $this->post($link, ['password' => 'wrong-pass'])->assertSessionHasErrors('password');
        $this->assertSame(1, StoreInvitation::count());

        $this->post($link, ['password' => 'karimpass'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($karim, 'admin');
        $this->assertSame(StoreRole::Manager, $karim->fresh()->roleIn($this->store));
        $this->assertSame(StoreRole::Owner, $karim->fresh()->roleIn($other), 'Other store unchanged');
        $this->assertTrue(Hash::check('karimpass', $karim->fresh()->password));
    }

    public function test_expired_or_wrong_link(): void
    {
        $link = $this->invite('late@test.com');
        StoreInvitation::query()->update(['expires_at' => now()->subMinute()]);
        auth('admin')->logout();

        $this->get($link)->assertRedirect(route('admin.login'))->assertSessionHas('error');
        $this->post($link, ['name' => 'Late', 'password' => 'secret123', 'password_confirmation' => 'secret123'])
            ->assertRedirect(route('admin.login'));
        $this->assertNull(User::firstWhere('email', 'late@test.com'));

        $this->get(route('admin.invitations.show', 'made-up-token'))->assertRedirect(route('admin.login'));
    }

    public function test_invite_link_only_works_in_its_own_store(): void
    {
        $link = $this->invite('rina@test.com');
        $path = parse_url($link, PHP_URL_PATH);

        $this->useStore($this->createStore('othershop'));
        $this->get($path)->assertRedirect(route('admin.login'));
    }

    public function test_resend_replaces_the_link_and_revoke_cancels(): void
    {
        $old = $this->invite('rina@test.com');
        $invitation = StoreInvitation::sole();

        $this->post(route('admin.staff.resend', $invitation))->assertSessionHas('invite_link');
        $this->get($old)->assertRedirect(route('admin.login'));

        $this->actingAs($this->owner, 'admin')->delete(route('admin.staff.revoke', $invitation))->assertSessionHas('success');
        $this->assertSame(0, StoreInvitation::count());
    }

    public function test_change_role_and_remove(): void
    {
        $staff = $this->member('staff@test.com', StoreRole::Staff);
        $this->actingAs($this->owner, 'admin');

        $this->patch(route('admin.staff.role', $staff), ['role' => 'manager'])->assertSessionHas('success');
        $this->assertSame(StoreRole::Manager, $staff->fresh()->roleIn($this->store));

        $this->patch(route('admin.staff.role', $this->owner), ['role' => 'staff'])->assertSessionHas('error');
        $this->delete(route('admin.staff.destroy', $this->owner))->assertSessionHas('error');
        $this->assertSame(StoreRole::Owner, $this->owner->fresh()->roleIn($this->store));

        $this->delete(route('admin.staff.destroy', $staff))->assertSessionHas('success');
        $this->assertNull($staff->fresh()->roleIn($this->store));
        $this->assertNotNull($staff->fresh(), 'The account stays, only the store access goes');

        // Removed person is logged out on their next visit
        $this->actingAs($staff->fresh(), 'admin')->get(route('admin.orders.index'))->assertRedirect(route('admin.login'));
    }

    public function test_cannot_touch_people_or_invites_of_another_store(): void
    {
        $other = $this->createStore('othershop');
        $stranger = $this->storeUser(['name' => 'Stranger', 'email' => 'stranger@test.com'], StoreRole::Staff, $other);
        $foreignInvite = app(CurrentStore::class)->run($other, fn () => StoreInvitation::create([
            'email' => 'z@test.com', 'role' => 'staff', 'token' => hash('sha256', 'x'), 'expires_at' => now()->addDay(),
        ]));

        $this->actingAs($this->owner, 'admin');
        $this->patch(route('admin.staff.role', $stranger), ['role' => 'manager'])->assertNotFound();
        $this->delete(route('admin.staff.destroy', $stranger))->assertNotFound();
        $this->delete(route('admin.staff.revoke', $foreignInvite))->assertNotFound();
        $this->get(route('admin.staff.index'))->assertDontSee('stranger@test.com');

        $this->assertSame(StoreRole::Staff, $stranger->fresh()->roleIn($other));
        $this->assertModelExists($foreignInvite);
    }

    public function test_profile_update(): void
    {
        $this->actingAs($this->owner, 'admin');

        $this->put(route('admin.profile.update'), ['name' => 'Rahim', 'email' => 'owner@test.com'])->assertSessionHas('success');
        $this->assertSame('Rahim', $this->owner->fresh()->name);

        // Email or password change needs the current password
        $this->put(route('admin.profile.update'), ['name' => 'Rahim', 'email' => 'new@test.com'])->assertSessionHasErrors('current_password');
        $this->put(route('admin.profile.update'), [
            'name' => 'Rahim', 'email' => 'owner@test.com', 'password' => 'newpass123', 'password_confirmation' => 'newpass123', 'current_password' => 'wrong',
        ])->assertSessionHasErrors('current_password');

        $this->put(route('admin.profile.update'), [
            'name' => 'Rahim', 'email' => 'New@Test.com', 'password' => 'newpass123', 'password_confirmation' => 'newpass123', 'current_password' => 'secret123',
        ])->assertSessionHasNoErrors();

        $fresh = $this->owner->fresh();
        $this->assertSame('new@test.com', $fresh->email);
        $this->assertTrue(Hash::check('newpass123', $fresh->password));
    }
}
