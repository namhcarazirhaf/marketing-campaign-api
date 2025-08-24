<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class SiteComponen extends GlobalModel
{

    protected $table = 'site_componen';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'customer_code',
        'componen_code',
        'componen_status',
        'componen_order',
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

    public function isExists(Request $r)
    {
        $sql = $this->where('customer_code', $r->customer_code)->where('componen_code', $r->componen_code);
        return ($sql->count() > 0);
    }
}
