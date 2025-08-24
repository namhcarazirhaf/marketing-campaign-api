<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class SlipGajiFinal extends GlobalModel
{

    protected $table = 'slip_gaji_final';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'customer_code',
        'users_id',
        'slip_bulan',
        'slip_tahun',
        'config_code',
        'config_tipe',
        'slip_nilai',
        'slip_status',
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
