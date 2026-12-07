<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            // Owner puts it in a TXT record (_lavirax.theirdomain.com) to prove the domain is theirs
            $table->string('domain_token', 64)->nullable()->after('custom_domain');
            $table->timestamp('domain_checked_at')->nullable()->after('domain_verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(['domain_token', 'domain_checked_at']);
        });
    }
};
