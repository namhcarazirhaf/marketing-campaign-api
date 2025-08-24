<?php

namespace App\Models\Master;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class MasterCustomerPlacement extends GlobalModel
{

    protected $table = 'mst_customer_placement';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'placement_code',
        'customer_code',
        'customer_placement',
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
            ->where('placement_code', $r->placement_code);
        // ->orWhere('departemen_name', $r->departemen_name);

        return ($sql->count() > 0);
    }
}
