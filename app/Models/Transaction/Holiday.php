<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class Holiday extends GlobalModel
{

    protected $table = 'holiday';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'holiday_date',
        'holiday_name',
        'holiday_national',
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
            ->where('holiday_date', $r->holiday_date);

        return ($sql->count() > 0);
    }

    public function getHolidayBetweenDate($r)
    {
        $data = $this->where('deleted_at', null)
            ->whereBetween('holiday_date', [$r->start, $r->end])
            ->orderBy('holiday_date', 'ASC')
            ->get();
        return $data;
    }
}
