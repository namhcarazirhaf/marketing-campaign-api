<?php

namespace App\Models\Master;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class MasterComponen extends GlobalModel
{

    protected $table = 'mst_componen';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'componen_code',
        'componen_name',
        'componen_tipe',
        'componen_input',
        'tipe_input',
        'tagihan_potongan',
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
        $sql = $this->where('componen_code', $r->componen_code);

        return ($sql->count() > 0);
    }
}
