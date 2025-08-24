<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;
use Crypt;

class Schedule extends GlobalModel
{
    protected $table = 'schedule';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'users_id',
        'schedule_code',
        'schedule_start_date',
        'schedule_end_date',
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

    public function getShowAll()
    {
        $data = $this->selectRaw('site_schedule.schedule_name, site_schedule.schedule_code, site_schedule.schedule_in, site_schedule.schedule_out, site_schedule.day')
            ->from('site_schedule AS site_schedule')
            ->leftJoin('schedule AS sc', 'site_schedule.schedule_code', '=', 'sc.schedule_code')
            ->where('sc.deleted_at', null)
            ->limit(100)
            ->offset(0)
            ->orderBy('sc.id', 'desc')
            ->get();
        return $data;
    }

    public function getScheduleByUserId(Request $r)
    {
        $data = SiteSchedule::selectRaw('site_schedule.schedule_name, site_schedule.schedule_code, site_schedule.schedule_in, site_schedule.schedule_out, site_schedule.day')
            ->from('site_schedule AS site_schedule')
            // ->leftJoin('mst_schedule AS msc', 'site_schedule.mst_schedule_code', '=', 'msc.mst_schedule_code')
            ->leftJoin('schedule AS sc', 'site_schedule.schedule_code', '=', 'sc.schedule_code')
            ->leftJoin('placement AS p', 'p.users_id', '=', 'sc.users_id')
            ->where('sc.users_id', $r->users_id)
            ->whereRaw("'" . $r->now . "' between schedule_start_date AND schedule_end_date")
            ->where('site_schedule.day', $r->day)
            ->whereRaw('site_schedule.customer_code = p.customer_code')
            ->where('sc.deleted_at', null)
            ->first();

        if (count($data) == 0) {
            // shift
            $data = SiteSchedule::selectRaw('site_schedule.schedule_name, site_schedule.schedule_code, site_schedule.schedule_code, site_schedule.schedule_in, site_schedule.schedule_out, site_schedule.day')
                ->from('site_schedule AS site_schedule')
                // ->leftJoin('mst_schedule AS msc', 'site_schedule.mst_schedule_code', '=', 'msc.mst_schedule_code')
                ->leftJoin('schedule AS sc', 'site_schedule.schedule_code', '=', 'sc.schedule_code')
                ->leftJoin('placement AS p', 'p.users_id', '=', 'sc.users_id')
                ->where('sc.users_id', $r->users_id)
                ->whereRaw("'" . $r->now . "' between schedule_start_date AND schedule_end_date")
                ->whereRaw('site_schedule.customer_code = p.customer_code')
                ->where('sc.deleted_at', null)
                ->first();
        }
        return $data;
    }

    public function getScheduleByCustomer($customer_code)
    {
        $data = Schedule::select('users.id as users_id', 'schedule.id', 'profiles.profile_name', 'schedule.schedule_code', 'schedule.schedule_start_date', 'schedule.schedule_end_date')
            ->selectRaw('MIN(site_schedule.schedule_name) AS schedule_name, MIN(site_schedule.schedule_in) AS schedule_in, MIN(site_schedule.schedule_out) AS schedule_out')
            ->leftJoin('site_schedule AS site_schedule', 'site_schedule.schedule_code', '=', 'schedule.schedule_code')
            ->leftJoin('users', 'users.id', '=', 'schedule.users_id')
            ->leftJoin('profiles', 'users.id', '=', 'profiles.users_id')
            ->leftJoin('placement', 'placement.users_id', '=', 'users.id')
            ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
            ->where('schedule.deleted_at', null)
            ->where('placement.customer_code', $customer_code)
            ->orderBy('schedule.schedule_start_date', 'desc')
            ->groupBy('schedule.id', 'users.id', 'profiles.id')
            ->get();
        return $data;
    }
}
