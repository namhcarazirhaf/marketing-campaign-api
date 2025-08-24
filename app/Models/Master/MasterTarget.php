<?php

namespace App\Models\Master;

use App\Models\GlobalModel;

use Illuminate\Http\Request;
use Crypt;

class MasterTarget extends GlobalModel
{

    protected $table = 'mst_target';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'target_code',
        'target_harian',
        'tahun',
        'status',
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
        $sql = $this->whereRaw("1=1")
            ->where('target_code', $r->target_code);

        return ($sql->count() > 0);
    }
}
