<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class Tunjangan extends GlobalModel
{

    protected $table = 'tunjangan';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'tunjangan_code',
        'departemen_code',
        'uang_makan',
        'uang_transport',
        'tipe_tunjangan',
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
            ->where('tunjangan_code', $r->tunjangan_code);
        // ->orWhere('departemen_name', $r->departemen_name);

        return ($sql->count() > 0);
    }
}
