<?php

namespace App\Models\Master;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class MasterBpjs extends GlobalModel
{

    protected $table = 'mst_bpjs';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'bpjs_code',
        'bpjs_name',
        'bpjs_jht',
        'bpjs_jkk',
        'bpjs_jkm',
        'bpjst_persen_karyawan',
        'bpjsk_persen_karyawan',
        'bpjsp_persen_karyawan',
        'bpjsp_persen',
        'bpjsk_persen',
        'bpjsp_maks',
        'bpjsk_maks',
        'bpjs_tahun',
        'bpjs_status',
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
