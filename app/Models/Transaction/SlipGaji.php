<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;
use Crypt;

class SlipGaji extends GlobalModel
{
    use SoftDeletes; 

    protected $table = 'slip_gaji';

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
        'componen_code',
        'klaim_hari',
        'lembur_efektif',
        'slip_nilai',
        'config_status',
        'created_by',
        'updated_by',
        'deleted_by',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $dates = ['deleted_at'];

    public function __construct()
    {
        parent::__construct();
    }

    public static function ifExist($user_id, $bulan, $tahun, $componen_code)
    {
        return self::where('users_id', $user_id)
            ->where('slip_bulan', $bulan)
            ->where('slip_tahun', $tahun)
            ->where('componen_code', $componen_code)
            ->exists();
    }
}
