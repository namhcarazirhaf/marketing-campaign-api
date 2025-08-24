<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class SiteSchedule extends GlobalModel
{
    protected $table = 'site_schedule';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'customer_code',
        'schedule_name',
        'schedule_code',
        'schedule_in',
        'schedule_out',
        'day',
        'weekday',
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
        $sql = $this->where('users_id', $r->users_id);

        return ($sql->count() > 0);
    }

    public function getYesterdaySchedule($yesterday, $placement, $users_id)
    {
        $data = $this->selectRaw('site_schedule.schedule_name, site_schedule.schedule_code, site_schedule.schedule_in, site_schedule.schedule_out, site_schedule.day')
            ->from('site_schedule')
            ->leftJoin('schedule AS sc', 'site_schedule.schedule_code', '=', 'sc.schedule_code')
            // ->leftJoin('attendance as atd', 'atd.workhour_code', '=', 'site_schedule.schedule_code')
            ->where('sc.users_id', $users_id)
            ->whereRaw("'" . $yesterday . "' between schedule_start_date AND schedule_end_date")
            ->where('site_schedule.customer_code', $placement->customer_code)
            ->where('site_schedule.day', date('l', strtotime($yesterday)))
            ->first();
        return $data;
    }

    public function getTodaySchedule($date, $placement, $users_id)
    {
        $data = $this->selectRaw('site_schedule.schedule_name, site_schedule.schedule_code, site_schedule.schedule_in, site_schedule.schedule_out, site_schedule.day')
            ->from('site_schedule')
            ->leftJoin('schedule AS sc', 'site_schedule.schedule_code', '=', 'sc.schedule_code')
            // ->leftJoin('attendance as atd', 'atd.workhour_code', '=', 'site_schedule.schedule_code')
            ->where('sc.users_id', $users_id)
            ->whereRaw("'" . $date . "' between schedule_start_date AND schedule_end_date")
            ->where('site_schedule.customer_code', $placement->customer_code)
            ->where('site_schedule.day', date('l', strtotime($date)))
            ->first();
        return $data;
    }

    // public function getYesterdayScheduleByAttendee($yesterday, $placement, $users_id)
    // {
    //     $data = $this->selectRaw('site_schedule.schedule_name, site_schedule.schedule_code, site_schedule.schedule_in, site_schedule.schedule_out, site_schedule.day')
    //         ->from('site_schedule')
    //         ->leftJoin('schedule AS sc', 'site_schedule.schedule_code', '=', 'sc.schedule_code')
    //         ->leftJoin('attendance as atd', 'atd.workhour_code', '=', 'site_schedule.schedule_code')
    //         ->where('atd.users_id', $users_id)
    //         ->whereRaw("'" . $yesterday . "' between schedule_start_date AND schedule_end_date")
    //         ->where('site_schedule.customer_code', $placement->customer_code)
    //         ->where('site_schedule.day', date('l', strtotime($yesterday)))
    //         ->first();
    //     return $data;
    // }

    // public function getTodayScheduleByAttendee($date, $placement, $users_id)
    // {
    //     $data = $this->selectRaw('site_schedule.schedule_name, site_schedule.schedule_code, site_schedule.schedule_in, site_schedule.schedule_out, site_schedule.day')
    //         ->from('site_schedule')
    //         ->leftJoin('schedule AS sc', 'site_schedule.schedule_code', '=', 'sc.schedule_code')
    //         ->leftJoin('attendance as atd', 'atd.workhour_code', '=', 'site_schedule.schedule_code')
    //         ->where('atd.users_id', $users_id)
    //         ->whereRaw("'" . $date . "' between schedule_start_date AND schedule_end_date")
    //         ->where('site_schedule.customer_code', $placement->customer_code)
    //         ->where('site_schedule.day', date('l', strtotime($date)))
    //         ->first();
    //     return $data;
    // }

    public function getSiteScheduleByCustomer($customer_code)
    {
        $data = SiteSchedule::leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'site_schedule.customer_code')
            ->select('site_schedule.id', 'mst_customer.customer_name', 'site_schedule.schedule_name', 'site_schedule.schedule_code', 'site_schedule.schedule_in', 'site_schedule.schedule_out', 'site_schedule.day', 'site_schedule.weekday')
            ->where('site_schedule.deleted_at', null)
            ->where('site_schedule.customer_code', $customer_code)
            ->orderBy('site_schedule.id', 'desc')
            // ->groupBy('site_schedule.schedule_name', 'mst_customer.id')
            ->get();
        return $data;
    }
}