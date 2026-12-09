<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * The KYC papers a store may be asked for.
 *
 * Three are required of every seller, because without them ZooneOne cannot
 * identify the business or pay it. The rest are conditional — GST and FSSAI
 * only bind a seller the law already binds — so they are offered, not demanded.
 *
 * The enum exists so "pan_card" is spelled once. The admin KYC viewer, the
 * seller upload screen and the approval-status page all read their label here.
 */
enum SellerDocumentType: string
{
    use HasOptions;

    case PanCard = 'pan_card';

    case Aadhaar = 'aadhaar';

    case BankProof = 'bank_proof';

    case GstCertificate = 'gst_certificate';

    case FssaiLicence = 'fssai_licence';

    case ShopPhoto = 'shop_photo';

    public function label(): string
    {
        return match ($this) {
            self::PanCard => 'PAN card',
            self::Aadhaar => 'Aadhaar',
            self::BankProof => 'Bank proof',
            self::GstCertificate => 'GST certificate',
            self::FssaiLicence => 'FSSAI licence',
            self::ShopPhoto => 'Shop photograph',
        };
    }

    /** What the seller is told the paper is for, under the select box. */
    public function hint(): string
    {
        return match ($this) {
            self::PanCard => 'The business or proprietor PAN.',
            self::Aadhaar => 'Proprietor Aadhaar, front and back in one file.',
            self::BankProof => 'Cancelled cheque or passbook first page — this is the account payouts reach.',
            self::GstCertificate => 'Only if the business is GST registered.',
            self::FssaiLicence => 'Required by law if the store sells food.',
            self::ShopPhoto => 'A photo of the shopfront, for the storefront listing.',
        };
    }

    /** Approval is held up until every required type is uploaded and verified (KycRequirement). */
    public function isRequired(): bool
    {
        return match ($this) {
            self::PanCard, self::Aadhaar, self::BankProof => true,
            default => false,
        };
    }

    /** @return list<self> */
    public static function required(): array
    {
        return array_values(array_filter(self::cases(), fn (self $type) => $type->isRequired()));
    }
}
