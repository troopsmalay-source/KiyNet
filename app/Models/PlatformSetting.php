<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Key/value store for runtime platform configuration (branding, domain, billing
 * defaults). Values are strings; booleans use "1"/"0".
 */
class PlatformSetting extends Model
{
    protected $fillable = ['group', 'key', 'value'];
}