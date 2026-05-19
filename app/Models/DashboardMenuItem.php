<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DashboardMenuItem extends Model
{
    protected $fillable =[
        'label',
        'route_name',
        'url_path',
        'view_name',
        'icon',
        'sort_order',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];
}
