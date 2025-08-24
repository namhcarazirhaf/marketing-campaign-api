<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class Absence extends GlobalModel
{

    protected $table = 'absence';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'absence_code',
        'absence_description',
        'absence_attachment',
        'absence_address',
        'absence_date',
        // 'absence_start_date',
        // 'absence_end_date',
        // 'absence_duration',
        'approval_1',
        'approval_2',
        'absence_latitude',
        'absence_longitude',
        'total_leave',
        'note',
        'users_id',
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

    public function getShowAll($type)
    {
        $data = $this->select('profiles.profile_name', 'profiles.nik', 'msta.absence_name', 'mst_customer.customer_name', 'msta.absence_long_date', 'absence.absence_description', 'absence.absence_attachment', 'absence.absence_date', 'absence.absence_latitude', 'absence.absence_longitude', 'absence.id', 'absence.approval_1', 'absence.approval_2', 'absence.note')
            ->selectRaw('MIN(absence_detail.absence_date) AS absence_start_date, MAX(absence_detail.absence_date) AS absence_end_date')
            ->leftJoin('mst_absence_type AS msta', 'msta.absence_code', '=', 'absence.absence_code')
            ->leftJoin('absence_detail', 'absence_detail.absence_id', '=', 'absence.id')
            ->leftJoin('users', 'users.id', '=', 'absence.users_id')
            ->leftJoin('profiles', 'users.id', '=', 'profiles.users_id')
            ->leftJoin('placement', 'placement.users_id', '=', 'users.id')
            ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
            ->where('msta.absence_type', $type)
            ->where('absence.deleted_at', null)
            ->groupBy('profiles.id', 'msta.id', 'mst_customer.id', 'absence.id')
            ->orderBy('absence.id', 'desc')
            ->get();
        return $data;
    }

    public function getByCustomerCode($customer_code)
    {
        $data = $this->leftJoin('mst_absence_type AS msta', 'msta.absence_code', '=', 'absence.absence_code')
            ->leftJoin('absence_detail', 'absence_detail.absence_id', '=', 'absence.id')
            ->leftJoin('users', 'users.id', '=', 'absence.users_id')
            ->leftJoin('profiles', 'users.id', '=', 'profiles.users_id')
            ->leftJoin('placement', 'placement.users_id', '=', 'users.id')
            ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
            ->select('profiles.profile_name', 'profiles.nik', 'msta.absence_name', 'mst_customer.customer_name', 'msta.absence_long_date', 'absence.absence_description', 'absence.absence_attachment', 'absence.absence_date', 'absence.absence_latitude', 'absence.absence_longitude', 'absence.id', 'absence.approval_1', 'absence.approval_2', 'absence.note')
            ->selectRaw('MIN(absence_detail.absence_date) AS absence_start_date, MAX(absence_detail.absence_date) AS absence_end_date')
            ->where('mst_customer.customer_code', $customer_code)
            ->where('absence.deleted_at', null)
            ->groupBy('profiles.id', 'msta.id', 'mst_customer.id', 'absence.id')
            ->orderBy('absence.id', 'desc')
            ->get();
        return $data;
    }

    public function getByUserId($id)
    {
        $data = $this->leftJoin('mst_absence_type AS msta', 'msta.absence_code', '=', 'absence.absence_code')
            ->leftJoin('absence_detail', 'absence_detail.absence_id', '=', 'absence.id')
            ->leftJoin('users', 'users.id', '=', 'absence.users_id')
            ->leftJoin('profiles', 'users.id', '=', 'profiles.users_id')
            ->leftJoin('placement', 'placement.users_id', '=', 'users.id')
            ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
            ->select('profiles.profile_name', 'profiles.nik', 'msta.absence_name', 'mst_customer.customer_name', 'absence.absence_description', 'absence_detail.absence_date', 'absence.approval_1')
            ->where('absence.deleted_at', null)
            ->where('users.id', $id)
            ->orderBy('absence_detail.absence_date', 'desc')
            ->get();
        return $data;
    }

    public function getAbsenceToday($date, $users_id)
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
