<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\WhatsAppMessage;
use App\Repositories\Contracts\WhatsAppMessageRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Outbox queries. No raw SQL; every value is bound. */
final class WhatsAppMessageRepository implements WhatsAppMessageRepositoryContract
{
    public function queue(array $attributes, string $status = WhatsAppMessage::PENDING, ?string $error = null): void
    {
        $now = IstDate::now();

        WhatsAppMessage::query()->insertOrIgnore([
            'message_type' => (string) $attributes['message_type'],
            'audience' => (string) $attributes['audience'],
            'reference' => $attributes['reference'] ?? null,
            'phone' => $attributes['phone'] ?? null,
            'body' => (string) $attributes['body'],
            'dedupe_key' => (string) $attributes['dedupe_key'],
            'status' => $status,
            'attempts' => 0,
            'queued_at' => $now,
            'available_at' => $now,
            'error' => $error,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function markStale(CarbonInterface $queuedBefore): int
    {
        return WhatsAppMessage::query()
            ->where('status', WhatsAppMessage::PENDING)
            ->where('queued_at', '<', $queuedBefore)
            ->update(['status' => WhatsAppMessage::STALE, 'error' => 'Too old to send', 'updated_at' => IstDate::now()]);
    }

    public function releaseAbandoned(CarbonInterface $claimedBefore): int
    {
        return WhatsAppMessage::query()
            ->where('status', WhatsAppMessage::SENDING)
            ->where('claimed_at', '<', $claimedBefore)
            ->update([
                'status' => WhatsAppMessage::UNKNOWN,
                'error' => 'Sending stopped half way — may have been sent',
                'updated_at' => IstDate::now(),
            ]);
    }

    public function dueIds(int $limit): array
    {
        return WhatsAppMessage::query()
            ->where('status', WhatsAppMessage::PENDING)
            ->where('available_at', '<=', IstDate::now())
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    public function dueIdFor(string $dedupeKey): ?int
    {
        $id = WhatsAppMessage::query()
            ->where('dedupe_key', $dedupeKey)
            ->where('status', WhatsAppMessage::PENDING)
            ->where('available_at', '<=', IstDate::now())
            ->value('id');

        return $id === null ? null : (int) $id;
    }

    public function claim(int $id, string $token): ?WhatsAppMessage
    {
        $now = IstDate::now();

        $taken = WhatsAppMessage::query()
            ->whereKey($id)
            ->where('status', WhatsAppMessage::PENDING)
            ->where('available_at', '<=', $now)
            ->increment('attempts', 1, [
                'status' => WhatsAppMessage::SENDING,
                'claim_token' => $token,
                'claimed_at' => $now,
                'updated_at' => $now,
            ]);

        if ($taken !== 1) {
            return null;
        }

        return WhatsAppMessage::query()->whereKey($id)->where('claim_token', $token)->first();
    }

    public function finish(WhatsAppMessage $row, string $status, ?string $error = null): void
    {
        WhatsAppMessage::query()
            ->whereKey($row->id)
            ->where('claim_token', $row->claim_token)
            ->update([
                'status' => $status,
                'error' => $error,
                'sent_at' => $status === WhatsAppMessage::SENT ? IstDate::now() : null,
                'updated_at' => IstDate::now(),
            ]);
    }

    public function retryLater(WhatsAppMessage $row, CarbonInterface $availableAt, string $error): void
    {
        WhatsAppMessage::query()
            ->whereKey($row->id)
            ->where('claim_token', $row->claim_token)
            ->update([
                'status' => WhatsAppMessage::PENDING,
                'available_at' => $availableAt,
                'claim_token' => null,
                'claimed_at' => null,
                'error' => $error,
                'updated_at' => IstDate::now(),
            ]);
    }

    public function requeue(int $id): bool
    {
        $now = IstDate::now();

        return WhatsAppMessage::query()
            ->whereKey($id)
            ->whereNotNull('phone')
            ->whereIn('status', [WhatsAppMessage::FAILED, WhatsAppMessage::UNKNOWN, WhatsAppMessage::STALE])
            ->update([
                'status' => WhatsAppMessage::PENDING,
                'attempts' => 0,
                'queued_at' => $now,
                'available_at' => $now,
                'claim_token' => null,
                'claimed_at' => null,
                'error' => null,
                'updated_at' => $now,
            ]) === 1;
    }

    public function paginateLog(int $perPage, string $status = ''): LengthAwarePaginator
    {
        return WhatsAppMessage::query()
            ->select(['id', 'message_type', 'audience', 'reference', 'phone', 'status', 'attempts', 'error', 'queued_at', 'sent_at'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate($perPage, pageName: 'logPage');
    }
}
