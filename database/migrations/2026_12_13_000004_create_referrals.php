<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referrers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->unique(); // normalised: 0XXXXXXXXX
            $table->string('code')->unique();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('discount', 10, 2)->default(0)->after('delivery_fee');
            $table->foreignId('referrer_id')->nullable()->after('status')->constrained()->nullOnDelete();
            $table->decimal('referral_reward', 10, 2)->default(0)->after('referrer_id');
            // pending → earned once the order is delivered; void if it is cancelled.
            $table->string('referral_status')->nullable()->after('referral_reward');
        });

        Schema::create('referral_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('momo_number');
            $table->string('momo_network');
            $table->string('momo_name');
            $table->string('status')->default('pending'); // pending → paid | rejected
            $table->string('admin_note')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_withdrawals');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referrer_id');
            $table->dropColumn(['discount', 'referral_reward', 'referral_status']);
        });
        Schema::dropIfExists('referrers');
    }
};
