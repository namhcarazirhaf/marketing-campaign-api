<?php

namespace App\Models\Master;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class MasterCampaign extends GlobalModel
{

    protected $table = 'mst_campaign';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'campaign_tipe',
        'campaign_code',
        'campaign_name',
        'campaign_description',
        'campaign_img',
        'campaign_brand',
        'campaign_store',
        'campaign_status',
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
