<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Status extends Model
{
    protected $table = 'statuses';
    protected $fillable =[
        "status_id", "status_name", "status_badge"
    ];
}
