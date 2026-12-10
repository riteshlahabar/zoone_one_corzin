<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Gives every existing store a starting history, all marked
 * meta {backfilled: true}:
 *
 *   - "registered" at sellers.created_at, by the owner;
 *   - "approved" at sellers.approved_at, where set — by status_changed_by
 *     when approval is still the latest decision, otherwise an unnamed admin;
 *   - the current rejected / suspended / inactive decision, from
 *     status_changed_at / status_changed_by / status_reason.
 *
 * Query builder only; runs before any live event can exist.
 */
return new class extends Migration
{
    private const LATEST = [
        'rejected' => 'rejected',
        'suspended' => 'suspended',
        'inactive' => 'deactivated_inactive',
    ];

    public function up(): void
    {
        DB::table('sellers')->orderBy('id')->chunk(200, function ($sellers): void {
            $rows = [];

            foreach ($sellers as $seller) {
                array_push($rows, ...$this->eventsFor($seller));
            }

            if ($rows !== []) {
                DB::table('seller_account_events')->insert($rows);
            }
        });
    }

    public function down(): void
    {
        DB::table('seller_account_events')->where('meta', json_encode(['backfilled' => true]))->delete();
    }

    /** @return list<array<string, mixed>> */
    private function eventsFor(object $seller): array
    {
        $rows = [$this->row($seller->id, 'registered', 'seller', $seller->user_id, null, $seller->created_at)];

        if ($seller->approved_at !== null) {
            $latest = $seller->status === 'approved';
            $rows[] = $this->row(
                $seller->id, 'approved', 'admin',
                $latest ? $seller->status_changed_by : null,
                null, $seller->approved_at,
            );
        }

        $event = self::LATEST[$seller->status] ?? null;

        if ($event !== null && $seller->status_changed_at !== null) {
            $rows[] = $this->row(
                $seller->id, $event,
                $seller->status_changed_by === null ? 'system' : 'admin',
                $seller->status_changed_by,
                $seller->status_reason, $seller->status_changed_at,
            );
        }

        return $rows;
    }

    /** @return array<string, mixed> */
    private function row(int $sellerId, string $event, string $actor, ?int $userId, ?string $reason, mixed $at): array
    {
        return [
            'seller_id' => $sellerId,
            'event' => $event,
            'actor_type' => $actor,
            'actor_user_id' => $userId,
            'reason' => $reason,
            'meta' => json_encode(['backfilled' => true]),
            'created_at' => $at ?? now(),
        ];
    }
};
