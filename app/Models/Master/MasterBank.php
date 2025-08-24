<?php

namespace App\Models\Master;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class MasterBank extends GlobalModel
{

    protected $table = 'mst_bank';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'bi_code',
        'rtgs_code',
        'bank_name',
        'branch_name',
        'bank_city',
        'skn_status',
        'bank_status',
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

    // public function isExists(Request $r)
    // {
    //     $sql = $this->whereRaw("1=1")
    //         ->where('customer_code', $r->customer_code)
    //         ->orWhere('customer_name', $r->customer_name);

    //     return ($sql->count() > 0);
    // }
}
