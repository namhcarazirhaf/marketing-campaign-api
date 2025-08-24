<?php

namespace App\Models\Master;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class MasterBrand extends GlobalModel
{

    protected $table = 'mst_brand';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'brand_name',
        'filename_img',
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
