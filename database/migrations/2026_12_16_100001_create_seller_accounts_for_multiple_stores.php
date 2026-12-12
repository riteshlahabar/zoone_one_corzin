<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Multiple stores, Option A (approved 12-12-2026).
 *
 * Every existing `sellers` row stays what it is — a store, with the same id,
 * so listings, carts, orders, bookings, reviews, coupons, ledger, payouts and
 * subscriptions keep pointing at it. What is common to the person behind the
 * stores moves to one `seller_accounts` row per user: the KYC documents, the
 * bank account, the GSTIN, the KYC back-side waiver and the account's approval
 * status. Nothing is deleted: each moved value is copied to the account first
 * and down() copies it back.
 *
 * Also: `sellers.is_published` (stores live today start published, answer 1),
 * `seller_categories` for a store's further marketplace categories (#45), and
 * the admin's minimum listings to publish in `business_settings` (answer 3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained();
            $table->string('gstin', 15)->nullable();
            $table->boolean('kyc_back_sides_waived')->default(false);
            $table->string('status', 16)->default('pending')->index();
            $table->text('status_reason')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->foreignId('status_changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('sellers', function (Blueprint $table): void {
            $table->foreignId('seller_account_id')->nullable()->after('user_id')->constrained();
            $table->boolean('is_published')->default(false)->after('status');
        });

        // One account per user, from that user's oldest store.
        foreach (DB::table('sellers')->orderBy('id')->get() as $store) {
            $accountId = DB::table('seller_accounts')->where('user_id', $store->user_id)->value('id');

            if ($accountId === null) {
                $accountId = DB::table('seller_accounts')->insertGetId([
                    'user_id' => $store->user_id,
                    'gstin' => $store->gstin,
                    'kyc_back_sides_waived' => (bool) $store->kyc_back_sides_waived,
                    // A store that was ever approved proves the account's KYC was.
                    'status' => in_array($store->status, ['approved', 'suspended', 'inactive'], true) ? 'approved' : $store->status,
                    'status_reason' => $store->status === 'rejected' ? $store->status_reason : null,
                    'approved_at' => $store->approved_at,
                    'status_changed_at' => $store->status_changed_at,
                    'created_at' => $store->created_at,
                    'updated_at' => now(),
                ]);
            }

            DB::table('sellers')->where('id', $store->id)->update([
                'seller_account_id' => $accountId,
                // Answer 1: what customers can see today stays visible.
                'is_published' => $store->status === 'approved',
            ]);
        }

        // KYC documents and the bank account belong to the account.
        foreach (['seller_documents', 'seller_bank_accounts'] as $table) {
            Schema::table($table, function (Blueprint $t): void {
                $t->foreignId('seller_account_id')->nullable()->after('id')->constrained();
            });
            DB::statement("UPDATE {$table} SET seller_account_id = (SELECT seller_account_id FROM sellers WHERE sellers.id = {$table}.seller_id)");
        }

        Schema::table('seller_documents', function (Blueprint $t): void {
            $t->dropForeign(['seller_id']);
            $t->dropIndex(['seller_id', 'type']);
            $t->dropColumn('seller_id');
            $t->index(['seller_account_id', 'type']);
        });
        Schema::table('seller_bank_accounts', function (Blueprint $t): void {
            $t->dropForeign(['seller_id']);
            $t->dropUnique(['seller_id']);
            $t->dropColumn('seller_id');
            $t->unique('seller_account_id');
        });
        Schema::table('sellers', function (Blueprint $t): void {
            $t->dropColumn(['gstin', 'kyc_back_sides_waived']);
        });

        Schema::create('seller_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained();
            $table->unique(['seller_id', 'category_id']);
        });

        Schema::table('business_settings', function (Blueprint $table): void {
            $table->unsignedSmallInteger('min_listings_to_publish')->default(5);
        });
    }

    public function down(): void
    {
        Schema::table('business_settings', fn (Blueprint $t) => $t->dropColumn('min_listings_to_publish'));
        Schema::dropIfExists('seller_categories');

        Schema::table('sellers', function (Blueprint $t): void {
            $t->string('gstin', 15)->nullable();
            $t->boolean('kyc_back_sides_waived')->default(false);
        });
        DB::statement('UPDATE sellers SET gstin = (SELECT gstin FROM seller_accounts WHERE seller_accounts.id = sellers.seller_account_id),
            kyc_back_sides_waived = (SELECT kyc_back_sides_waived FROM seller_accounts WHERE seller_accounts.id = sellers.seller_account_id)');

        // Back to the account's oldest store.
        foreach (['seller_documents', 'seller_bank_accounts'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->foreignId('seller_id')->nullable()->after('id'));
            DB::statement("UPDATE {$table} SET seller_id = (SELECT MIN(id) FROM sellers WHERE sellers.seller_account_id = {$table}.seller_account_id)");
        }
        Schema::table('seller_documents', function (Blueprint $t): void {
            $t->dropForeign(['seller_account_id']);
            $t->dropIndex(['seller_account_id', 'type']);
            $t->dropColumn('seller_account_id');
            $t->foreign('seller_id')->references('id')->on('sellers');
            $t->index(['seller_id', 'type']);
        });
        Schema::table('seller_bank_accounts', function (Blueprint $t): void {
            $t->dropForeign(['seller_account_id']);
            $t->dropUnique(['seller_account_id']);
            $t->dropColumn('seller_account_id');
            $t->foreign('seller_id')->references('id')->on('sellers');
            $t->unique('seller_id');
        });

        Schema::table('sellers', function (Blueprint $t): void {
            $t->dropForeign(['seller_account_id']);
            $t->dropColumn(['seller_account_id', 'is_published']);
        });
        Schema::dropIfExists('seller_accounts');
    }
};
