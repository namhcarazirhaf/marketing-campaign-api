<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class UserPlacement extends GlobalModel
{

    protected $table = 'user_customer_placement';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'users_id',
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

    // public function isExists(Request $r)
    // {
    //     $sql = $this->whereRaw("1=1")
    //         ->where('placement_code', $r->placement_code);
    //     // ->orWhere('departemen_name', $r->departemen_name);

    //     return ($sql->count() > 0);
    // }
}
