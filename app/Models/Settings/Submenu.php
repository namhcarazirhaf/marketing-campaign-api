<?php

namespace App\Models\Settings;

use App\Models\GlobalModel;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class Submenu extends GlobalModel
{

    protected $table = 'mst_submenu';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'menu_code',
        'submenu_name',
        'submenu_component',
        'submenu_status',
        'submenu_urutan',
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
    //     $sql = $this->where('customer_code', $r->customer_code);

    //     return ($sql->count() > 0);
    // }
}