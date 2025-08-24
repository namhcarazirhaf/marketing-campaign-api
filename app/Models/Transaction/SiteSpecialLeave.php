<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class SiteSpecialLeave extends GlobalModel
{
    protected $table = 'site_special_leave';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'customer_code',
        'leave_code',
        'duration',
        'created_by',
        'updated_by',
        'deleted_by',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    public function __construct()
    {
        parent::__construct();
    }
}
