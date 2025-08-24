<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;
use App\Models\User\{User};
use App\Models\Transaction\{Placement};
use App\Models\Master\{MasterTarget, MasterOutlet};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class MorningMeeting extends GlobalModel
{

    // protected $table = 'visit';
    protected $table = 'morning_meeting';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'users_id',
        'mm_date',
        'mm_time_in',
        'mm_latitude_in',
        'mm_longitude_in',
        'images_in',
        'mm_time_out',
        'mm_longitude_out',
        'mm_latitude_out',
        'images_out',
        'status_kehadiran',
        // 'keterangan',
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
    public function getShowAll()
    {
        $data = $this->selectRaw('morning_meeting.id, mm_date, morning_meeting.users_id, mm_time_in, mm_latitude_in,mm_longitude_in, images_in AS img_in, MIN(profiles.profile_name) AS profile_name, MIN(profiles.nik) AS nik, morning_meeting.status_kehadiran ')
            ->leftJoin('profiles', 'profiles.users_id', '=', 'morning_meeting.users_id')
            ->orderBy('morning_meeting.mm_date', 'desc')
            ->groupBy('morning_meeting.id')
            ->get();
        return $data;
    }

    public function getByUserId($id)
    {
        $data = $this->leftJoin('users', 'users.id', '=', 'morning_meeting.users_id')
            ->leftJoin('profiles', 'users.id', '=', 'profiles.users_id')
            ->leftJoin('placement', 'placement.users_id', '=', 'users.id')
            ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
            ->select('profiles.profile_name, profiles.nik, mm_date, mst_customer.customer_name, mm_time_in, mm_latitude_in, mm_longitude_in, images_in')
            ->where('morning_meeting.deleted_at', null)
            ->where('users.id', $id)
            ->orderBy('morning_meeting.mm_date', 'desc')
            ->get();
        return $data;
    }

    public function getMeetingToday($date, $users_id)
    {
        $data = $this->select('profiles.profile_name', 'mst_absence_type.absence_name', 'absence.*')
            ->join('profiles', 'profiles.users_id', '=', 'absence.users_id')
            ->join('mst_absence_type', 'mst_absence_type.absence_code', '=', 'absence.absence_code')
            ->where('absence.absence_date', $date)
            ->where('approval_1', 1)
            ->where('absence.users_id', $users_id)
            ->orderBy('absence.id', 'desc')
            ->get();
        return $data;
    }
}
