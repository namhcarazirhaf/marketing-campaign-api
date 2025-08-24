<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class Position extends GlobalModel
{

    protected $table = 'position';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'position_code',
        'departemen_code',
        'position_name',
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
}
