<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Actions\SellerStaff\CreateStaffAction;
use App\Actions\SellerStaff\Data\StaffData;
use App\Enums\DeliveryType;
use App\Enums\RevenueModel;
use App\Enums\SellerEvent;
use App\Enums\SellerEventActor;
use App\Enums\SellerStatus;
use App\Enums\StaffPermission;
use App\Models\SupportTicket;

/** Stores, account history and support tickets in every state. Part of BuildsEveryStatus. */
trait FillsSellerRows
{
    /** Every details key the app records, including the stored columns of a trading-settings change. */
    private const EVENT_META = [
        ['document' => 'GST certificate', 'file' => 'gst.pdf', 'status_before' => 'Verified'],
        ['file' => ['old' => 'old.pdf', 'new' => 'new.pdf'], 'document_status' => ['old' => 'Verified', 'new' => 'Awaiting check']],
        ['delivery_type' => ['old' => 'seller', 'new' => 'pickup'], 'is_open' => ['old' => true, 'new' => false]],
        ['min_order' => ['old' => '99.00', 'new' => '149.00'], 'delivery_fee' => ['old' => null, 'new' => '30.00'], 'prep_minutes' => ['old' => 30, 'new' => 45]],
        ['zone_radius_km' => ['old' => '5.00', 'new' => '8.00'], 'lat' => ['old' => '18.52', 'new' => '18.53'], 'lng' => ['old' => '73.85', 'new' => '73.86']],
        ['rate' => ['old' => 'business type default', 'new' => '10%'], 'flat_fee' => ['old' => null, 'new' => '₹5.00'], 'effective_from' => '16-12-2026'],
        ['bank' => 'State Bank of India', 'ifsc' => 'SBIN0001234'],
        ['type' => 'Adjustment', 'direction' => 'Credit', 'amount' => '₹250.00'],
        ['backfilled' => true, 'business_type' => 'Food'],
        ['gstin' => ['old' => null, 'new' => '27ABCDE1234F1Z5'], 'fssai' => '12345678901234', 'upi_id' => 'shop@sbi'],
    ];

    private function fillSellerRows(): void
    {
        foreach (SellerStatus::cases() as $index => $status) {
            $store = $this->storeIn($status, $this->marketplaceCategory, 'Corner shop '.$index, [
                'delivery_type' => $this->pick(DeliveryType::cases(), $index)->value,
                'revenue_model' => $this->pick(RevenueModel::cases(), $index)->value,
            ]);
            $this->papersFor($store);
        }

        foreach (SellerEvent::cases() as $index => $event) {
            $this->row('seller_account_events', [
                'seller_id' => $this->store->id, 'seller_account_id' => $this->store->seller_account_id, 'event' => $event->value,
                'actor_type' => $this->pick(SellerEventActor::cases(), $index)->value, 'reason' => 'Checked by phone',
                'meta' => json_encode($this->pick(self::EVENT_META, $index)), 'created_at' => now(),
            ], false);
        }

        foreach ([[$this->customer->id, 'customer', null], [$this->owner->id, 'seller', $this->store->id]] as [$userId, $raisedAs, $storeId]) {
            foreach (array_keys(SupportTicket::STATUSES) as $status) {
                $ticket = $this->row('support_tickets', [
                    'reference' => 'ZT-'.$raisedAs.'-'.$status, 'user_id' => $userId, 'raised_as' => $raisedAs, 'seller_id' => $storeId,
                    'subject' => 'Payment question', 'status' => $status,
                ]);
                $this->row('support_ticket_messages', ['support_ticket_id' => $ticket, 'user_id' => $userId, 'body' => 'Please check my payment.']);
            }
        }

        // One staff user of the owner, so the Staff edit screen has a row.
        app(CreateStaffAction::class)->handle($this->store->account()->firstOrFail(), StaffData::fromArray([
            'name' => 'Counter Staff', 'phone' => '9822222299', 'email' => 'counter-staff@zooneone.test',
            'password' => 'password', 'store_ids' => [(int) $this->store->id], 'permissions' => [StaffPermission::Orders->value],
        ]), $this->owner);
    }
}
