<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One admin-editable setting; the key is the config key it overrides. */
class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }
}
