<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One plan paid with a plan coupon. created_at is when the use was counted. */
#[Fillable(['subscription_coupon_id', 'seller_subscription_id'])]
class SubscriptionCouponRedemption extends Model {}
