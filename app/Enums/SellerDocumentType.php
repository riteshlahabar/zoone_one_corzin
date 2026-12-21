<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * The KYC papers a store may be asked for.
 *
 * Four are required of every seller — both sides of Aadhaar, the PAN card
 * and bank proof — because without them ZooneOne cannot identify the
 * business or pay it. The rest are conditional — GST and FSSAI only bind a
 * seller the law already binds — so they are offered, not demanded.
 *
 * The enum exists so "pan_card_front" is spelled once. The admin KYC viewer, the
 * seller upload screen and the approval-status page all read their label here.
 */
enum SellerDocumentType: string
{
    use HasOptions;

    case AadhaarFront = 'aadhaar_front';

    case AadhaarBack = 'aadhaar_back';

    case PanCardFront = 'pan_card_front';

    /** Retired 21-12-2026: never asked for, kept so rows uploaded before still read. */
    case PanCardBack = 'pan_card_back';

    case BankProof = 'bank_proof';

    case GstCertificate = 'gst_certificate';

    case FssaiLicence = 'fssai_licence';

    case ShopPhoto = 'shop_photo';

    public function label(): string
    {
        return match ($this) {
            self::AadhaarFront => 'Aadhaar card — front',
            self::AadhaarBack => 'Aadhaar card — back',
            self::PanCardFront => 'PAN card',
            self::PanCardBack => 'PAN card — back',
            self::BankProof => 'Bank proof',
            self::GstCertificate => 'GST certificate',
            self::FssaiLicence => 'FSSAI licence',
            self::ShopPhoto => 'Shop photograph',
        };
    }

    /** What the seller is told the paper is for, under the document name. */
    public function hint(): string
    {
        return match ($this) {
            self::AadhaarFront => 'Proprietor Aadhaar, the side with the photo.',
            self::AadhaarBack => 'Proprietor Aadhaar, the side with the address.',
            self::PanCardFront => 'The business or proprietor PAN, the side with the name and number.',
            self::PanCardBack => 'The reverse of the same PAN card.',
            self::BankProof => 'Cancelled cheque or passbook first page — this is the account payouts reach.',
            self::GstCertificate => 'Only if the business is GST registered.',
            self::FssaiLicence => 'Required by law if the store sells food.',
            self::ShopPhoto => 'A photo of the shopfront, for the storefront listing.',
        };
    }

    /** Font Awesome solid icon, where there is no photo to show. */
    public function icon(): string
    {
        return match ($this) {
            self::AadhaarFront, self::AadhaarBack => 'fa-id-card',
            self::PanCardFront, self::PanCardBack => 'fa-address-card',
            self::BankProof => 'fa-building-columns',
            self::GstCertificate => 'fa-file-invoice',
            self::FssaiLicence => 'fa-utensils',
            self::ShopPhoto => 'fa-store',
        };
    }

    /** Panel tone of that icon (zooneone-panel.css). */
    public function colour(): string
    {
        return match ($this) {
            self::AadhaarFront, self::AadhaarBack => 'primary',
            self::PanCardFront, self::PanCardBack => 'info',
            self::BankProof, self::FssaiLicence => 'success',
            self::GstCertificate => 'warning',
            self::ShopPhoto => 'pink',
        };
    }

    /** Approval is held up until every required type is uploaded and verified (KycRequirement). */
    public function isRequired(): bool
    {
        return match ($this) {
            self::AadhaarFront, self::AadhaarBack,
            self::PanCardFront, self::BankProof => true,
            default => false,
        };
    }

    /** No longer asked for: not shown to the seller, not accepted, not counted anywhere. */
    public function isRetired(): bool
    {
        return $this === self::PanCardBack;
    }

    /** The Aadhaar back became required on 11-12-2026; stores approved earlier are excused (KycRequirement). */
    public function isBackSide(): bool
    {
        return $this === self::AadhaarBack;
    }

    /** @return list<self> every paper a seller may upload */
    public static function asked(): array
    {
        return array_values(array_filter(self::cases(), fn (self $type) => ! $type->isRetired()));
    }

    /** @return list<self> */
    public static function required(): array
    {
        return array_values(array_filter(self::cases(), fn (self $type) => $type->isRequired()));
    }
}
