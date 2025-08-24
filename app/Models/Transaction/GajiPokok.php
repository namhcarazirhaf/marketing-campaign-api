<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class GajiPokok extends GlobalModel
{

    protected $table = 'gaji_pokok';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'users_id',
        'customer_code',
        'gapok_nilai',
        'tunjangan_jabatan',
        'tunjangan_khusus',
        'tunjangan_tetap',
        'gapok_tahun',
        'gapok_bulan',
        'gapok_status',
        'gapok_status_bpjs',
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
