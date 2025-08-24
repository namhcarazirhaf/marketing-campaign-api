<?php

namespace App\Models\Master;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class MasterArea extends GlobalModel
{

    protected $table = 'mst_area';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'area_code',
        'nama_area',
        'area_status',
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
