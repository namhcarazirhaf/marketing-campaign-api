<?php

namespace App\Models\Master;

use App\Models\GlobalModel;
use App\Models\User\{User};
use App\Models\Transaction\{Placement};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class MasterOutlet extends GlobalModel
{

    // protected $table = 'visit';
    protected $table = 'mst_outlet';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'outlet_code',
        'outlet_name',
        'outlet_address',
        'outlet_owner',
        'outlet_phone',
        'placement_code',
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
            ->where('outlet_code', $r->outlet_code);
        return ($sql->count() > 0);
    }
}