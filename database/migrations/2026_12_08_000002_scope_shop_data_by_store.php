<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Single shop → multi-store.
 *  - admins become users, owners of the first store
 *  - every shop table gets store_id; existing rows go to the first store
 *  - slugs, order numbers and cart tokens become unique per store, not platform-wide
 */
return new class extends Migration
{
    /** table => [old unique column, new composite unique columns] */
    private const TABLES = [
        'categories' => ['slug'],
        'products' => ['slug'],
        'banners' => null,
        'orders' => ['order_number'],
        'stock_logs' => null,
        'newsletter_subscribers' => ['email'],
        'carts' => ['token'],
    ];

    public function up(): void
    {
        $now = now();
        $storeId = $this->firstStore($now);
        $userIds = $this->moveAdminsToUsers($storeId, $now);

        foreach (self::TABLES as $table => $unique) {
            Schema::table($table, fn (Blueprint $t) => $t->unsignedBigInteger('store_id')->nullable()->after('id'));

            if ($storeId) {
                DB::table($table)->update(['store_id' => $storeId]);
            }

            Schema::table($table, function (Blueprint $t) use ($unique) {
                $t->unsignedBigInteger('store_id')->nullable(false)->change();
                if ($unique) {
                    $t->dropUnique([$unique[0]]);
                    $t->unique(['store_id', $unique[0]]);
                }
                $t->foreign('store_id')->references('id')->on('stores')->cascadeOnDelete();
            });
        }

        // Stock change "by" now points to users
        Schema::table('stock_logs', fn (Blueprint $t) => $t->foreignId('user_id')->nullable()->after('product_id')->constrained()->nullOnDelete());
        foreach ($userIds as $adminId => $userId) {
            DB::table('stock_logs')->where('admin_id', $adminId)->update(['user_id' => $userId]);
        }
        Schema::table('stock_logs', function (Blueprint $t) {
            $t->dropForeign(['admin_id']);
            $t->dropColumn('admin_id');
        });

        $this->moveNotifications($userIds, $storeId);

        Schema::drop('admins');
    }

    public function down(): void
    {
        throw new RuntimeException('Multi-store data cannot be merged back into one shop. Use migrate:fresh instead.');
    }

    /** Existing shop data (if any) becomes the first store */
    private function firstStore($now): ?int
    {
        $hasData = DB::table('admins')->exists() || DB::table('products')->exists() || DB::table('orders')->exists();
        if (! $hasData) {
            return null;
        }

        $shop = config('shop');

        return DB::table('stores')->insertGetId([
            'name' => 'My Ecom',
            'subdomain' => 'myecom',
            'status' => 'trial',
            'trial_ends_at' => $now->copy()->addDays(14),
            'settings' => json_encode([
                'phone' => $shop['contact']['phone'] ?? null,
                'email' => $shop['contact']['email'] ?? null,
                'address' => $shop['contact']['address'] ?? null,
                'delivery_inside_dhaka' => $shop['delivery_charge']['inside_dhaka'] ?? 60,
                'delivery_outside_dhaka' => $shop['delivery_charge']['outside_dhaka'] ?? 120,
                'facebook' => $shop['social']['facebook'] ?? null,
                'instagram' => $shop['social']['instagram'] ?? null,
                'youtube' => $shop['social']['youtube'] ?? null,
            ]),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /** @return array<int, int> admin id => user id */
    private function moveAdminsToUsers(?int $storeId, $now): array
    {
        $map = [];

        foreach (DB::table('admins')->orderBy('id')->get() as $admin) {
            $userId = DB::table('users')->where('email', $admin->email)->value('id') ?? DB::table('users')->insertGetId([
                'name' => $admin->name,
                'email' => $admin->email,
                'password' => $admin->password, // already hashed
                'remember_token' => $admin->remember_token,
                'created_at' => $admin->created_at ?? $now,
                'updated_at' => $now,
            ]);
            $map[$admin->id] = $userId;

            if ($storeId) {
                DB::table('store_user')->insertOrIgnore([
                    'store_id' => $storeId, 'user_id' => $userId, 'role' => 'owner',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        return $map;
    }

    /** Bell notifications move to the new user and remember which store they belong to */
    private function moveNotifications(array $userIds, ?int $storeId): void
    {
        DB::table('notifications')->where('notifiable_type', 'App\Models\Admin')->orderBy('created_at')->get()
            ->each(function ($row) use ($userIds, $storeId) {
                $data = json_decode($row->data, true) ?: [];
                $data['store_id'] = $storeId;

                DB::table('notifications')->where('id', $row->id)->update([
                    'notifiable_type' => 'App\Models\User',
                    'notifiable_id' => $userIds[$row->notifiable_id] ?? $row->notifiable_id,
                    'data' => json_encode($data),
                ]);
            });
    }
};
