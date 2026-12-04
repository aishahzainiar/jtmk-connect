<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 */
#[Fillable(['parent_id', 'name', 'slug', 'sort_order'])]
class InfoCategory extends Model {}
