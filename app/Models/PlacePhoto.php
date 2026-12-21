<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One more photo of a nearby place. The main photo stays places.image_path. */
#[Fillable(['place_id', 'path'])]
class PlacePhoto extends Model {}
