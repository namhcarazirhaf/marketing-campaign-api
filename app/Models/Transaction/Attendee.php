<?php

namespace App\Models\Transaction;

use App\Models\GlobalModel;
use App\Models\User\{User};
use App\Models\Transaction\{Placement};

use Illuminate\Http\Request;;
use Crypt;
use Illuminate\Support\Facades\DB;

class Attendee extends GlobalModel
{

    // protected $table = 'attendee';
    protected $table = 'attendance';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'attendee_date',
        'attendee_time_in',
        'attendee_longitude_in',
        'attendee_latitude_in',
        'images_in',
        'attendee_time_out',
        'attendee_longitude_out',
        'attendee_latitude_out',
        'images_out',
        'workhour_code',
        'absence_ref',
        'absence_ref_desc',
        'day',
        'users_id',
        'customer_code',
        'departemen_code',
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
        $data = $this->selectRaw('attendance.id, attendee_date, attendance.users_id, attendee_time_in, attendee_latitude_in, attendee_longitude_in, images_in AS img_in, attendee_time_out, attendee_latitude_out, attendee_longitude_out, images_out AS img_out, MIN(site_schedule.schedule_name) AS schedule_name, MIN(site_schedule.schedule_in) AS schedule_in, MIN(site_schedule.schedule_out) AS schedule_out, MIN(profiles.profile_name) AS profile_name, MIN(profiles.nik) AS nik, (MIN(attendance.attendee_time_in) - MIN(site_schedule.schedule_in)) AS late_duration')
            ->leftJoin('profiles', 'profiles.users_id', '=', 'attendance.users_id')
            ->leftJoin('site_schedule', 'site_schedule.schedule_code', '=', 'attendance.workhour_code')
            ->orderBy('attendance.attendee_date', 'desc')
            ->groupBy('attendance.id')
            ->get();
        return $data;
    }

    public function getYesterdayAttendance($yesterday, $users_id)
    {
        $data = $this->select('profiles.profile_name', 'attendance.attendee_time_in', 'attendance.attendee_latitude_in', 'attendance.attendee_longitude_in', 'attendance.attendee_time_out', 'attendance.attendee_latitude_out', 'attendance.attendee_longitude_out', 'attendance.attendee_date', 'attendance.workhour_code')
            ->join('profiles', 'profiles.users_id', '=', 'attendance.users_id')
            ->where('attendance.attendee_date', $yesterday)
            ->where('attendance.users_id', $users_id)
            ->where('attendance.deleted_at', null)
            ->orderBy('attendee_time_in', 'desc')
            ->limit(1)
            ->get();
        return $data;
    }

    public function getTodayAttendance($date, $users_id)
    {
        $data = $this->select('profiles.profile_name', 'attendance.attendee_time_in', 'attendance.attendee_latitude_in', 'attendance.attendee_longitude_in', 'attendance.attendee_time_out', 'attendance.attendee_latitude_out', 'attendance.attendee_longitude_out', 'attendance.attendee_date', 'attendance.workhour_code')
            ->join('profiles', 'profiles.users_id', '=', 'attendance.users_id')
            ->where('attendance.attendee_date', $date)
            ->where('attendance.users_id', $users_id)
            ->where('attendance.deleted_at', null)
            ->orderBy('attendee_time_in', 'desc')
            ->limit(1)
            ->get();
        if (count($data) == 0) {
            // if office or shift 1 schedule overtime untill next day, they can absen out untill 03:00:00
            $maxHours = '03:00:00';
            $now = date('H:i:s');
            if ($now <= $maxHours) {
                $data = $this->getYesterdayAttendance(date('Y-m-d', strtotime('-1 Day')), $users_id);
            }
        }
        return $data;
    }

    public function getRekapByDate(Request $r)
    {
        if ($r->users_id != '') {
            $data = $this->selectRaw('attendance.id, attendee_date, attendance.users_id, attendee_time_in, attendee_latitude_in, attendee_longitude_in, images_in AS img_in, attendee_time_out, attendee_latitude_out, attendee_longitude_out, images_out AS img_out, MIN(site_schedule.schedule_name) AS schedule_name, site_schedule.schedule_in, site_schedule.schedule_out, MIN(profiles.profile_name) AS profile_name, MIN(profiles.nik) AS nik, MIN(attendance.attendee_time_in - site_schedule.schedule_in) AS late_duration, attendance.absence_ref_desc')
                ->leftJoin('profiles', 'profiles.users_id', '=', 'attendance.users_id')
                ->leftJoin('site_schedule', 'site_schedule.schedule_code', '=', 'attendance.workhour_code')
                ->whereBetween('attendee_date', [$r->from, $r->to])
                ->where('attendance.users_id', $r->users_id)
                ->whereRaw('site_schedule.schedule_code = attendance.workhour_code')
                ->whereRaw('site_schedule.day = attendance.day')
                ->where('attendance.deleted_at', null)
                ->where('site_schedule.customer_code', $r->customer)
                ->groupBy('attendance.id', 'site_schedule.schedule_in', 'site_schedule.schedule_out')
                // ->union($off)
                ->orderBy('attendance.attendee_date', 'desc')
                ->get();
            return $data;
        } else {
            $data = $this->selectRaw('attendance.id, attendee_date, attendance.users_id, attendee_time_in, attendee_latitude_in, attendee_longitude_in, images_in AS img_in, attendee_time_out, attendee_latitude_out, attendee_longitude_out, images_out AS img_out, MIN(site_schedule.schedule_name) AS schedule_name, site_schedule.schedule_in, site_schedule.schedule_out, MIN(profiles.profile_name) AS profile_name, MIN(profiles.nik) AS nik, MIN(attendance.attendee_time_in - site_schedule.schedule_in) AS late_duration, attendance.absence_ref_desc')
                ->leftJoin('profiles', 'profiles.users_id', '=', 'attendance.users_id')
                ->leftJoin('site_schedule', 'site_schedule.schedule_code', '=', 'attendance.workhour_code')
                ->leftJoin('placement', 'placement.users_id', '=', 'attendance.users_id')
                ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
                ->whereBetween('attendee_date', [$r->from, $r->to])
                ->where('mst_customer.customer_code', $r->customer)
                ->where('site_schedule.customer_code', $r->customer)
                ->where('attendance.deleted_at', null)
                ->whereRaw('site_schedule.schedule_code = attendance.workhour_code')
                ->whereRaw('site_schedule.day = attendance.day')
                // ->orderBy('attendance.users_id', 'asc')
                ->orderBy('attendance.attendee_date', 'desc')
                ->groupBy('attendance.id', 'site_schedule.schedule_in', 'site_schedule.schedule_out')
                ->get();
            return $data;
        }
    }

    public function getRekapByPeriode(Request $r)
    {
        $placement = Placement::where('users_id', $r->users_id)->first();
        $customer = $placement->customer_code;
        $absence = Absence::selectRaw(
            "absence.id,
                absence_detail.absence_date,
                absence.users_id,
                '00:00:00',
                absence.absence_latitude,
                absence.absence_longitude,
                '00:00:00',
                absence.absence_description,
                '',
                MIN(mst_absence_type.absence_name),
                '00:00:00',
                MIN(profiles.profile_name) AS profile_name,
                MIN(profiles.nik) AS nik,
                '00:00:00',
                MIN (mst_absence_type.absence_name) AS absence_name,
                null,
                MIN(approval_1) AS approval_1"
        )
            ->leftJoin('profiles', 'profiles.users_id', '=', 'absence.users_id')
            ->leftJoin('mst_absence_type', 'mst_absence_type.absence_code', '=', 'absence.absence_code')
            ->leftJoin('absence_detail', 'absence_detail.absence_id', '=', 'absence.id')
            ->whereBetween('absence_detail.absence_date', [$r->start, $r->end])
            ->where('absence.users_id', $r->users_id)
            ->where('absence.absence_code', '!=', 'MTA003')
            ->groupBy('absence.id', 'absence_detail.id');

        $holiday = Holiday::selectRaw(
            "holiday.id,
                holiday.holiday_date,
                null, 
                '00:00:00', 
                '', 
                '', 
                '00:00:00', 
                '', 
                '', 
                holiday.holiday_name, 
                '00:00:00', 
                '', 
                '',
                '00:00:00',
                holiday_name,
                null,
                null"
        )
            ->whereBetween('holiday.holiday_date', [$r->start, $r->end]);

        $attendee = Attendee::selectRaw(
            "attendance.id,
                attendee_date,
                attendance.users_id,
                attendee_time_in,
                attendee_latitude_in,
                attendee_longitude_in,
                attendee_time_out,
                attendee_latitude_out,
                attendee_longitude_out,
                MIN(site_schedule.schedule_name) AS schedule_name,
                MIN(site_schedule.schedule_in) AS schedule_in,
                MIN(profiles.profile_name) AS profile_name,
                MIN(profiles.nik) AS nik,
                MIN(attendance.attendee_time_in - site_schedule.schedule_in) AS late_duration,
                '' AS deskripsi,
                absence_ref AS absence_ref,
                null AS approval_1"
        )
            ->leftJoin('profiles', 'profiles.users_id', '=', 'attendance.users_id')
            ->leftJoin('site_schedule', 'site_schedule.schedule_code', '=', 'attendance.workhour_code')
            ->whereBetween('attendee_date', [$r->start, $r->end])
            ->where('attendance.users_id', $r->users_id)
            ->whereRaw('site_schedule.schedule_code = attendance.workhour_code')
            ->whereRaw('site_schedule.day = attendance.day')
            ->where('site_schedule.customer_code', $customer)
            ->groupBy('attendance.id', 'site_schedule.schedule_in', 'site_schedule.schedule_out')
            ->union($absence)
            ->union($holiday)
            ->orderBy('attendee_date', 'attendance.id')
            ->get();

        $data = $attendee;
        return $data;
    }

    public function getDataForExport(Request $r)
    {
        if (!$r->has('users_id')) {
            $getUsersId = User::selectRaw('profiles.nik, profiles.profile_name, placement.users_id')
                ->leftjoin('placement', 'placement.users_id', '=', 'users.id')
                ->leftjoin('profiles', 'profiles.users_id', '=', 'users.id')
                ->where('placement.customer_code', $r->customer)
                ->where('users.status', 1)
                ->orderBy('profiles.profile_name', 'ASC')
                ->get();

            if (count($getUsersId) == 0) {
                $status = [
                    'query'     => 'user',
                    'status'    => false,
                    'message'   => 'Empty User',
                    'code'      => 400
                ];
                return $status;
            }
            // get schedule between date
            foreach ($getUsersId as $key => $value) {
                $dates = DB::select(
                    "SELECT
                            to_char(CURRENT_DATE + i, 'Day') AS day,
                            (CURRENT_DATE + i) AS date
                            FROM generate_series(DATE '" . $r->from . "'- CURRENT_DATE, 
                            DATE '" . $r->to . "' - CURRENT_DATE ) i"
                );

                foreach ($dates as $key => $val) {
                    $schedule[] = DB::select(
                        "SELECT
                            '$val->day' AS day,
                            '$val->date' AS attendee_date,
                            '$value->users_id' AS users_id,
                            '' AS attendee_time_in,
                            '' AS attendee_latitude_in,
                            '' AS attendee_longitude_in,
                            '' AS attendee_time_out,
                            '' AS attendee_latitude_out,
                            '' AS attendee_longitude_out,
                            site_schedule.schedule_name AS schedule_name,
                            site_schedule.schedule_in AS schedule_in,
                            site_schedule.schedule_out AS schedule_out,
                            '" . str_replace("'", "", $value->profile_name) . "' AS profile_name,
                            '$value->nik' AS nik,
                            '00:00:00' AS late_duration,
                            '00:00:00' AS jam_efektif,
                            '00:00:00' AS lembur,
                            '00:00:00' AS pulang_cepat,
                            '00:00:00' AS multiplikasi,
                            holiday.holiday_name AS keterangan,
                            (SELECT absence_description FROM absence_detail LEFT JOIN absence ON absence.id = absence_detail.absence_id WHERE absence_detail.absence_date = '$val->date' AND users_id = '$value->users_id' ORDER BY absence_detail.id desc LIMIT 1) AS alasan
                            FROM schedule
                            LEFT JOIN site_schedule ON site_schedule.schedule_code = schedule.schedule_code
                            LEFT JOIN holiday ON holiday.holiday_date = '$val->date'
                            WHERE schedule.users_id = $value->users_id
                            AND site_schedule.customer_code = '$r->customer'
                            AND '$val->date' BETWEEN schedule.schedule_start_date AND schedule.schedule_end_date
                            AND site_schedule.day = '" . str_replace(' ', '', $val->day) . "'
                            "
                    );
                }
            }
            $mergeSchedule = array_merge(...$schedule);

            foreach ($getUsersId as $key => $value) {
                $absence = Absence::selectRaw(
                    "to_char(absence_detail.absence_date, 'Day'),
                        absence_detail.absence_date,
                        absence.users_id,
                        '00:00:00',
                        absence.absence_latitude,
                        absence.absence_longitude,
                        '00:00:00',
                        absence.absence_description,
                        '',
                        '',
                        '00:00:00',
                        '00:00:00',
                        MIN(profiles.profile_name) AS profile_name,
                        MIN(profiles.nik) AS nik,
                        '00:00:00',
                        '00:00:00',
                        '00:00:00',
                        '00:00:00',
                        '00:00:00',
                        MIN(mst_absence_type.absence_name),
                        ''"
                )
                    ->leftJoin('profiles', 'profiles.users_id', '=', 'absence.users_id')
                    ->leftJoin(
                        'mst_absence_type',
                        'mst_absence_type.absence_code',
                        '=',
                        'absence.absence_code'
                    )
                    ->leftJoin('absence_detail', 'absence_detail.absence_id', '=', 'absence.id')
                    ->leftJoin('placement', 'placement.users_id', '=', 'absence.users_id')
                    ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
                    ->whereBetween('absence_detail.absence_date', [$r->from, $r->to])
                    ->where('absence.users_id', $value->users_id)
                    ->where('mst_customer.customer_code', $r->customer)
                    ->groupBy('absence.id', 'absence_detail.id');
                
                    $holiday = Holiday::selectRaw(
                        "to_char(holiday.holiday_date, 'Day'),
                    holiday.holiday_date, 
                    $value->users_id, 
                    '00:00:00', 
                    '', 
                    '', 
                    '00:00:00', 
                    '', 
                    '', 
                    holiday.holiday_name, 
                    '00:00:00', 
                    '00:00:00', 
                    '', 
                    '', 
                    '00:00:00', 
                    '00:00:00', 
                    '00:00:00', 
                    '00:00:00', 
                    '00:00:00', 
                    holiday.holiday_name,
                    'OFF'"
                    )
                        ->whereBetween('holiday.holiday_date', [$r->from, $r->to]);

                $attendee = Attendee::selectRaw(
                    "to_char(attendee_date, 'Day') AS day,
                        attendee_date,
                        attendance.users_id,
                        attendee_time_in,
                        attendee_latitude_in,
                        attendee_longitude_in,
                        attendee_time_out,
                        attendee_latitude_out,
                        attendee_longitude_out,
                        MIN(site_schedule.schedule_name) AS schedule_name,
                        MIN(site_schedule.schedule_in) AS schedule_in,
                        MIN(site_schedule.schedule_out) AS schedule_out,
                        MIN(profiles.profile_name) AS profile_name,
                        MIN(profiles.nik) AS nik,
                        MIN(attendance.attendee_time_in - site_schedule.schedule_in) AS late_duration,
                        MIN(attendance.attendee_time_out - attendance.attendee_time_in) AS jam_efektif,
                        MIN(attendance.attendee_time_out - site_schedule.schedule_out) AS lembur,
                        MIN(site_schedule.schedule_out - attendance.attendee_time_out) AS pulang_cepat,
                        MIN(attendance.attendee_time_out - site_schedule.schedule_out) AS multiplikasi,
                        holiday_name AS keterangan,
                        (SELECT absence_description FROM absence_detail LEFT JOIN absence ON absence.id = absence_detail.absence_id WHERE absence_detail.absence_date = attendee_date AND users_id = '$value->users_id' ORDER BY absence_detail.id desc LIMIT 1) AS alasan"
                )
                    ->leftJoin('profiles', 'profiles.users_id', '=', 'attendance.users_id')
                    ->leftJoin('placement', 'placement.users_id', '=', 'attendance.users_id')
                    ->leftJoin('mst_customer', 'mst_customer.customer_code', 'placement.customer_code')
                    ->leftJoin('site_schedule', 'site_schedule.schedule_code', '=', 'attendance.workhour_code')
                    ->leftJoin('holiday', 'holiday.holiday_date', '=', 'attendee_date')
                    ->whereBetween('attendee_date', [$r->from, $r->to])
                    ->where('attendance.users_id', $value->users_id)
                    ->where('site_schedule.customer_code', $r->customer)
                    ->where('attendance.deleted_at', null)
                    ->whereRaw("site_schedule.day = attendance.day")
                    ->union($holiday)
                    ->groupBy('attendance.id', 'holiday.holiday_name')
                    ->orderBy('attendee_date', 'desc')
                    ->get();

                $weekend = DB::select(
                    "SELECT
                        to_char(CURRENT_DATE + i, 'Day') AS day,
                        (CURRENT_DATE + i) AS attendee_date,
                        '$value->users_id' AS users_id,
                        '' AS attendee_time_in,
                        '' AS attendee_latitude_in,
                        '' AS attendee_longitude_in,
                        '' AS attendee_time_out,
                        '' AS attendee_latitude_out,
                        '' AS attendee_longitude_out,
                        '' AS schedule_name,
                        '00:00:00' AS schedule_in,
                        '00:00:00' AS schedule_out,
                        '" . str_replace("'", "", $value->profile_name) . "' AS profile_name,
                        '$value->nik' AS nik,
                        '' AS late_duration,
                        '' AS jam_efektif,
                        '' AS lembur,
                        '' AS pulang_cepat,
                        '' AS multiplikasi,
                        '' AS keterangan,
                        '' AS alasan
                        FROM generate_series(DATE '" . $r->from . "'- CURRENT_DATE, 
                        DATE '" . $r->to . "' - CURRENT_DATE ) i"
                );

                $weekend = array_map(function ($a) use ($mergeSchedule) {
                    foreach ($mergeSchedule as $data) {
                        if ($a->attendee_date === $data->attendee_date && $a->users_id === $data->users_id) {
                            return $data;
                        }
                    }
                    return $a;
                }, $weekend);

                $weekend = array_map(function ($a) use ($attendee) {
                    foreach ($attendee as $data) {
                        if ($a->attendee_date === $data->attendee_date) {
                            return $data;
                        }
                    }
                    return $a;
                }, $weekend);
                $data[] = $weekend;
            }
            return array_merge(...$data);
        } else {
            // if single user export
            $absence = Absence::selectRaw(
                "to_char(absence_detail.absence_date, 'Day'),
            absence_detail.absence_date,
            absence.users_id,
            '00:00:00',
            absence.absence_latitude,
            absence.absence_longitude,
            '00:00:00',
            absence.absence_description,
            '',
            '',
            '00:00:00',
            '00:00:00',
            MIN(profiles.profile_name) AS profile_name,
            MIN(profiles.nik) AS nik,
            '00:00:00',
            '00:00:00',
            '00:00:00',
            '00:00:00',
            '00:00:00',
            MIN(mst_absence_type.absence_name),
            ''"
            )
                ->leftJoin('profiles', 'profiles.users_id', '=', 'absence.users_id')
                ->leftJoin('mst_absence_type', 'mst_absence_type.absence_code', '=', 'absence.absence_code')
                ->leftJoin('absence_detail', 'absence_detail.absence_id', '=', 'absence.id')
                ->leftJoin('placement', 'placement.users_id', '=', 'absence.users_id')
                ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
                ->whereBetween('absence_detail.absence_date', [$r->from, $r->to])
                ->where('absence.users_id', $r->users_id)
                ->where('mst_customer.customer_code', $r->customer)
                ->groupBy('absence.id', 'absence_detail.id');

            $holiday = Holiday::selectRaw(
                "to_char(holiday.holiday_date, 'Day'),
            holiday.holiday_date, 
            $r->users_id, 
            '00:00:00', 
            '', 
            '', 
            '00:00:00', 
            '', 
            '', 
            holiday.holiday_name, 
            '00:00:00', 
            '00:00:00', 
            '', 
            '', 
            '00:00:00', 
            '00:00:00', 
            '00:00:00', 
            '00:00:00', 
            '00:00:00', 
            holiday.holiday_name,
            'OFF'"
            )
                ->whereBetween('holiday.holiday_date', [$r->from, $r->to]);

            $attendee = Attendee::selectRaw(
                "to_char(attendee_date, 'Day') AS day,
            attendee_date,
            attendance.users_id,
            attendee_time_in,
            attendee_latitude_in,
            attendee_longitude_in,
            attendee_time_out,
            attendee_latitude_out,
            attendee_longitude_out,
            MIN(site_schedule.schedule_name) AS schedule_name,
            MIN(site_schedule.schedule_in) AS schedule_in,
            MIN(site_schedule.schedule_out) AS schedule_out,
            MIN(profiles.profile_name) AS profile_name,
            MIN(profiles.nik) AS nik,
            MIN(attendance.attendee_time_in - site_schedule.schedule_in) AS late_duration,
            MIN(attendance.attendee_time_out - attendance.attendee_time_in) AS jam_efektif,
            MIN(attendance.attendee_time_out - site_schedule.schedule_out) AS lembur,
            MIN( site_schedule.schedule_out - attendance.attendee_time_out) AS pulang_cepat,
            '00:00:00' AS multiplikasi,
            null AS keterangan,
            absence_ref_desc AS alasan"
            )
                ->leftJoin('profiles', 'profiles.users_id', '=', 'attendance.users_id')
                ->leftJoin('placement', 'placement.users_id', '=', 'attendance.users_id')
                ->leftJoin('mst_customer', 'mst_customer.customer_code', 'placement.customer_code')
                ->leftJoin('site_schedule', 'site_schedule.schedule_code', '=', 'attendance.workhour_code')
                ->whereBetween('attendee_date', [$r->from, $r->to])
                ->where('attendance.users_id', $r->users_id)
                ->where('mst_customer.customer_code', $r->customer)
                ->where('attendance.deleted_at', null)
                ->whereRaw("site_schedule.day = attendance.day")
                ->union($absence)
                ->union($holiday)
                ->groupBy('attendance.id')
                ->orderBy('attendee_date')
                ->get();

            $weekend = DB::select(
                "SELECT
            to_char(CURRENT_DATE + i, 'Day') AS day,
            (CURRENT_DATE + i) AS attendee_date,
            $r->users_id AS users_id,
            '' AS attendee_time_in,
            '' AS attendee_latitude_in,
            '' AS attendee_longitude_in,
            '' AS attendee_time_out,
            '' AS attendee_latitude_out,
            '' AS attendee_longitude_out,
            '' AS schedule_name,
            '00:00:00' AS schedule_in,
            '00:00:00' AS schedule_out,
            '' AS profile_name,
            '' AS nik,
            '00:00:00' AS late_duration,
            '00:00:00' AS jam_efektif,
            '00:00:00' AS lembur,
            '00:00:00' AS pulang_cepat,
            '00:00:00' AS multiplikasi,
            '' AS keterangan,
            '' AS alasan
            FROM generate_series(DATE '" . $r->from . "'- CURRENT_DATE, 
            DATE '" . $r->to . "' - CURRENT_DATE ) i"
            );

            $weekend = array_map(function ($a) use ($attendee) {
                foreach ($attendee as $data) {
                    if ($a->attendee_date === $data->attendee_date) {
                        return $data;
                    }
                }
                return $a;
            }, $weekend);

            $data = $weekend;
            return $data;
        }
    }

    public function getSummary(Request $r)
    {
        $data = $this->selectRaw("users.id, profiles.nik, profiles.profile_name, attendance.users_id, COUNT(DISTINCT attendance.attendee_date) AS total_hari,
                (SELECT COUNT(late)
                FROM (SELECT count(attendance.id)
                        FROM attendance
                        LEFT JOIN site_schedule ON site_schedule.schedule_code = attendance.workhour_code
                        WHERE attendance.attendee_time_in > site_schedule.schedule_in
                        AND attendee_date BETWEEN '" . $r->dateFrom . "' AND '" . $r->dateTo . "'
                        AND site_schedule.day = attendance.day
                        AND site_schedule.customer_code = '" . $r->customer_code . "'
                        AND users.id = attendance.users_id
                        GROUP BY attendee_date) AS late)
                AS total_terlambat,
                (SELECT COUNT(cuti)
                FROM (SELECT count(absence.id)
                        FROM absence
                        LEFT JOIN absence_detail ON absence.id = absence_detail.absence_id
                        WHERE absence_detail.absence_date BETWEEN '" . $r->dateFrom . "' AND '" . $r->dateTo . "'
                        AND absence.users_id = attendance.users_id
                        AND absence_code IN ('MTA002', 'MTA005','MTA006')
                        GROUP BY absence_detail.absence_date) AS cuti)
                AS total_cuti,
                (SELECT COUNT(sdr)
                FROM (SELECT count(absence.id)
                        FROM absence
                        LEFT JOIN absence_detail ON absence.id = absence_detail.absence_id
                        WHERE absence_detail.absence_date BETWEEN '" . $r->dateFrom . "' AND '" . $r->dateTo . "'
                        AND absence.users_id = attendance.users_id
                        AND absence_code IN ('MTA001')
                        GROUP BY absence_detail.absence_date) AS sdr)
                AS total_sdr
            ")
            ->leftJoin('users', 'users.id', '=', 'attendance.users_id')
            ->leftJoin('placement', 'placement.users_id', '=', 'attendance.users_id')
            ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
            ->leftJoin('profiles', 'profiles.users_id', '=', 'attendance.users_id')
            ->whereBetween('attendance.attendee_date', [$r->dateFrom, $r->dateTo])
            ->where('mst_customer.customer_code', $r->customer_code)
            ->groupBy('users.id', 'profiles.nik', 'profiles.profile_name', 'attendance.users_id')
            ->orderBy('users.id', 'desc')
            ->get();

        return $data;
    }

    public function getExportDataSummary(Request $r)
    {
        $data = $this->selectRaw("profiles.nik, profiles.profile_name, attendance.users_id, COUNT(attendance.id) AS total_hari, 0 AS total_terlambat,
            (SELECT COUNT(late)
            FROM (SELECT count(attendance.id)
                    FROM attendance
                    LEFT JOIN site_schedule ON site_schedule.schedule_code = attendance.workhour_code
                    WHERE attendance.attendee_time_in > site_schedule.schedule_in
                    AND attendee_date BETWEEN '" . $r->dateFrom . "' AND '" . $r->dateTo . "'
                    AND site_schedule.day = attendance.day
                    AND site_schedule.customer_code = '" . $r->customer_code . "'
                    AND users.id = attendance.users_id
                    GROUP BY attendee_date) AS late)
            AS total_terlambat
            ")
            ->leftJoin('users', 'users.id', '=', 'attendance.users_id')
            ->leftJoin('placement', 'placement.users_id', '=', 'attendance.users_id')
            ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
            ->leftJoin('profiles', 'profiles.users_id', '=', 'attendance.users_id')
            ->whereBetween('attendance.attendee_date', [$r->dateFrom, $r->dateTo])
            ->where('mst_customer.customer_code', $r->customer_code)
            ->groupBy('users.id', 'profiles.nik', 'profiles.profile_name', 'attendance.users_id')
            ->orderBy('users.id', 'desc')
            ->get();
        return $data;
    }
}