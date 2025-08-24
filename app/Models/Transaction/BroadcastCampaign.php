<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class BroadcastCampaign extends GlobalModel
{

    protected $table = 'campaign_broadcast';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        
        'id',
        'broadcast_code',
        'campaign_code',
        'cabang_code',
        'start_periode',
        'end_periode',
        'channel_code',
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
    //     $sql = $this->where('customer_code', $r->customer_code)->where('bpjs_code', $r->bpjs_code);
    //     return ($sql->count() > 0);
    // }
}
