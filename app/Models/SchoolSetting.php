<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $key
 * @property string|null $value
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class SchoolSetting extends Model
{
    protected $table = 'school_settings';

    protected $fillable = [
        'key',
        'value',
    ];
}
