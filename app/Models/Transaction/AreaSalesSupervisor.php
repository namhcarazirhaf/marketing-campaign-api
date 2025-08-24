<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class AreaSalesSupervisor extends GlobalModel
{

    protected $table = 'area_sales_supervisor';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'cabang_code',
        'channel_code',
        'users_id',
        'ass_status',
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
