<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class SiteConfig extends GlobalModel
{

    protected $table = 'site_config';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'customer_code',
        'config_code',
        'config_status',
        'config_bpjs',
        'bpjs_component',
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
        $sql = $this->where('customer_code', $r->customer_code)->where('config_code', $r->config_code);
        return ($sql->count() > 0);
    }
}
