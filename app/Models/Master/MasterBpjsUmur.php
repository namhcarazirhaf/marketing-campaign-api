<?php

namespace App\Models\Master;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class MasterBpjsUmur extends GlobalModel
{

    protected $table = 'mst_umur_bpjs_pensiun';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'usia',
        'tahun',
        'usia_status',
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
