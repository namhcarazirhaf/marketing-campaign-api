<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;

use Crypt;

class SessionLog extends GlobalModel
{

    protected $table = 'session_log';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'users_id',
        'log',
        'time',
        'date',
        'device',
        'created_by',
        'updated_by',
        'deleted_by',
        'verified_at',
        'updated_at',
        'deleted_at',
    ];

    public function __construct()
    {
        parent::__construct();
    }

}