<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Enums\SellerDocumentType;
use App\Enums\UserRole;
use App\Models\Seller;
use App\Models\SellerDocument;
use App\Models\User;

/** A second store with one KYC paper of its own, for the IDOR cases. Needs BuildsASellerStore. */
trait BuildsARivalKycDocument
{
    private function buildRivalDocument(): SellerDocument
    {
        $rivalOwner = User::query()->create([
            'name' => 'Rival Seller',
            'email' => 'smoke-kyc-rival@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Seller,
            'is_active' => true,
        ]);

        $rival = Seller::query()->create([
            'user_id' => $rivalOwner->id,
            'super_category_id' => $this->vertical->id,
            'store_name' => 'Rival Kitchen',
            'slug' => 'rival-kitchen',
            'phone' => '9900110033',
            'address_line' => '2 Test Road',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411001',
            'lat' => '18.5204303',
            'lng' => '73.8567437',
            'zone_radius_km' => '5.00',
            'delivery_type' => $this->store->delivery_type->value,
        ]);

        return SellerDocument::query()->create([
            'seller_id' => $rival->id,
            'type' => SellerDocumentType::PanCardFront->value,
            'original_name' => 'rival-pan.pdf',
            'path' => "seller-documents/{$rival->id}/rival.pdf",
            'mime' => 'application/pdf',
            'size_bytes' => 1024,
        ]);
    }
}
