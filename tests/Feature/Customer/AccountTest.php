<?php

namespace Tests\Feature\Customer;

use App\Contracts\SmsSender;
use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Tenancy\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private Product $mug;

    private Product $lamp;

    /** @var list<array{0: string, 1: string}> SMS "sent" during the test */
    public array $sms = [];

    protected function setUp(): void
    {
        parent::setUp();
        $category = Category::create(['name' => 'Shop', 'slug' => 'shop']);
        $this->mug = Product::create(['category_id' => $category->id, 'name' => 'Coffee Mug', 'slug' => 'mug', 'price' => 300, 'stock' => 30]);
        $this->lamp = Product::create(['category_id' => $category->id, 'name' => 'Desk Lamp', 'slug' => 'lamp', 'price' => 900, 'stock' => 30]);

        $test = $this;
        $this->app->instance(SmsSender::class, new class($test) implements SmsSender
        {
            public function __construct(private $test) {}

            public function send(string $phone, string $message): void
            {
                $this->test->sms[] = [$phone, $message];
            }
        });
    }

    private function customer(array $attributes = []): Customer
    {
        return Customer::create($attributes + ['name' => 'Karim Mia', 'phone' => '01712345678', 'password' => 'secret123']);
    }

    private function login(string $phone = '01712345678', string $password = 'secret123')
    {
        return $this->post(route('account.login.store'), ['phone' => $phone, 'password' => $password]);
    }

    /** A new browser: no session, no cookies */
    private function newDevice(): void
    {
        auth('customer')->forgetUser();
        $this->flushSession();
        $this->app['auth']->forgetGuards();
    }

    public function test_register_and_see_the_account(): void
    {
        $this->get(route('account.register'))->assertOk();

        $this->post(route('account.register.store'), [
            'name' => 'Karim Mia', 'phone' => '+880 1712-345678', 'email' => 'Karim@Mail.com',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect(route('account.index'));

        $customer = Customer::sole();
        $this->assertSame('01712345678', $customer->phone);
        $this->assertSame('karim@mail.com', $customer->email);
        $this->assertSame($this->store->id, $customer->store_id);
        $this->assertAuthenticatedAs($customer, 'customer');

        $this->get(route('home'))->assertSee('Karim');
        $this->get(route('account.index'))->assertOk()->assertSee('Hi, Karim')->assertSee('No orders yet');
        $this->get(route('account.login'))->assertRedirect(route('account.index'));
    }

    public function test_register_validation_and_one_account_per_number_per_shop(): void
    {
        $this->customer();
        $this->withoutMiddleware(ThrottleRequests::class);

        $this->post(route('account.register.store'), [
            'name' => 'X', 'phone' => '01712345678', 'email' => 'bad', 'password' => 'short', 'password_confirmation' => 'nope',
        ])->assertSessionHasErrors(['name', 'phone', 'email', 'password']);
        $this->post(route('account.register.store'), ['name' => 'Karim', 'phone' => '12345', 'password' => 'secret123', 'password_confirmation' => 'secret123'])
            ->assertSessionHasErrors('phone');

        // The same number can have an account in another shop
        $other = $this->createStore('othershop');
        $this->useStore($other);
        $this->post(route('account.register.store'), [
            'name' => 'Karim', 'phone' => '01712345678', 'password' => 'another123', 'password_confirmation' => 'another123',
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, Customer::withoutGlobalScope('store')->where('phone', '01712345678')->count());
    }

    public function test_login_logout_and_accounts_stay_in_their_shop(): void
    {
        $this->customer();

        $this->get(route('account.index'))->assertRedirect(route('account.login'));
        $this->login(password: 'wrong')->assertSessionHasErrors('phone');
        $this->assertGuest('customer');

        $this->login('+8801712345678')->assertRedirect(route('account.index'));
        $this->assertAuthenticated('customer');

        $this->post(route('account.logout'))->assertRedirect(route('home'));
        $this->assertGuest('customer');

        // An account from this shop does not log in to another shop
        $this->useStore($this->createStore('othershop'));
        $this->login()->assertSessionHasErrors('phone');
        $this->assertGuest('customer');
    }

    public function test_login_is_rate_limited(): void
    {
        $this->customer();
        foreach (range(1, 5) as $i) {
            $this->login(password: 'wrong');
        }

        $this->login()->assertSessionHasErrors('phone');
        $this->assertStringStartsWith('Too many attempts', session('errors')->first('phone'));
        $this->assertGuest('customer');
    }

    public function test_guest_cart_joins_the_account_and_follows_to_another_device(): void
    {
        $customer = $this->customer();
        Cart::create(['customer_id' => $customer->id, 'token' => 'saved-before', 'items' => [
            $this->mug->id.'-x' => ['product_id' => $this->mug->id, 'size' => null, 'color' => null, 'quantity' => 2],
        ]]);

        // As a guest: one more mug and a lamp
        $this->post(route('cart.store'), ['product_id' => $this->mug->id, 'quantity' => 1]);
        $this->post(route('cart.store'), ['product_id' => $this->lamp->id, 'quantity' => 1]);

        $this->login();
        $this->assertSame(1, Cart::count(), 'Guest cart merged into the account cart');
        $this->get(route('cart.index'))->assertSee('Coffee Mug')->assertSee('Desk Lamp');

        // Phone: log in there and the same cart is waiting
        $this->newDevice();
        $this->get(route('cart.index'))->assertSee('Your cart is empty');
        $this->login();
        $this->get(route('cart.index'))->assertSee('Coffee Mug')->assertSee('Desk Lamp');

        // After logout this browser does not show the account's cart
        $this->post(route('account.logout'));
        $this->get(route('cart.index'))->assertSee('Your cart is empty');
    }

    public function test_checkout_as_customer_links_the_order_and_sends_sms(): void
    {
        $customer = $this->customer();
        Order::create([
            'customer_id' => $customer->id, 'order_number' => 'OLD-1', 'customer_name' => 'Karim', 'phone' => '01712345678',
            'address' => 'House 9, Road 2, Banani', 'city' => 'Dhaka', 'delivery_zone' => 'inside_dhaka', 'subtotal' => 100, 'total' => 160,
        ]);
        $this->login();
        $this->post(route('cart.store'), ['product_id' => $this->lamp->id, 'quantity' => 1]);

        // The form is filled from the account and the last order
        $this->get(route('checkout.index'))->assertSee('value="Karim Mia"', false)->assertSee('House 9, Road 2, Banani');

        $this->post(route('checkout.details'), [
            'customer_name' => 'Karim Mia', 'phone' => '01712345678', 'delivery_zone' => 'inside_dhaka', 'city' => 'Dhaka', 'address' => 'House 9, Road 2, Banani',
        ]);
        $this->post(route('checkout.store'), ['payment_method' => 'cod']);

        $order = Order::latest('id')->first();
        $this->assertSame($customer->id, $order->customer_id);
        $this->assertSame(['01712345678'], array_column($this->sms, 0));
        $this->assertStringContainsString("Order {$order->order_number}", $this->sms[0][1]);

        $this->get(route('account.index'))->assertSee($order->order_number)->assertSee('OLD-1');
        $this->get(route('account.orders.show', $order))->assertOk()->assertSee('Desk Lamp');

        // Admin ships it: the customer gets an SMS
        $admin = $this->storeUser(['email' => 'admin@test.com']);
        $this->actingAs($admin, 'admin')->patch(route('admin.orders.status', $order), ['status' => 'confirmed']);
        $this->patch(route('admin.orders.status', $order), ['status' => 'shipped']);
        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);
        $this->assertCount(3, $this->sms);
        $this->assertStringContainsString('on the way', $this->sms[2][1]);
    }

    public function test_customers_only_see_their_own_orders(): void
    {
        $this->customer(['phone' => '01800000000']);
        $mine = Order::create([
            'customer_id' => $this->customer()->id, 'order_number' => 'MINE-1', 'customer_name' => 'Karim', 'phone' => '01712345678',
            'address' => 'Mirpur road 1', 'city' => 'Dhaka', 'delivery_zone' => 'inside_dhaka', 'subtotal' => 100, 'total' => 160,
        ]);
        $guestOrder = Order::create([
            'order_number' => 'GUEST-1', 'customer_name' => 'Someone', 'phone' => '01712345678',
            'address' => 'Mirpur road 1', 'city' => 'Dhaka', 'delivery_zone' => 'inside_dhaka', 'subtotal' => 100, 'total' => 160,
        ]);

        $this->login('01800000000');
        $this->get(route('account.orders.show', $mine))->assertNotFound();
        $this->get(route('checkout.complete', $mine))->assertNotFound();

        $this->post(route('account.logout'));
        $this->login();
        $this->get(route('account.orders.show', $mine))->assertOk();
        $this->get(route('checkout.complete', $mine))->assertOk();
        // A guest order with the same phone is not added to the account
        $this->get(route('account.index'))->assertDontSee('GUEST-1');
        $this->get(route('account.orders.show', $guestOrder))->assertNotFound();
    }

    public function test_update_details_and_password(): void
    {
        $customer = $this->customer();
        $this->login();

        $this->put(route('account.update'), ['name' => 'Karim Uddin', 'email' => '', 'current_password' => 'wrong', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertSessionHasErrors('current_password');

        $this->put(route('account.update'), ['name' => 'Karim Uddin', 'email' => 'k@mail.com'])->assertSessionHas('success');
        $this->assertSame('Karim Uddin', $customer->fresh()->name);

        $this->put(route('account.update'), ['name' => 'Karim Uddin', 'current_password' => 'secret123', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertSessionHasNoErrors();
        $this->post(route('account.logout'));
        $this->login(password: 'newpass123');
        $this->assertAuthenticated('customer');
    }

    public function test_customer_logout_keeps_the_shop_admin_logged_in(): void
    {
        $admin = $this->storeUser(['email' => 'admin@test.com']);
        $this->customer();

        $this->actingAs($admin, 'admin');
        $this->login();
        $this->post(route('account.logout'));

        $this->assertGuest('customer');
        $this->get(route('admin.orders.index'))->assertOk();
        $this->assertInstanceOf(User::class, auth('admin')->user());
        $this->assertNotNull(app(CurrentStore::class)->get());
    }
}
