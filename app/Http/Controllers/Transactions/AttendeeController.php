<?php

namespace App\Http\Controllers\Transactions;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterCustomer};
use App\Models\Transaction\{Attendee, Absence, Holiday, SiteSchedule, Placement, PlacementDepartemen};
use App\Models\User\{User};

// get library of process
use Illuminate\Http\Request;;
use Exception;
use Illuminate\Support\Facades\DB;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use Illuminate\Support\Facades\File;

class AttendeeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    public function show()
    {
        try {
            // get data attendee join users
            $data = (new Attendee)->getShowAll();

            // get images in
            foreach ($data as $key => $value) {
                $value->img_in = url('attendee/' . $value->img_in);
            }
            // get images out
            foreach ($data as $key => $value) {
                $value->img_out = url('attendee/' . $value->img_out);
            }

            // reverse date format to dmy
            foreach ($data as $key => $value) {
                $value->attendee_date = date('d-m-Y', strtotime($value->attendee_date));
            }
            // get late duration
            foreach ($data as $key => $value) {
                if ($value->attendee_time_in > $value->schedule_in) {
                    $value->late_duration = str_replace('-', '', $value->late_duration);
                } else {
                    $value->late_duration = '';
                }
            }

            foreach ($data as $key => $value) {
                $value['images'] = url('attendee/' . $value['images']);
            }

            if (count($data) > 0) {
                $this->return = array_merge((array)$this->return, [
                    'data' => $data
                ]);
            } else {
                throw new Exception("Data Kosong");
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'    => true,
                'message'   => $err->getMessage(),
                'code'      => 200
            ]);
        }
        return response()->json($this->return, $this->return['code']);
    }

    public function add(Request $r)
    {
        $yesterday = date('Y-m-d', strtotime('-1 Day'));
        $date = date('Y-m-d');

        $placement = Placement::where('users_id', $r->users_id)->first();
        $placement_departemen = PlacementDepartemen::where('users_id', $r->users_id)->first();

        // check yesterday schedule, if yesterday schedule is through the day then get the yesterday schedule
        $schedule = (new SiteSchedule)->getYesterdaySchedule($yesterday, $placement, $r->users_id);

        // check attendee
        $isAttend = Attendee::select('attendance.id', 'attendance.attendee_time_out', 'attendance.workhour_code')
            ->where('attendee_date', $yesterday)
            ->where('users_id', $r->users_id)
            ->where('deleted_at', null)
            ->orderBy('id', 'desc')
            ->first();

        if (empty($schedule)) {
            $isAttend = Attendee::select('attendance.id', 'attendance.attendee_time_out')
                ->where('attendee_date', $date)
                ->where('users_id', $r->users_id)
                ->orderBy('id', 'desc')
                ->first();
        }
        if (!empty($schedule)) {
            // if ($schedule->schedule_code != $isAttend->workhour_code) {
            //     $isAttend = Attendee::select('attendance.id', 'attendance.attendee_time_out', 'attendance.workhour_code')
            //         ->where('attendee_date', $date)
            //         ->where('users_id', $r->users_id)
            //         ->where('deleted_at', null)
            //         ->orderBy('id', 'desc')
            //         ->first();
            //     if (empty($isAttend)) {
            //         // check attendee
            //         $isAttend = Attendee::select('attendance.id', 'attendance.attendee_time_out', 'attendance.workhour_code')
            //             ->where('attendee_date', $yesterday)
            //             ->where('users_id', $r->users_id)
            //             ->where('deleted_at', null)
            //             ->orderBy('id', 'desc')
            //             ->first();
            //     }
            // } else {
            if ($schedule->schedule_in <= $schedule->schedule_out || empty($isAttend)) {
                // if the yesterday schedule is normal then get today schedule
                $schedule = (new SiteSchedule)->getTodaySchedule($date, $placement, $r->users_id);
                $isAttend = Attendee::select('attendance.id', 'attendance.attendee_time_out', 'attendance.workhour_code')
                    ->where('attendee_date', $date)
                    ->where('users_id', $r->users_id)
                    ->where('deleted_at', null)
                    ->orderBy('id', 'desc')
                    ->first();
                if (empty($isAttend)) {
                    // if office or shift 1 schedule overtime untill next day, they can absen out untill 03:00:00
                    $maxHours = '03:00:00';
                    $now = date('H:i:s');
                    if ($now <= $maxHours) {
                        // check attendee
                        $isAttend = Attendee::select('attendance.id', 'attendance.attendee_time_out', 'attendance.workhour_code')
                            ->where('attendee_date', $yesterday)
                            ->where('users_id', $r->users_id)
                            ->where('deleted_at', null)
                            ->orderBy('id', 'desc')
                            ->first();
                    }
                }
            }
            // }
        }

        if (!$isAttend || $isAttend->attendee_time_out != null) {
            $data = [
                'attendee_date' => $r->attendee_date,
                'attendee_time_in' => $r->attendee_time_in,
                'attendee_latitude_in' => $r->attendee_latitude_in,
                'attendee_longitude_in' => $r->attendee_longitude_in,
                'images_in' => $r->images_in,
                'workhour_code' => $r->workhour_code,
                'absence_ref_desc' => $r->absence_ref_desc,
                'absence_ref' => $r->absence_ref,
                'users_id' => $r->users_id,
                'created_by' => $r->created_by,
                'day' => $r->day,
                'customer_code' => $placement->customer_code,
                'departemen_code' => $placement_departemen->departemen_code,
            ];
            if (!($id = (new Attendee)->add($data))) {
                $this->return = array_merge((array)$this->return, [
                    'status' => false,
                    'message' => 'Gagal menyimpan data',
                    'code' => 401
                ]);
            } else {
                $this->return = array_merge((array)$this->return, [
                    'data' => $id
                ]);
            }
        } else {
            $data = [
                'attendee_time_out' => $r->attendee_time_out,
                'attendee_latitude_out' => $r->attendee_latitude_out,
                'attendee_longitude_out' => $r->attendee_longitude_out,
                'images_out' => $r->images_out,
                'updated_by' => $r->updated_by
            ];

            if (!($id = (new Attendee)->edit($data, $isAttend->id))) {
                $this->return = array_merge((array)$this->return, [
                    'status' => false,
                    'message' => 'Gagal mengubah data',
                    'code' => 401
                ]);
            } else {
                $this->return = array_merge((array)$this->return, [
                    'data' => $id->id
                ]);
            }
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function getById($id)
    {
        try {
            // get data attendee by id
            $data = Attendee::find($id);
            $data['images'] = url('attendee/' . $data['images']);

            if (count($data) > 0) {
                $this->return = array_merge((array)$this->return, [
                    'data' => $data
                ]);
            } else {
                throw new Exception("Data Kosong");
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'    => true,
                'message'   => $err->getMessage(),
                'code'      => 200
            ]);
        }
        return response()->json($this->return, $this->return['code']);
    }

    public function getByUsersId($users_id)
    {
        try {
            $yesterday = date('Y-m-d', strtotime('-1 Day'));
            $date = date('Y-m-d');

            // get placement
            $placement = Placement::where('users_id', $users_id)->first();

            /** case untuk shift 3 atau shift melewati jam 12 malam */
            // check schedule
            $schedule = (new SiteSchedule)->getYesterdaySchedule($yesterday, $placement, $users_id);
            // jika jam kerja melewati satu hari
            // $data = (new Attendee)->getYesterdayAttendance($yesterday, $users_id);

            // jika user baru dan baru di setting jadwal hari ini
            if (empty($schedule)) {
                $data = (new Attendee)->getTodayAttendance($date, $users_id);
            }

            /** case untuk jadwal normal */
            if (!empty($schedule)) {
                if ($schedule->schedule_in <= $schedule->schedule_out) {
                    // if the yesterday schedule is normal then get today schedule
                    $data = (new Attendee)->getTodayAttendance($date, $users_id);
                    // if schedule shift 3 and start from 00:00
                    if ($schedule->schedule_in == '00:00:00' && $schedule->schedule_out != '00:00:00' && $schedule->schedule_code != 'off') {
                        $data = (new Attendee)->getYesterdayAttendance($yesterday, $users_id);
                    }
                    // if schedule off tetapi masuk shift 2 atau 3 yang absennya melewati satu hari
                    if ($schedule->schedule_in == '00:00:00' && $schedule->schedule_out == '00:00:00' && $schedule->schedule_name == 'off') {
                        $data = (new Attendee)->getYesterdayAttendance($yesterday, $users_id);
                    }
                }

                if ($schedule->schedule_in > $schedule->schedule_out) {
                    // check data absen hari ini
                    $data = (new Attendee)->getTodayAttendance($date, $users_id);
                    // jika tidak ada absen hari ini maka cek absen kemarin
                    if (count($data) == 0) {
                        $data = (new Attendee)->getYesterdayAttendance($yesterday, $users_id);
                    }
                }


                // script baru cek absensi dengan perubahan jadwal mandiri
                if (count($data) == 0) {
                    $schedule = Attendee::selectRaw('site_schedule.schedule_name, site_schedule.schedule_code, site_schedule.schedule_in, site_schedule.schedule_out, site_schedule.day')
                        ->from('site_schedule')
                        ->leftJoin('attendance as atd', 'atd.workhour_code', '=', 'site_schedule.schedule_code')
                        ->where('atd.users_id', $users_id)
                        ->where('atd.attendee_date', $yesterday)
                        ->where('site_schedule.customer_code', $placement->customer_code)
                        ->where('site_schedule.day', date('l', strtotime($yesterday)))
                        ->get();

                    if (count($schedule) > 0) {
                        // check data absen hari ini
                        $data = (new Attendee)->getTodayAttendance($date, $users_id);
                        if ($schedule[0]->schedule_in > $schedule[0]->schedule_out) {
                            // check data absen hari ini
                            // $data = (new Attendee)->getTodayAttendance($date, $users_id);
                            // jika tidak ada absen hari ini maka cek absen kemarin
                            if (count($data) == 0) {
                                $data = (new Attendee)->getYesterdayAttendance($yesterday, $users_id);
                            }
                        }
                    }
                }
                // end of script
            }

            if (count($data) == 0) {
                // jika tidak ada data attendance cek data absen cuti, ijin dan sakit
                $data = (new Absence)->getAbsenceToday($date, $users_id);
            }

            // foreach ($data as $key => $value) {
            //     $value['images'] = url('attendee/' . $value['images']);
            // }

            if (count($data) > 0) {
                $this->return = array_merge((array)$this->return, [
                    'data' => $data
                ]);
            } else {
                throw new Exception("Data Kosong");
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'    => true,
                'message'   => $err->getMessage(),
                'code'      => 200
            ]);
        }
        return response()->json($this->return, $this->return['code']);
    }

    // get by tanggal
    public function getRekapByDate(Request $r)
    {
        try {
            // get data attendee by customer code or user id between date
            $data = (new Attendee)->getRekapByDate($r);

            // get total user by customer
            $countUser = Placement::selectRaw('COUNT(users.id) AS total_user')
                ->leftJoin('users', 'users.id', '=', 'placement.users_id')
                ->where('customer_code', $r->customer)
                ->where('users.status', 1)
                ->first();
            $countAttendee = Attendee::selectRaw('COUNT(attendance.id) AS total_attendee')
            ->leftJoin('placement', 'placement.users_id', '=', 'attendance.users_id')
            ->leftJoin('users', 'users.id', '=', 'attendance.users_id')
            ->where('placement.customer_code', $r->customer)
            ->where('attendee_date', '>=', $r->from)
            ->where('attendee_date', '<=', $r->to)
            ->where('users.status', 1);
            
            if (!empty($r->users_id)) {
                $countAttendee->where('attendance.users_id', $r->users_id);
            }
            
            $countAttendee = $countAttendee->first();

            $detail = [];
            $detail['total_user'] = $countUser->total_user;
            $detail['total_attend'] = $countAttendee->total_attendee;

            // get images in
            foreach ($data as $key => $value) {
                if ($value->img_in != null && $value->img_out != null) {
                    $value->img_in = url('attendee/' . $value->img_in);
                    $value->img_out = url('attendee/' . $value->img_out);
                } else if ($value->img_in != null && $value->img_out == null) {
                    $value->img_in = url('attendee/' . $value->img_in);
                    $value->img_out = null;
                } else {
                    $value->img_in = null;
                    $value->img_out = null;
                }
            }
            // get images out
            // foreach ($data as $key => $value) {
            //     $value->img_out = url('attendee/' . $value->img_out);
            // }

            foreach ($data as $key => $value) {
                $value->attendee_date = date('d-m-Y', strtotime($value->attendee_date));
            }
            // get late duration
            foreach ($data as $key => $value) {
                if ($value->attendee_time_in > $value->schedule_in) {
                    $value->late_duration = str_replace('-', '', $value->late_duration);
                } else {
                    $value->late_duration = '';
                }

                // if user schedule in is 00:00:00 then
                if ($value->schedule_in == '00:00:00') {
                    $value->late_duration = '';
                }
            }

            if ($r->to == $r->from) {
                $checkAttend = Attendee::selectRaw('attendance.users_id')
                    ->leftJoin('placement', 'placement.users_id', '=', 'attendance.users_id')
                    ->leftJoin('users', 'users.id', '=', 'attendance.users_id')
                    ->where('placement.customer_code', $r->customer)
                    ->where('attendee_date', '>=', $r->to)
                    ->where('attendee_date', '<=', $r->from)
                    ->where('users.status', 1)
                    ->get();

                // define array is 0 for defaulting implode function
                $array = [0];

                if (!empty($checkAttend)) {
                    foreach ($checkAttend as $key => $value) {
                        $array[] = $value->users_id;
                    }
                    $imploded = "'" . implode("','", $array) . "'";
                }

                $checkNotAttend = Placement::selectRaw('placement.users_id, profiles.nik, profiles.profile_name')
                    ->leftJoin('profiles', 'profiles.users_id', '=', 'placement.users_id')
                    ->leftJoin('users', 'users.id', '=', 'placement.users_id')
                    ->where('placement.customer_code', $r->customer)
                    ->whereRaw("placement.users_id NOT IN ($imploded)")
                    ->where('users.status', 1)
                    ->get();

                foreach ($checkNotAttend as $key => $val) {
                    // get schedule
                    $schedule = SiteSchedule::selectRaw('site_schedule.schedule_name, site_schedule.schedule_in, site_schedule.schedule_out')
                        ->leftJoin('schedule', 'schedule.schedule_code', '=', 'site_schedule.schedule_code')
                        ->whereRaw("'$r->from' between schedule_start_date AND schedule_end_date")
                        ->where('site_schedule.day', date('l', strtotime($r->to)))
                        ->where('site_schedule.customer_code', $r->customer)
                        ->where('schedule.users_id', $val->users_id)
                        ->orderBy('schedule.id', 'desc')
                        ->first();
                    $data[] =  [
                        'id' => null,
                        'attendee_date' => date('d-m-Y', strtotime($r->to)),
                        'users_id' => $usersId,
                        'attendee_time_in' => 'KOSONG',
                        'attendee_latitude_in' => '',
                        'attendee_longitude_in' => '',
                        'img_in' => null,
                        'attendee_time_out' => 'KOSONG',
                        'attendee_latitude_out' => '',
                        'attendee_longitude_out' => '',
                        'img_out' => null,
                        'schedule_name' => (!empty($schedule) ? $schedule->schedule_name : 'TIDAK ADA JADWAL'),
                        'schedule_in' => (!empty($schedule) ? $schedule->schedule_in : 'TIDAK ADA JADWAL'),
                        'schedule_out' => (!empty($schedule) ? $schedule->schedule_out : 'TIDAK ADA JADWAL'),
                        'profile_name' => $val->profile_name,
                        'nik' => $val->nik,
                        'late_duration' => ''

                    ];
                }
            }

            if (count($data) > 0) {
                $this->return = array_merge((array)$this->return, [
                    'data' => $data,
                    'detail' => $detail
                ]);
            } else {
                throw new Exception("Data Kosong");
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'    => true,
                'message'   => $err->getMessage(),
                'code'      => 200
            ]);
        }
        return response()->json($this->return, $this->return['code']);
    }
    // get by periode
    // why we call this function periode? because before using between date, we use 1 month for this function
    public function getRekapByPeriode(Request $r)
    {
        try {
            // get rekap by periode for android
            $data = (new Attendee)->getRekapByPeriode($r);

            // get late duration
            foreach ($data as $key => $value) {
                // if ($value->attendee_time_in > $value->workhour_in) {
                if ((str_contains($value->late_duration, '-') || $value->deskripsi != '')) {
                    $value->late_duration = '';
                } else {
                    $value->late_duration = $value->late_duration;
                    $value->absence_ref = 1;
                }

                // if user schedule in is 00:00:00 then
                if ($value->schedule_in == '00:00:00') {
                    $value->late_duration = '';
                    $value->absence_ref = null;
                }
            }

            if (count($data) > 0) {
                $this->return = array_merge((array)$this->return, [
                    'data' => $data
                ]);
            } else {
                throw new Exception("Data Kosong");
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'    => true,
                'message'   => $err->getMessage(),
                'code'      => 200
            ]);
        }
        return response()->json($this->return, $this->return['code']);
    }

    public function getScheduleOut(Request $r)
    {
        try {
            $data = Attendee::select('attendee.*')
                ->where('users_id', $r->id)
                ->where('deleted_at', null)
                ->orderBy('id', 'desc')
                ->first();

            if (count($data) > 0) {
                $this->return = array_merge((array)$this->return, [
                    'status'    => true,
                    'data'      => $data,
                    'code'      => 200
                ]);
            } else {
                throw new Exception("Data Kosong");
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'    => true,
                'message'   => $err->getMessage(),
                'code'      => 200
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function upload(Request $r)
    {
        try {
            if (!File::isDirectory(base_path('public/attendee'))) {
                //MAKA FOLDER TERSEBUT AKAN DIBUAT
                File::makeDirectory(base_path('public/attendee'));
            }

            // convert base64 to image
            if (!file_put_contents(base_path('public/attendee/' . $r->name), base64_decode($r->img))) {
                throw new Exception("Gagal Menyimpan Data");
            } else {
                $this->return = array_merge((array)$this->return, [
                    'data' => ''
                ]);
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'    => false,
                'message'   => $err->getMessage(),
                'code'      => 401
            ]);
        }
        return response()->json($this->return, $this->return['code']);
    }

    public function ExportExcel($user, $customer_data, $r)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');
        try {
            $spreadSheet = new Spreadsheet();
            if ($r->has('users_id')) {
                // if get by users id
                $spreadSheet->getActiveSheet()->getDefaultColumnDimension()->setWidth(20);
                $spreadSheet->getActiveSheet()->setCellValue('A1', 'NIK');
                $spreadSheet->getActiveSheet()->setCellValue('A2', 'Nama');
                $spreadSheet->getActiveSheet()->setCellValue('A3', 'Perusahaan');
                $spreadSheet->getActiveSheet()->setCellValue('B1', ': ' . $user->nik);
                $spreadSheet->getActiveSheet()->setCellValue('B2', ': ' . $user->profile_name);
                $spreadSheet->getActiveSheet()->setCellValue('B3', ': ' . $user->customer_name);

                $spreadSheet->getActiveSheet()->setCellValue('A5', 'Hari');
                $spreadSheet->getActiveSheet()->setCellValue('B5', 'Tanggal');
                $spreadSheet->getActiveSheet()->setCellValue('C5', 'Jadwal Masuk');
                $spreadSheet->getActiveSheet()->setCellValue('D5', 'Absensi Masuk');
                $spreadSheet->getActiveSheet()->setCellValue('E5', 'Absensi Pulang');
                $spreadSheet->getActiveSheet()->setCellValue('F5', 'Terlambat');
                $spreadSheet->getActiveSheet()->setCellValue('G5', 'Pulang Cepat');
                $spreadSheet->getActiveSheet()->setCellValue('H5', 'Lembur');
                $spreadSheet->getActiveSheet()->setCellValue('I5', 'Multiplikasi');
                $spreadSheet->getActiveSheet()->setCellValue('J5', 'Jam Efektif');
                $spreadSheet->getActiveSheet()->setCellValue('K5', 'Alasan');
                $spreadSheet->getActiveSheet()->setCellValue('L5', 'Keterangan');

                $count = 6;
                foreach ($customer_data as $data) {
                    $hari = '';
                    if ($data->day == 'Monday') {
                        $hari = 'Senin';
                    } else if ($data->day == 'Tuesday') {
                        $hari = 'Selasa';
                    } else if ($data->day == 'Wednesday') {
                        $hari = 'Rabu';
                    } else if ($data->day == 'Thursday') {
                        $hari = 'Kamis';
                    } else if ($data->day == 'Friday') {
                        $hari = 'Jumat';
                    } else if ($data->day == 'Saturday') {
                        $hari = 'Sabtu';
                    } else if ($data->day == 'Sunday') {
                        $hari = 'Minggu';
                    }

                    $spreadSheet->getActiveSheet()->setCellValue('A' . $count, $hari);
                    $spreadSheet->getActiveSheet()->setCellValue('B' . $count, $data->attendee_date);
                    $spreadSheet->getActiveSheet()->setCellValue('C' . $count, $data->schedule_in . ' - ' . $data->schedule_out);
                    $spreadSheet->getActiveSheet()->setCellValue('D' . $count, $data->attendee_time_in);
                    $spreadSheet->getActiveSheet()->setCellValue('E' . $count, $data->attendee_time_out);
                    $spreadSheet->getActiveSheet()->setCellValue('F' . $count, $data->late_duration);
                    $spreadSheet->getActiveSheet()->setCellValue('G' . $count, $data->pulang_cepat);
                    $spreadSheet->getActiveSheet()->setCellValue('H' . $count, $data->lembur);
                    $spreadSheet->getActiveSheet()->setCellValue('I' . $count, $data->multiplikasi);
                    $spreadSheet->getActiveSheet()->setCellValue('J' . $count, $data->jam_efektif);
                    $spreadSheet->getActiveSheet()->setCellValue('K' . $count, $data->alasan);
                    $spreadSheet->getActiveSheet()->setCellValue('L' . $count, $data->keterangan);

                    $count = $count + 1;
                }
            } else {
                // if get all by customer
                $spreadSheet->getActiveSheet()->getDefaultColumnDimension()->setWidth(20);
                $spreadSheet->getActiveSheet()->setCellValue('A1', 'Data Absensi Karyawan PT. Kreasiboga Primatama ');
                $spreadSheet->getActiveSheet()->setCellValue('A2', 'Perusahaan ');
                $spreadSheet->getActiveSheet()->setCellValue('B2', ': ' . $user->customer_name);
                $spreadSheet->getActiveSheet()->setCellValue('A3', 'Periode ');
                $spreadSheet->getActiveSheet()->setCellValue('B3', ': ' . date('d F Y', strtotime($r->from)) . ' s/d ' . date('d F Y', strtotime($r->to)));

                $spreadSheet->getActiveSheet()->setCellValue('A5', 'NIP');
                $spreadSheet->getActiveSheet()->setCellValue('B5', 'Nama');
                $spreadSheet->getActiveSheet()->setCellValue('C5', 'Hari');
                $spreadSheet->getActiveSheet()->setCellValue('D5', 'Tanggal');
                $spreadSheet->getActiveSheet()->setCellValue('E5', 'Jadwal Masuk');
                $spreadSheet->getActiveSheet()->setCellValue('F5', 'Absensi Masuk');
                $spreadSheet->getActiveSheet()->setCellValue('G5', 'Absensi Pulang');
                $spreadSheet->getActiveSheet()->setCellValue('H5', 'Terlambat');
                $spreadSheet->getActiveSheet()->setCellValue('I5', 'Pulang Cepat');
                $spreadSheet->getActiveSheet()->setCellValue('J5', 'Lembur');
                $spreadSheet->getActiveSheet()->setCellValue('K5', 'Multiplikasi');
                $spreadSheet->getActiveSheet()->setCellValue('L5', 'Jam Efektif');
                $spreadSheet->getActiveSheet()->setCellValue('M5', 'Alasan');
                $spreadSheet->getActiveSheet()->setCellValue('N5', 'Keterangan');

                $count = 6;
                foreach ($customer_data as $data) {
                    $hari = '';
                    if ($data->day == 'Monday') {
                        $hari = 'Senin';
                    } else if ($data->day == 'Tuesday') {
                        $hari = 'Selasa';
                    } else if ($data->day == 'Wednesday') {
                        $hari = 'Rabu';
                    } else if ($data->day == 'Thursday') {
                        $hari = 'Kamis';
                    } else if ($data->day == 'Friday') {
                        $hari = 'Jumat';
                    } else if ($data->day == 'Saturday') {
                        $hari = 'Sabtu';
                    } else if ($data->day == 'Sunday') {
                        $hari = 'Minggu';
                    }

                    $spreadSheet->getActiveSheet()->setCellValue('A' . $count, $data->nik);
                    $spreadSheet->getActiveSheet()->setCellValue('B' . $count, $data->profile_name);
                    $spreadSheet->getActiveSheet()->setCellValue('C' . $count, $hari);
                    $spreadSheet->getActiveSheet()->setCellValue('D' . $count, $data->attendee_date);
                    $spreadSheet->getActiveSheet()->setCellValue('E' . $count, ($data->keterangan != 'OFF' ? $data->schedule_in . ' - ' . $data->schedule_out : 'OFF'));
                    $spreadSheet->getActiveSheet()->setCellValue('F' . $count, $data->attendee_time_in);
                    $spreadSheet->getActiveSheet()->setCellValue('G' . $count, $data->attendee_time_out);
                    $spreadSheet->getActiveSheet()->setCellValue('H' . $count, $data->late_duration);
                    $spreadSheet->getActiveSheet()->setCellValue('I' . $count, $data->pulang_cepat);
                    $spreadSheet->getActiveSheet()->setCellValue('J' . $count, $data->lembur);
                    $spreadSheet->getActiveSheet()->setCellValue('K' . $count, $data->multiplikasi);
                    $spreadSheet->getActiveSheet()->setCellValue('L' . $count, $data->jam_efektif);
                    $spreadSheet->getActiveSheet()->setCellValue('M' . $count, $data->alasan);
                    $spreadSheet->getActiveSheet()->setCellValue('N' . $count, $data->keterangan);

                    $count = $count + 1;
                }
            }


            // check folder is exists
            if (!File::isDirectory(base_path('public/excel'))) {
                // if not exists then create folder
                File::makeDirectory(base_path('public/excel'));
            }

            if (!File::isDirectory(base_path('public/excel/kehadiran'))) {
                File::makeDirectory(base_path('public/excel/kehadiran'));
            }

            $Excel_writer = new Xls($spreadSheet);
            $path = base_path('public/excel/kehadiran/rp_kehadiran_') . str_replace(' ', '_', ($r->has('users_id') ? $user->profile_name : $user->customer_name)) . '_tgl_' . $r->from . '_sd_' . $r->to . '.xls';
            $Excel_writer->save($path);
            // exit();
        } catch (Exception $e) {
            return;
        }
    }

    // export daftar kehadiran
    public function exportData(Request $r)
    {
        $data = (new Attendee)->getDataForExport($r);

        // get late duration
        foreach ($data as $key => $value) {
            $value->day = str_replace(' ', '', $value->day);
            $value->keterangan = strtoupper($value->keterangan);
            $value->alasan = strtoupper($value->alasan);
            if ($value->attendee_time_in > $value->schedule_in) {
                $value->late_duration = $value->late_duration;
            } else {
                $value->late_duration = '';
            }
            if ($value->keterangan == null && $value->alasan == null && $value->attendee_time_in == null && $value->attendee_time_out == null || $value->keterangan == null && $value->alasan == null && $value->attendee_time_in != null && $value->attendee_time_out == null) {
                $value->alasan = 'M';
            }
            if ($value->day == 'Saturday' && $value->schedule_in == '00:00:00' && $value->schedule_out == '00:00:00' || $value->day == 'Sunday' && $value->schedule_in == '00:00:00' && $value->schedule_out == '00:00:00') {
                $value->keterangan = 'OFF';
                $value->alasan = 'OFF';
            }

            if (strtoupper($value->schedule_name) == 'OFF') {
                $value->keterangan = 'OFF';
                $value->alasan = 'OFF';
            }

            // if user schedule in is 00:00:00 then
            if ($value->schedule_in == '00:00:00') {
                $value->late_duration = '';
            }

            if (str_contains($value->pulang_cepat, '-')) {
                $value->pulang_cepat = '00:00:00';
            }
            if (str_contains($value->lembur, '-')) {
                $value->lembur = '00:00:00';
            }
            if (str_contains($value->multiplikasi, '-')) {
                $value->multiplikasi = '00:00:00';
            }
        }
        // return $data;

        if ($r->has('users_id')) {
            $user = Attendee::leftJoin('profiles', 'profiles.users_id', '=', 'attendance.users_id')
                ->leftJoin('placement', 'placement.users_id', '=', 'attendance.users_id')
                ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
                ->where('attendance.users_id', $r->users_id)
                ->select('profiles.profile_name', 'profiles.nik', 'mst_customer.customer_name')
                ->orderBy('attendance.id', 'DESC')->first();
            // return $data;
        } else {
            $user = Attendee::leftJoin('profiles', 'profiles.users_id', '=', 'attendance.users_id')
                ->leftJoin('placement', 'placement.users_id', '=', 'attendance.users_id')
                ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
                ->where('mst_customer.customer_code', $r->customer)
                ->select('mst_customer.customer_name')->first();
        }

        // export excel
        $this->ExportExcel($user, $data, $r);
        // setup filename
        $this->return = array_merge((array)$this->return, [
            'data' => url('excel/kehadiran/rp_kehadiran_' . str_replace(' ', '_', ($r->has('users_id') ? $user->profile_name : $user->customer_name)) . '_tgl_' . $r->from . '_sd_' . $r->to . '.xls')
        ]);

        return response()->json($this->return, $this->return['code']);
    }

    // summary report
    public function summary(Request $r)
    {
        try {
            // get data summary
            $data = (new Attendee)->getSummary($r);

            // get schedule
            $getUsersId = User::selectRaw('profiles.nik, profiles.profile_name, placement.users_id')
                ->leftjoin('placement', 'placement.users_id', '=', 'users.id')
                ->leftjoin('profiles', 'profiles.users_id', '=', 'users.id')
                ->where('placement.customer_code', $r->customer_code)
                ->where('users.status', 1)
                ->get();
            foreach ($getUsersId as $key => $value) {
                $dates = DB::select(
                    "SELECT
                            to_char(CURRENT_DATE + i, 'Day') AS day,
                            (CURRENT_DATE + i) AS date
                            FROM generate_series(DATE '" . $r->dateFrom . "'- CURRENT_DATE, 
                            DATE '" . $r->dateTo . "' - CURRENT_DATE ) i"
                );

                foreach ($dates as $key => $val) {
                    $schedule[] = DB::select(
                        "SELECT
                            '$val->day' AS day,
                            '$val->date' AS attendee_date
                            FROM schedule
                            LEFT JOIN site_schedule ON site_schedule.schedule_code = schedule.schedule_code
                            LEFT JOIN holiday ON holiday.holiday_date = '$val->date'
                            WHERE schedule.users_id = $value->users_id
                            AND site_schedule.customer_code = '$r->customer_code'
                            AND site_schedule.day = '" . str_replace(' ', '', $val->day) . "'"
                    );
                }
            }

            // count total days between start and end date
            // $start = strtotime($r->dateFrom);
            // $end = strtotime($r->dateTo);

            // $count = 0;

            // while (date('Y-m-d', $start) < date('Y-m-d', $end)) {
            //     $start = strtotime("+1 day", $start);
            //     $count += date('N', $start) < 6 ? 1 : 0;
            // }

            // echo $count;
            // return;

            if (count($data) > 0) {
                $this->return = array_merge((array)$this->return, [
                    'data' => $data
                ]);
            } else {
                throw new Exception("Data Kosong");
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'    => true,
                'message'   => $err->getMessage(),
                'code'      => 200
            ]);
        }
        return response()->json($this->return, $this->return['code']);
    }

    public function exportExcelSummary($customer, $customer_data, $r)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');
        try {
            $spreadSheet = new Spreadsheet();
            $spreadSheet->getActiveSheet()->getDefaultColumnDimension()->setWidth(20);
            $spreadSheet->getActiveSheet()->setCellValue('A1', 'Perusahaan');
            $spreadSheet->getActiveSheet()->setCellValue('B1', ': ' . $customer->customer_name);

            $spreadSheet->getActiveSheet()->setCellValue('A3', 'NIP');
            $spreadSheet->getActiveSheet()->setCellValue('B3', 'Nama');
            $spreadSheet->getActiveSheet()->setCellValue('C3', 'Total Hari Kerja');
            $spreadSheet->getActiveSheet()->setCellValue('D3', 'Total Hari Terlambat');

            $count = 4;
            foreach ($customer_data as $data) {
                $spreadSheet->getActiveSheet()->setCellValue('A' . $count, $data->nik);
                $spreadSheet->getActiveSheet()->setCellValue('B' . $count, $data->profile_name);
                $spreadSheet->getActiveSheet()->setCellValue('C' . $count, $data->total_hari);
                $spreadSheet->getActiveSheet()->setCellValue('D' . $count, $data->total_terlambat);

                $count = $count + 1;
            }

            // check folder is exists
            if (!File::isDirectory(base_path('public/excel'))) {
                // if not exists then create folder
                File::makeDirectory(base_path('public/excel'));
            }
            if (!File::isDirectory(base_path('public/excel/summary'))) {
                File::makeDirectory(base_path('public/excel/summary'));
            }

            $Excel_writer = new Xls($spreadSheet);
            $path = base_path('public/excel/summary/rp_summary_') . str_replace(' ', '_', $customer->customer_name) . '_tgl_' . $r->dateFrom . '_sd_' . $r->dateTo . '.xls';
            $Excel_writer->save($path);
            // exit();
        } catch (Exception $e) {
            return;
        }
    }

    public function exportDataSummary(Request $r)
    {
        // get data for export summary
        $data = (new Attendee)->getExportDataSummary($r);

        $customer = MasterCustomer::select('customer_name')
            ->where('customer_code', $r->customer_code)
            ->first();

        // export excel
        $this->exportExcelSummary($customer, $data, $r);
        // setup filename
        $this->return = array_merge((array)$this->return, [
            'data' => url('excel/summary/rp_summary_' . str_replace(' ', '_', $customer->customer_name) . '_tgl_' . $r->dateFrom . '_sd_' . $r->dateTo . '.xls')
        ]);

        return response()->json($this->return, $this->return['code']);
    }

    // download format excel for upload schedule via file excel
    public function generateTemplate($users)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');
        try {
            $spreadSheet = new Spreadsheet();
            // workhsheet 1
            $spreadSheet->getActiveSheet()->setTitle("upload_kehadiran");
            $spreadSheet->getActiveSheet()->getDefaultColumnDimension()->setWidth(14);
            $spreadSheet->getActiveSheet()->setCellValue('A1', 'users_id');
            $spreadSheet->getActiveSheet()->setCellValue('B1', 'nama');
            $spreadSheet->getActiveSheet()->setCellValue('C1', 'hari');
            $spreadSheet->getActiveSheet()->setCellValue('D1', 'tanggal');
            $spreadSheet->getActiveSheet()->setCellValue('E1', 'jam_masuk');
            $spreadSheet->getActiveSheet()->setCellValue('F1', 'jam_pulang');
            $spreadSheet->getActiveSheet()->setCellValue('G1', 'jadwal');
            $spreadSheet->getActiveSheet()->setCellValue('H1', 'keterangan');


            // worksheet 2
            $sheet_2 = $spreadSheet->createSheet();
            $sheet_2->setTitle("List Karyawan");

            // list user
            $sheet_2->setCellValue('A1', 'users_id');
            $sheet_2->setCellValue('B1', 'nama_user');
            $count = 2;
            foreach ($users as $d) {
                $sheet_2->setCellValue('A' . $count, $d->username);
                $sheet_2->setCellValue('B' . $count, $d->profile_name);

                $count = $count + 1;
            }

            // check folder is exists
            if (!File::isDirectory(base_path('public/excel'))) {
                // if not exists then create folder
                File::makeDirectory(base_path('public/excel'));
            }

            if (!File::isDirectory(base_path('public/excel/format'))) {
                File::makeDirectory(base_path('public/excel/format'));
            }

            $Excel_writer = new Xls($spreadSheet);
            $path = base_path('public/excel/format/format_kehadiran.xls');
            $Excel_writer->save($path);
            $this->return = array_merge((array)$this->return, [
                'data' => url('excel/format/format_kehadiran.xls')
            ]);
            // exit();
        } catch (Exception $e) {
            return;
        }
    }

    public function exportTemplate(Request $r)
    {
        $users = User::leftJoin('profiles as p', 'p.users_id', '=', 'users.id')
        ->leftJoin('placement as plc', 'plc.users_id', '=', 'users.id')
        ->select('p.profile_name', 'users.username')
        ->where('users.deleted_at', null)
        ->where('users.deleted_at', null)
        ->where('plc.customer_code', $r->customer)
        ->get();

        $this->generateTemplate($users);

        // setup filename
        $this->return = array_merge((array)$this->return, [
            'data' => url('excel/format/format_kehadiran.xls')
        ]);

        return response()->json($this->return, $this->return['code']);
    }

    // insert upload kehadiran
    public function uploadAttendee(Request $r)
    {
        unset($r['appAccess']);
        foreach ($r->post() as $key => $val) {
            $user = User::selectRaw('id')->where('username', $val['users_id'])->first();
            if ($user) { 
                $customer = Placement::selectRaw('customer_code')->where('users_id', $user->id)->first();
            } else {
                $customer = null; // Jika user tidak ditemukan, hindari error
            }


            if (strtoupper($val['day']) == "SENIN") {
                $val['day'] = "Monday";
            } else if (strtoupper($val['day']) == "SELASA") {
                $val['day'] = "Tuesday";
            } else if (strtoupper($val['day']) == "RABU") {
                $val['day'] = "Wednesday";
            } else if (strtoupper($val['day']) == "KAMIS") {
                $val['day'] = "Thursday";
            } else if (strtoupper($val['day']) == "JUMAT") {
                $val['day'] = "Friday";
            } else if (strtoupper($val['day']) == "SABTU") {
                $val['day'] = "Saturday";
            } else if (strtoupper($val['day']) == "MINGGU") {
                $val['day'] = "Sunday";
            }
            // return $user;
            $data = [
                'users_id' => $user['id'],
                'customer_code' => $customer['customer_code'],
                'day' => $val['day'],
                'attendee_date' => $val['attendee_date'],
                'attendee_time_in' => $val['attendee_time_in'],
                'attendee_time_out' => $val['attendee_time_out'],
                'workhour_code' => strtolower($val['workhour_code']),
                'absence_ref_desc' => $val['absence_ref_desc'],
                'created_by' => $val['created_by'],
            ];
            $add = (new Attendee)->add($data);
        }
        if ($add) {
            return response()->json([
                'status' => true,
                'message' => 'Berhasil',
                'data'  => [],
                'code' => 200
            ]);
        } else {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Gagal menambahkan jadwal',
                'code' => 401
            ]);
        }
    }

    // update kehadiran via web
    public function updateViaWeb(Request $r)
    {
        $data = [
            'attendee_time_out' => date('H:i:s', strtotime($r->attendee_time_out)),
            'absence_ref_desc' => $r->absence_ref_desc,
        ];

        $save = (new Attendee)->edit($data, $r->id);

        if ($save) {
            return response()->json([
                'status' => true,
                'message' => 'Berhasil',
                'data'  => [],
                'code' => 200
            ]);
        } else {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Gagal menambahkan jadwal',
                'code' => 401
            ]);
        }
    }


    public function delete(Request $r)
    {
        if ($r->id == null) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Data tidak ditemukan',
                'code' => 400
            ]);
        }
        // proses soft delete
        if (!($sql = (new Attendee)->del($r->id))) {
            // if failed
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Gagal menghapus data',
                'code' => 401
            ]);
        } else {
            // if success
            return response()->json([
                'status' => true,
                'message' => 'Berhasil!',
                'data'  => [],
                'code'  => 200
            ], 200);
        }
    }
}