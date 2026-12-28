<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveBalance extends Model
{
    protected $fillable = ['teacher_id', 'staff_member_id', 'year', 'entitlement_days'];
}
