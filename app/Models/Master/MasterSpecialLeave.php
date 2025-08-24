<?php

namespace App\Models\Master;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class MasterSpecialLeave extends GlobalModel
{

    protected $table = 'mst_special_leave';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'leave_code',
        'leave_name',
        'leave_desc',
        'gender',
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
    //         ->where('absence_code', $r->absence_code);

    //     return ($sql->count() > 0);
    // }
}
