<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;

use Request;
use Crypt;

class SiteBpjs extends GlobalModel
{

    protected $table = 'site_bpjs';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'customer_code',
        'bpjs_code',
        'bpjs_status',
        'componen_code',
        'tipe_potongan',
        'bpjs_tanggungan',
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
        $sql = $this->where('customer_code', $r->customer_code)->where('bpjs_code', $r->bpjs_code);
        return ($sql->count() > 0);
    }
}
