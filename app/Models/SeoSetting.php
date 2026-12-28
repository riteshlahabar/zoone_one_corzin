<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** The single row behind Admin → SEO Settings. Used by the home page only. */
#[Fillable(['title', 'description', 'keywords'])]
class SeoSetting extends Model {}
