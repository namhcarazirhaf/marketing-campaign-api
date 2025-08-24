<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;
use App\Models\User\{User};
use App\Models\Transaction\{Placement};
use App\Models\Master\{MasterTarget, MasterOutlet};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class Visit extends GlobalModel
{

    protected $table = 'visit';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'users_id',
        'outlet_code',
        'target_code',
        'visit_date',
        'visit_time_in',
        'visit_latitude_in',
        'visit_longitude_in',
        'images_visit_in',
        'visit_time_out',
        'visit_longitude_out',
        'visit_latitude_out',
        'images_visit_out',
        'keterangan',
        'activity',
        'pic_outllet',
        'total_visit',
        'status_kehadiran',
        'persentase',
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
    public function target()
    {
        return $this->belongsTo(MasterTarget::class, 'target_code', 'target_code');
    }

    public function outlet()
    {
        return $this->belongsTo(MasterOutlet::class, 'outlet_code', 'outlet_code');
    }

    public function isExists(Request $r)
    {
        $sql = $this->whereRaw("1=1")
            ->where('outlet_code', $r->outlet_code);
        // ->orWhere('plan_code', $r->plan_code);

        return ($sql->count() > 0);
    }

    public function getShowAll()
    {
        $data = $this->selectRaw('visit.id, visit_date, visit.users_id, visit_time_in, images_visit_in AS img_in,visit.outlet_code, MIN(profiles.profile_name) AS profile_name, MIN(profiles.nik) AS nik, keterangan, activity, pic_outlet, visit.target_code, morning_meeting.status_kehadiran')
            ->leftJoin('profiles', 'profiles.users_id', '=', 'visit.users_id')
            ->leftJoin('mst_target', 'mst_target.target_code', '=', 'visit.target_code')
            ->leftJoin('mst_outlet', 'mst_outlet.outlet_code', '=', 'visit.outlet_code')
            ->leftJoin('morning_meeting', 'morning_meeting.status_kehadiran', '=', 'visit.status_kehadiran')
            ->orderBy('visit.visit_date', 'desc')
            ->groupBy('visit.id')
            ->get();
        return $data;
    }

    public function getYesterdayVisit($yesterday, $users_id)
    {
        $data = $this->select('profiles.profile_name', 'visit.visit_time_in',  'visit.visit_date')
            ->join('profiles', 'profiles.users_id', '=', 'visit.users_id')
            ->where('visit.visit_date', $yesterday)
            ->where('visit.users_id', $users_id)
            ->where('visit.deleted_at', null)
            ->orderBy('visit_time_in', 'desc')
            ->limit(1)
            ->get();
        return $data;
    }

    public static function getVisitSummary($dateFrom, $dateTo, $customerCode)
    {
        return DB::table('visit')
            ->select(
                'profiles.nik',
                'profiles.profile_name AS nama',
                'user_coverage.area_coverage',
                'visit.visit_date',
                'visit.visit_time_in',
                'visit.total_visit',
                'visit.target_harian',
                DB::raw('ROUND((visit.total_visit / NULLIF(visit.target_harian, 0)) * 100, 2) AS persentase'),
                'visit.status_kehadiran'
            )
            ->leftJoin('users', 'users.id', '=', 'visit.users_id')
            ->leftJoin('profiles', 'profiles.users_id', '=', 'visit.users_id')
            ->leftJoin('user_coverage', 'user_coverage.users_id', '=', 'visit.users_id')
            ->leftJoin('mst_coverage', 'mst_coverage.coverage_code', '=', 'user_coverage.coverage_code')
            ->whereBetween('visit.visit_date', [$dateFrom, $dateTo])
            ->when($customerCode, function ($query) use ($customerCode) {
                return $query->where('visit.customer_code', $customerCode);
            })
            ->orderBy('visit.visit_date', 'desc')
            ->get();
    }


    public static function getExportVisitSummary(Request $r)
    {
        $dateFrom = $r->input('dateFrom');
        $dateTo = $r->input('dateTo');
        $customerCode = $r->input('customerCode');
    
        return DB::table('visit')
            ->selectRaw(" 
                profiles.nik, 
                profiles.profile_name, 
                visit.users_id, 
                visit.visit_date,
                visit.visit_time_in,
                visit.total_visit,
                visit.keterangan,
                visit.activity,
                visit.pic_outlet,
                visit.images_visit_in,
                mst_outlet.outlet_name,
                mst_target.target_harian,
                CONCAT(visit.persentase, '%') AS persentase, 
                morning_meeting.status_kehadiran,
                mst_customer.customer_code,
                mst_customer.customer_name,
                mst_customer_placement.customer_placement
            ")
            ->leftJoin('users', 'users.id', '=', 'visit.users_id')
            ->leftJoin('placement', 'placement.users_id', '=', 'visit.users_id')
            ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
            ->leftJoin('profiles', 'profiles.users_id', '=', 'visit.users_id')
            ->leftJoin('mst_target', 'mst_target.target_code', '=', 'visit.target_code')
            ->leftJoin('mst_outlet', 'mst_outlet.outlet_code', '=', 'visit.outlet_code')
            ->leftJoin('morning_meeting', function ($join) {
                $join->on('morning_meeting.users_id', '=', 'visit.users_id')
                     ->on('morning_meeting.mm_date', '=', 'visit.visit_date');
            })
            ->leftJoin('user_customer_placement', 'user_customer_placement.users_id', '=', 'visit.users_id')
            ->leftJoin('mst_customer_placement', 'mst_customer_placement.placement_code', '=', 'user_customer_placement.placement_code')
            ->whereBetween('visit.visit_date', [$dateFrom, $dateTo])
            ->where('mst_customer.customer_code', $customerCode)
            ->whereRaw("visit.id = (SELECT MIN(v2.id) FROM visit v2 WHERE v2.users_id = visit.users_id AND v2.visit_date = visit.visit_date)")
            ->orderBy('visit.visit_date', 'ASC')
            ->orderBy('visit.visit_time_in', 'ASC')
            ->get();
    }
    

    public function getVisitByPeriode(Request $r)
    {
        $placement = Placement::where('users_id', $r->users_id)->first();
        $customer = $placement->customer_code;

        $visit = Visit::selectRaw(
            "visit.id,
            visit.visit_date,
            visit.users_id,
            visit.visit_time_in,
            visit.visit_latitude,
            visit.visit_longitude,
            visit.visit_time_out,
            visit.visit_description,
            visit.customer_code,
            MIN(profiles.profile_name) AS profile_name,
            MIN(profiles.nik) AS nik,
            MIN(visit_type.visit_name) AS visit_name"
        )
            ->leftJoin('profiles', 'profiles.users_id', '=', 'visit.users_id')
            ->leftJoin('visit_type', 'visit_type.visit_code', '=', 'visit.visit_code')
            ->whereBetween('visit.visit_date', [$r->start, $r->end])
            ->where('visit.users_id', $r->users_id)
            ->where('visit.customer_code', $customer)
            ->groupBy('visit.id')
            ->orderBy('visit.visit_date', 'asc')
            ->get();

        return $visit;
    }
}
