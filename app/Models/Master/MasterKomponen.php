<?php

namespace App\Models\Master;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class MasterKomponen extends GlobalModel
{

    protected $table = 'mst_komponen';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'komponen_code',
        'komponen_name',
        'komponen_tipe',
        'komponen_status',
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
