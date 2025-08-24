<?php

namespace App\Http\Controllers\Transactions;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterTarget, MasterVisitPlan, MasterCustomer, MasterOutlet};
use App\Models\Transaction\{MorningMeeting, Visit, Placement, Profiles};
use App\Models\User\{User};

// get library of process
use Illuminate\Http\Request;
use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\{DB, Validator, Log, File};

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\{Border, Fill, Alignment};
use Illuminate\Support\Facades\Storage;

class MorningMeetingController extends Controller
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
            // get data visit join users
            $data = (new MorningMeeting)->getShowAll();

            // get images in
            foreach ($data as $key => $value) {
                $value->img_in = url('morningMeeting/' . $value->img_in);
            }

            // // get images out
            // foreach ($data as $key => $value) {
            //     $value->img_out = url('visit/' . $value->img_out);
            // }

            // reverse date format to dmy
            foreach ($data as $key => $value) {
                $value->mm_date = date('d-m-Y', strtotime($value->mm_date));
            }

            foreach ($data as $key => $value) {
                $value->images = url('morningMeeting/' . $value->images);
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

    public function add(Request $request)
    {
        // Validasi Data
        $validator = Validator::make($request->all(), [
            'users_id'        => 'required|integer',
            'mm_time_in'      => 'nullable|date_format:H:i:s',
            'mm_latitude_in'  => 'required|string|max:255',
            'mm_longitude_in' => 'required|string|max:255',
            'images_in'       => 'required|string|max:512',
            'status_kehadiran' => 'nullable|string|max:255',
            'created_by'      => 'nullable|integer',
        ]);

        // Jika validasi gagal, kembalikan error
        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
                'code'    => 400
            ], 400);
        }

        try {
            $users_id       = $request->input('users_id');
            $mm_date        = Carbon::now()->toDateString(); // Set tanggal hari ini
            $mm_time_in     = $request->input('mm_time_in', Carbon::now()->toTimeString());
            $mm_latitude_in = $request->input('mm_latitude_in');
            $mm_longitude_in = $request->input('mm_longitude_in');
            $images_in      = $request->input('images_in');
            $status_kehadiran = $request->input('status_kehadiran');

            // Cek apakah pengguna sudah melakukan morning meeting hari ini
            $existingMeeting = MorningMeeting::where('users_id', $users_id)
                ->whereDate('mm_date', $mm_date)
                ->first();

            if ($existingMeeting) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Anda sudah melakukan morning meeting hari ini.',
                    'code'    => 400
                ], 400);
            }

            // Simpan data morning meeting hanya jika belum ada di hari yang sama
            MorningMeeting::insert([
                'users_id'         => $users_id,
                'mm_date'          => $mm_date,
                'mm_time_in'       => $mm_time_in,
                'mm_latitude_in'   => $mm_latitude_in,
                'mm_longitude_in'  => $mm_longitude_in,
                'images_in'        => $images_in,
                'status_kehadiran' => $status_kehadiran,
                'created_by'       => $request->input('created_by'),
                'created_at'       => Carbon::now(),
                'updated_at'       => Carbon::now(),
            ]);

            return response()->json([
                'status'  => true,
                'message' => 'Data morning meeting berhasil disimpan.',
                'code'    => 200
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Gagal menyimpan data',
                'error'   => $e->getMessage(),
                'code'    => 500
            ], 500);
        }
    }



    public function checkVisit(Request $request)
    {
        $users_id = $request->query('users_id');
        $mm_date = $request->query('mm_date');

        $totalVisit = MorningMeeting::where('users_id', $users_id)
            ->whereDate('mm_date', $mm_date)
            ->count();

        return response()->json([
            'status' => true,
            'total_visit' => $totalVisit
        ])->header('Access-Control-Allow-Origin', '*'); // Tambahkan header ini jika perlu
    }

    public function getById($id)
    {
        try {
            // get data Visit by id
            $data = MorningMeeting::find($id);
            $data['images'] = url('morningMeeting/' . $data['images']);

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



    // public function getByUserId($users_id)
    // {
    //     try {
    //         // get data users with morning meeting info
    //         $data = MorningMeeting::leftJoin('users', 'users.id', '=', 'morning_meeting.users_id')
    //             ->leftJoin('user_roles', 'user_roles.users_id', '=', 'users.id')
    //             ->leftJoin('mst_roles', 'mst_roles.id', '=', 'user_roles.mst_roles_id')
    //             ->leftJoin('placement', 'placement.users_id', '=', 'users.id')
    //             ->leftJoin('placement_departemen AS pd', 'pd.users_id', '=', 'users.id')
    //             ->leftJoin('mst_departemen', 'mst_departemen.departemen_code', '=', 'pd.departemen_code')
    //             ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
    //             ->leftJoin('profiles', 'profiles.users_id', '=', 'users.id')
    //             ->select(
    //                 'users.id',
    //                 'users.email',
    //                 'users.status',
    //                 'users.username',
    //                 'mst_customer.customer_name',
    //                 'mst_departemen.departemen_name',
    //                 'profiles.profile_name',
    //                 'profiles.profile_gender',
    //                 'profiles.nik',
    //                 'morning_meeting.mm_longitude_in',
    //                 'morning_meeting.mm_date',
    //                 'morning_meeting.mm_time_in',
    //                 'morning_meeting.mm_latitude_in',
    //                 'morning_meeting.status_kehadiran'
    //             )
    //             ->where('users.id', $users_id)
    //             ->whereDate('morning_meeting.mm_date', Carbon::today()) // Filter berdasarkan tanggal hari ini
    //             ->whereNull('users.deleted_at')
    //             ->orderByDesc('users.id')
    //             ->first();

    //         if ($data) {
    //             $this->return = array_merge((array)$this->return, [
    //                 'data' => $data
    //             ]);
    //         } else {
    //             throw new Exception("Data Kosong");
    //         }
    //     } catch (\Throwable $err) {
    //         $this->return = array_merge((array)$this->return, [
    //             'status'    => false,
    //             'message'   => $err->getMessage(),
    //             'code'      => 200
    //         ]);
    //     }
    //     return response()->json($this->return, $this->return['code']);
    // }

    public function getByUserId($user_id)
    {
        try {
            // Get data users with morning meeting status
            $data = MorningMeeting::leftJoin('users', 'users.id', '=', 'morning_meeting.users_id')
                ->leftJoin('profiles', 'profiles.users_id', '=', 'users.id')
                ->leftJoin('user_customer_placement', 'user_customer_placement.users_id', '=', 'users.id')
                ->leftJoin('mst_customer_placement', 'mst_customer_placement.placement_code', '=', 'user_customer_placement.placement_code')
                ->select(
                    'users.id AS users_id',
                    'profiles.profile_name',
                    'profiles.nik',
                    'mst_customer_placement.customer_placement',
                    'morning_meeting.status_kehadiran',
                    'morning_meeting.mm_date',
                    'morning_meeting.mm_time_in'
                )
                ->where('users.id', $user_id) // Filter berdasarkan user_id
                ->whereNull('users.deleted_at')
                ->whereDate('morning_meeting.mm_date', '=', Carbon::now()->toDateString()) // Filter berdasarkan tanggal hari ini
                ->get();

            // Jika data meeting kosong, ambil data user saja
            if ($data->isEmpty()) {
                $userData = DB::table('users')
                    ->leftJoin('profiles', 'profiles.users_id', '=', 'users.id')
                    ->leftJoin('user_customer_placement', 'user_customer_placement.users_id', '=', 'users.id')
                    ->leftJoin('mst_customer_placement', 'mst_customer_placement.placement_code', '=', 'user_customer_placement.placement_code')
                    ->select(
                        'users.id AS users_id',
                        'profiles.profile_name',
                        'profiles.nik',
                        'mst_customer_placement.customer_placement'
                    )
                    ->where('users.id', $user_id)
                    ->whereNull('users.deleted_at')
                    ->first();

                return response()->json([
                    'status' => true,
                    'data' => $userData ? [$userData] : [],
                    'message' => 'Belum Melakukan Morning Meeting'
                ], 200);
            }

            return response()->json([
                'status' => true,
                'data' => $data
            ], 200);
        } catch (\Throwable $err) {
            return response()->json([
                'status' => false,
                'message' => $err->getMessage()
            ], 500);
        }
    }




    // get by tanggal
    //DATA VISIT
    public function getRekapMeetingByDate(Request $request)
    {
        try {
            $from = $request->input('from');
            $to = $request->input('to');
            $usersId = $request->input('users_id');

            // Parsing tanggal menggunakan Carbon
            try {
                $fromParsed = Carbon::parse($from)->format('Y-m-d');
                $toParsed = Carbon::parse($to)->format('Y-m-d');
            } catch (\Exception $e) {
                return response()->json([
                    'status' => false,
                    'message' => 'Format tanggal tidak valid. Gunakan format: YYYY-MM-DD.',
                    'code' => 400
                ], 400);
            }

            // Query untuk mengambil data visit
            $query = "
            SELECT
                morning_meeting.id,
                profiles.nik,
                profiles.profile_name, 
                morning_meeting.mm_date, 
                morning_meeting.users_id, 
                morning_meeting.mm_time_in, 
                morning_meeting.mm_latitude_in, 
                morning_meeting.mm_longitude_in, 
                morning_meeting.images_in,  
                morning_meeting.status_kehadiran,
                mst_customer.customer_code,
                mst_customer_placement.customer_placement
            FROM morning_meeting
            LEFT JOIN profiles ON profiles.users_id = morning_meeting.users_id
            LEFT JOIN placement ON placement.users_id = morning_meeting.users_id
            LEFT JOIN mst_customer ON mst_customer.customer_code = placement.customer_code
            LEFT JOIN user_customer_placement ON user_customer_placement.users_id = morning_meeting.users_id
            LEFT JOIN mst_customer_placement ON mst_customer_placement.placement_code = user_customer_placement.placement_code
            WHERE morning_meeting.mm_date BETWEEN ? AND ?
            AND morning_meeting.deleted_at IS NULL
        ";

            // Jika users_id diberikan, tambahkan ke query
            $bindings = [$fromParsed, $toParsed];
            if ($usersId) {
                $query .= " AND morning_meeting.users_id = ?";
                $bindings[] = $usersId;
            }

            $query .= " ORDER BY morning_meeting.mm_date DESC";

            $data = DB::select($query, $bindings);

            // Logging untuk debugging
            Log::info('Query Data:', ['query' => $query, 'bindings' => $bindings]);
            Log::info('Data Result:', $data);

            // Mapping data agar images_morning_meting_in menjadi URL lengkap
            $data = array_map(function ($item) {
                $item->img_in = !empty($item->images_in) ? url('morningMeeting/' . ltrim($item->images_in, '/')) : null;
                return $item;
            }, $data);

            return response()->json([
                'status' => true,
                'data' => $data,
                'message' => count($data) ? 'Data ditemukan' : 'Data tidak ditemukan',
            ], 200);
        } catch (\Throwable $err) {
            Log::error('Error getRekapmorning_meetingByDate: ' . $err->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Terjadi kesalahan pada server',
                'code' => 500
            ], 500);
        }
    }

    public function getVisitByPeriode(Request $r)
    {
        try {
            // Validasi input
            $validator = Validator::make($r->all(), [
                'users_id' => 'required|integer',
                'start'    => 'required|date',
                'end'      => 'required|date',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => $validator->errors()->first(),
                    'code' => 200
                ], 200);
            }

            // Ambil data visit dengan join ke tabel outlets
            $visits = Visit::select(
                'visit.id',
                'visit.users_id',
                'visit.outlet_code',
                'mst_outlet.outlet_name', // Ambil nama outlet dari tabel mst_outlet
                'visit.target_code',
                'visit.mm_date',
                'visit.mm_time_in',
                'visit.images_visit_in',
                'visit.keterangan',
                'visit.activity',
                'visit.pic_outlet',
                'visit.total_visit',
                'visit.status_kehadiran',
                'visit.persentase'
            )
                ->leftJoin('mst_outlet', 'mst_outlet.outlet_code', '=', 'visit.outlet_code') // Join dengan tabel outlets
                ->where('visit.users_id', $r->users_id)
                ->whereBetween('visit.mm_date', [$r->start, $r->end])
                ->orderBy('visit.mm_date', 'asc')
                ->get()
                ->map(function ($item) {
                    // Pastikan gambar memiliki URL lengkap
                    if (!empty($item->images_visit_in)) {
                        $item->images_visit_in = url('Visit/' . $item->images_visit_in);
                    }
                    return $item;
                });

            if ($visits->isEmpty()) {
                throw new Exception("Data Kosong");
            }

            return response()->json([
                'status' => true,
                'message' => 'Data ditemukan',
                'data' => $visits,
                'code' => 200
            ], 200);
        } catch (\Throwable $err) {
            return response()->json([
                'status' => false,
                'message' => $err->getMessage(),
                'code' => 200
            ], 200);
        }
    }

    public function upload(Request $r)
    {
        try {
            if (!File::isDirectory(base_path('public/morningMeeting'))) {
                //MAKA FOLDER TERSEBUT AKAN DIBUAT
                File::makeDirectory(base_path('public/morningMeeting'));
            }

            // convert base64 to image
            if (!file_put_contents(base_path('public/morningMeeting/' . $r->name), base64_decode($r->img))) {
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

    public function ExportExcel($user, $meetingData, $r)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');

        try {
            $spreadSheet = new Spreadsheet();
            $sheet = $spreadSheet->getActiveSheet();
            $sheet->getDefaultColumnDimension()->setWidth(20);


            // Informasi User
            $sheet->setCellValue('A1', 'NIK');
            $sheet->setCellValue('A2', 'Nama');
            $sheet->setCellValue('A3', 'Perusahaan');
            $sheet->setCellValue('B1', ': ' . ($user->nik ?? '-'));
            $sheet->setCellValue('B2', ': ' . ($user->profile_name ?? '-'));
            $sheet->setCellValue('B3', ': ' . ($user->customer_name ?? '-'));

            // Header Data Visit
            $headerRow = 5;
            $sheet->setCellValue('A' . $headerRow, 'Tanggal');
            $sheet->setCellValue('B' . $headerRow, 'Jam Meeting');
            $sheet->setCellValue('C' . $headerRow, 'Photo');
            $sheet->setCellValue('D' . $headerRow, 'Status Kehadiran');
            $sheet->setCellValue('E' . $headerRow, 'Lokasi');

            // Isi Data Visit
            $row = $headerRow + 1;
            foreach ($meetingData as $data) {
                $sheet->setCellValue('A' . $row, $data->mm_date ?? '-');
                $sheet->setCellValue('B' . $row, $data->mm_time_in ?? '-');
                // $sheet->setCellValue('C' . $row, url('morningMeeting/' . ($data->images_in ?? '')));
                // Hyperlink untuk Photo
                if (!empty($data->images_in)) {
                    $photoUrl = \URL::to('morningMeeting/' . $data->images_in);
                    $photoUrl = str_replace('"', '""', $photoUrl); // Escape karakter kutip ganda
                    $sheet->getCell('C' . $row)->setValue("=HYPERLINK(\"$photoUrl\", \"Lihat Foto\")");
                } else {
                    $sheet->setCellValue('C' . $row, '-');
                }

                $sheet->setCellValue('D' . $row, $data->status_kehadiran ?? '-');

                if (!empty($data->mm_latitude_in) && !empty($data->mm_longitude_in)) {
                    // Buat URL lokasi
                    $lokasiUrl = "https://www.google.com/maps?q={$data->mm_latitude_in},{$data->mm_longitude_in}";
                    $lokasiUrl = str_replace('"', '""', $lokasiUrl); // Escape karakter kutip ganda

                    // Set Hyperlink
                    $sheet->setCellValue('E' . $row, "=HYPERLINK(\"$lokasiUrl\", \"Lihat Lokasi\")");
                } else {
                    $sheet->setCellValue('E' . $row, '-');
                }

                $row++;
            }

            // // AUTO-SIZE untuk Semua Kolom
            // foreach (range('A', 'E') as $columnID) {
            //     $sheet->getColumnDimension($columnID)->setAutoSize(true);
            //     $sheet->getColumnDimension($columnID)->setWidth(5);

            // }

            // Pastikan folder tersedia
            if (!File::isDirectory(base_path('public/excel/morning_meeting'))) {
                File::makeDirectory(base_path('public/excel/morning_meeting'), 0777, true, true);
            }

            // Format Nama File
            $fileName = '_rp_morning_meeting_' . str_replace(' ', '_', $user->profile_name) . '_tgl_' . $r->from . '_sd_' . $r->to . '.xlsx';
            $path = base_path('public/excel/morning_meeting/' . $fileName);

            // Simpan Excel
            $Excel_writer = new Xlsx($spreadSheet);
            $Excel_writer->save($path);

            return $fileName;
        } catch (Exception $e) {
            return false;
        }
    }



    public function exportData(Request $r)
    {
        // Validasi input
        if (!$r->has('users_id') || empty($r->users_id)) {
            return response()->json(['code' => 400, 'message' => 'users_id wajib diberikan'], 400);
        }
        if (!$r->has('from') || !$r->has('to') || empty($r->from) || empty($r->to)) {
            return response()->json(['code' => 400, 'message' => 'Rentang tanggal (from dan to) wajib diberikan'], 400);
        }

        try {
            $from = Carbon::parse($r->from)->format('Y-m-d');
            $to = Carbon::parse($r->to)->format('Y-m-d');
        } catch (Exception $e) {
            return response()->json(['code' => 400, 'message' => 'Format tanggal tidak valid. Gunakan format YYYY-MM-DD'], 400);
        }

        $user = Profiles::leftJoin('placement', 'placement.users_id', '=', 'profiles.users_id')
            ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
            ->where('profiles.users_id', $r->users_id)
            ->select('profiles.*', 'mst_customer.customer_name')
            ->first();

        if (!$user) {
            return response()->json(['code' => 404, 'message' => 'User tidak ditemukan untuk users_id: ' . $r->users_id], 404);
        }

        $meetingData = MorningMeeting::leftJoin('profiles', 'profiles.users_id', '=', 'morning_meeting.users_id')
            ->leftJoin('placement', 'placement.users_id', '=', 'morning_meeting.users_id')
            ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
            ->select(
                'morning_meeting.mm_date',
                'morning_meeting.mm_time_in',
                'morning_meeting.images_in',
                'morning_meeting.status_kehadiran',
                'morning_meeting.mm_latitude_in',
                'morning_meeting.mm_longitude_in'
            )
            ->where('morning_meeting.users_id', $r->users_id)
            ->whereBetween('morning_meeting.mm_date', [$from, $to])
            ->whereNull('morning_meeting.deleted_at')
            ->orderBy('morning_meeting.mm_date', 'asc')
            ->orderBy('morning_meeting.mm_time_in', 'asc')
            ->get();

        $fileName = $this->ExportExcel($user, $meetingData, $r);

        if (!$fileName) {
            return response()->json(['code' => 500, 'message' => 'Gagal membuat file Excel'], 500);
        }

        return response()->json([
            'code' => 200,
            'message' => 'Export berhasil',
            'data' => url('excel/morning_meeting/' . $fileName)
        ]);
    }

    // summary report
    public function getReportMeeting(Request $request)
    {
        try {
            $customer = $request->input('customer_code');
            $dateFrom = $request->input('dateFrom');
            $dateTo = $request->input('dateTo');

            if (!$customer) {
                return response()->json([
                    'status' => false,
                    'message' => 'Perusahaan harus dipilih',
                    'code' => 400
                ], 400);
            }

            $query = MorningMeeting::leftJoin('profiles', 'profiles.users_id', '=', 'morning_meeting.users_id')
                ->leftJoin('placement', 'placement.users_id', '=', 'morning_meeting.users_id')
                ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
                ->leftJoin('user_customer_placement', 'user_customer_placement.users_id', '=', 'morning_meeting.users_id')
                ->leftJoin('mst_customer_placement', 'mst_customer_placement.placement_code', '=', 'user_customer_placement.placement_code')
                ->select(
                    'morning_meeting.id',
                    'morning_meeting.users_id',
                    'profiles.nik',
                    'profiles.profile_name',
                    'morning_meeting.mm_date',
                    'morning_meeting.mm_time_in',
                    'morning_meeting.status_kehadiran',
                    'mst_customer.customer_code',
                    'mst_customer.customer_name',
                    'mst_customer_placement.customer_placement'
                )
                ->where('mst_customer.customer_code', $customer)
                ->whereNull('morning_meeting.deleted_at')
                ->when($dateFrom && $dateTo, function ($query) use ($dateFrom, $dateTo) {
                    return $query->whereBetween('morning_meeting.mm_date', [$dateFrom, $dateTo]);
                })
                ->whereRaw('morning_meeting.id = (SELECT MIN(m2.id) FROM morning_meeting m2 WHERE m2.users_id = morning_meeting.users_id AND m2.mm_date = morning_meeting.mm_date)')
                ->orderBy('morning_meeting.mm_date', 'asc')
                ->orderBy('morning_meeting.mm_time_in', 'asc')
                ->get();

            if ($query->isNotEmpty()) {
                $result = $query->map(function ($meeting) {
                    return [
                        'id'                 => $meeting->id,
                        'users_id'           => $meeting->users_id,
                        'nama'               => $meeting->profile_name,
                        'nik'                => $meeting->nik,
                        'mm_date'            => $meeting->mm_date,
                        'mm_time_in'         => $meeting->mm_time_in ? date('H:i:s', strtotime($meeting->mm_time_in)) : '-',
                        'status_kehadiran'   => $meeting->status_kehadiran,
                        'customer_code'      => $meeting->customer_code,
                        'customer_name'      => $meeting->customer_name,
                        'customer_placement' => $meeting->customer_placement
                    ];
                });

                return response()->json([
                    'status' => true,
                    'message' => 'Data ditemukan',
                    'data' => $result,
                    'code' => 200
                ], 200);
            } else {
                return response()->json([
                    'status' => false,
                    'message' => 'Data kosong',
                    'code' => 404
                ], 404);
            }
        } catch (\Throwable $err) {
            Log::error('Error getReportMeeting: ' . $err->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Terjadi kesalahan pada server: ' . $err->getMessage(),
                'code' => 500
            ], 500);
        }
    }



    public function getByCustomerCode($customer_code)
    {
        try {
            // Validasi input
            $validator = Validator::make($customer_code->all(), [
                'start'    => 'required|date',
                'end'      => 'required|date',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => $validator->errors()->first(),
                    'code' => 200
                ], 200);
            }

            // Query dengan join ke beberapa tabel
            $data = MorningMeeting::leftJoin('profiles', 'profiles.users_id', '=', 'morning_meeting.users_id')
                ->leftJoin('mst_target', 'mst_target.target_code', '=', 'morning_meeting.target_code')
                ->leftJoin('user_customer_placement', 'user_customer_placement.users_id', '=', 'morning_meeting.users_id')
                ->leftJoin('mst_customer_placement', 'mst_customer_placement.placement_code', '=', 'user_customer_placement.placement_code')
                ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'mst_customer_placement.customer_code')
                ->select(
                    'morning_meeting.id',
                    'morning_meeting.users_id',
                    'profiles.nik',
                    'profiles.profile_name AS nama',
                    'morning_meeting.mm_date',
                    'morning_meeting.mm_time_in',
                    'morning_meeting.status_kehadiran',
                    'morning_meeting.total_morning_meeting',
                    'mst_target.target_harian',
                    'morning_meeting.persentase',
                    'mst_customer_placement.placement_code',
                    'mst_customer_placement.customer_placement'
                )
                ->where('mst_customer.customer_code', $customer_code)
                ->whereNull('morning_meeting.deleted_at')
                ->whereBetween('morning_meeting.mm_date', [$customer_code->start, $customer_code->end]) // Sesuaikan input tanggal
                ->orderBy('morning_meeting.mm_date', 'ASC')
                ->orderBy('morning_meeting.mm_time_in', 'ASC')
                ->get();

            if (!$data->isEmpty()) {
                $this->return = array_merge((array)$this->return, [
                    'data' => $data
                ]);
            } else {
                throw new Exception("Data Kosong");
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'    => false,
                'message'   => $err->getMessage(),
                'code'      => 200
            ]);
        }
        return response()->json($this->return, $this->return['code']);
    }

    public function exportExcelSummary($customer, $meeting_data, $r)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');

        try {
            $spreadSheet = new Spreadsheet();
            $sheet = $spreadSheet->getActiveSheet();
            $sheet->getDefaultColumnDimension()->setWidth(20);

            // Header Informasi Perusahaan
            $sheet->setCellValue('A1', 'Perusahaan');
            $sheet->setCellValue('B1', ': ' . $customer->customer_name);

            // Header Kolom Awal (baris 3 & 4)
            $sheet->setCellValue('A3', 'NO');
            $sheet->setCellValue('B3', 'NIP');
            $sheet->setCellValue('C3', 'Nama');
            $sheet->setCellValue('D3', 'Area Coverage');

            $sheet->mergeCells('A3:A4');
            $sheet->mergeCells('B3:B4');
            $sheet->mergeCells('C3:C4');
            $sheet->mergeCells('D3:D4');

            // Ambil tanggal unik & urut
            $dates = [];
            foreach ($meeting_data as $data) {
                $dates[$data->mm_date] = true;
            }
            ksort($dates);

            $startColIndex = 5;
            foreach (array_keys($dates) as $tgl) {
                $colJam = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColIndex);
                $colMM  = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColIndex + 1);

                // Merge tanggal
                $sheet->mergeCells("{$colJam}3:{$colMM}3");
                $sheet->setCellValue("{$colJam}3", $tgl);
                $sheet->setCellValue("{$colJam}4", 'Jam Meeting');
                $sheet->setCellValue("{$colMM}4", 'Morning Meeting');

                $sheet->getStyle("{$colJam}3:{$colMM}4")
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);

                $startColIndex += 2;
            }

            // Freeze Pane: di kolom E (setelah kolom Area Coverage), baris 5
            $sheet->freezePane('E5');

            // Data user unik
            $users = [];
            foreach ($meeting_data as $data) {
                $users[$data->nik] = [
                    'nik' => $data->nik,
                    'nama' => $data->nama,
                    'area' => $data->customer_placement,
                ];
            }

            // Isi data
            $row = 5;
            $no = 1;
            foreach ($users as $nik => $user) {
                $sheet->setCellValue("A{$row}", $no++);
                $sheet->setCellValue("B{$row}", $user['nik']);
                $sheet->setCellValue("C{$row}", $user['nama']);
                $sheet->setCellValue("D{$row}", $user['area']);

                $colIndex = 5;
                foreach (array_keys($dates) as $tgl) {
                    $entry = collect($meeting_data)->first(function ($item) use ($nik, $tgl) {
                        return $item->nik == $nik && $item->mm_date == $tgl;
                    });

                    $colJam = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
                    $colMM  = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);

                    $sheet->setCellValue("{$colJam}{$row}", $entry->mm_time_in ?? '-');
                    $sheet->setCellValue("{$colMM}{$row}", $entry->status_kehadiran ?? '-');

                    $colIndex += 2;
                }

                $row++;
            }

            // Styling
            $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColIndex - 1);
            $dataRange = "A3:{$lastCol}" . ($row - 1);

            // Border semua cell
            $sheet->getStyle($dataRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

            // Background header utama (kolom NO s/d Area Coverage)
            $sheet->getStyle("A3:D4")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB('BDD7EE');

            // Background sub-header tanggal
            $sheet->getStyle("E3:{$lastCol}4")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB('FBE4D5');

            // Bold header
            $sheet->getStyle("A3:{$lastCol}4")->getFont()->setBold(true);

            // // Center alignment
            // $sheet->getStyle($dataRange)
            //     ->getAlignment()
            //     ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            //     ->setVertical(Alignment::VERTICAL_CENTER);

            // Center all cells terlebih dulu
            $sheet->getStyle($dataRange)
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);

            // Tapi kolom "Nama" (C) dibuat rata kiri
            $sheet->getStyle("C5:C" . ($row - 1))
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT);

            // Save file
            $folderPath = base_path('public/excel/meeting_summary');
            if (!File::isDirectory($folderPath)) {
                File::makeDirectory($folderPath, 0777, true, true);
            }

            $fileName = 'rp_meeting_summary_' . str_replace(' ', '_', $customer->customer_name) . '_tgl_' . $r->dateFrom . '_sd_' . $r->dateTo . '.xlsx';
            $filePath = $folderPath . '/' . $fileName;

            $writer = new Xlsx($spreadSheet);
            $writer->save($filePath);

            return $fileName;
        } catch (\Exception $e) {
            Log::error('Error saat membuat file Excel: ' . $e->getMessage());
            return null;
        }
    }


    public function exportDataSummary(Request $r)
    {
        try {
            // Ambil data dari request
            $dateFrom = $r->dateFrom;
            $dateTo = $r->dateTo;
            $customerCode = $r->customer_code;

            // Ambil data customer
            $customer = MasterCustomer::select('customer_name')
                ->where('customer_code', $customerCode)
                ->first();

            // Pastikan customer ditemukan
            if (!$customer) {
                return response()->json([
                    'code' => 404,
                    'message' => 'Customer tidak ditemukan.',
                ], 404);
            }

            // Ambil data untuk export summary
            $data = MorningMeeting::leftJoin('profiles', 'profiles.users_id', '=', 'morning_meeting.users_id')
                ->leftJoin('user_customer_placement', 'user_customer_placement.users_id', '=', 'morning_meeting.users_id')
                ->leftJoin('mst_customer_placement', 'mst_customer_placement.placement_code', '=', 'user_customer_placement.placement_code')
                ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'mst_customer_placement.customer_code')
                ->select(
                    'morning_meeting.id',
                    'morning_meeting.users_id',
                    'profiles.nik',
                    'profiles.profile_name AS nama',
                    'morning_meeting.mm_date',
                    'morning_meeting.mm_time_in',
                    'morning_meeting.status_kehadiran',
                    'mst_customer_placement.placement_code',
                    'mst_customer_placement.customer_placement'
                )
                ->where('mst_customer.customer_code', $customerCode)
                ->whereNull('morning_meeting.deleted_at')
                ->when($dateFrom && $dateTo, function ($query) use ($dateFrom, $dateTo) {
                    return $query->whereBetween('morning_meeting.mm_date', [$dateFrom, $dateTo]);
                })
                ->orderBy('morning_meeting.mm_date', 'asc')
                ->orderBy('morning_meeting.mm_time_in', 'asc')
                ->get();

            // Export ke Excel
            $fileName = $this->exportExcelSummary($customer, $data, $r);

            if (!$fileName) {
                return response()->json(['code' => 500, 'message' => 'Gagal membuat file Excel'], 500);
            }

            // Kembalikan response JSON dengan path yang benar
            return response()->json([
                'code' => 200,
                'message' => 'Export berhasil',
                'data' => url('excel/meeting_summary/' . $fileName),
            ]);
        } catch (Exception $e) {
            Log::error('Error saat melakukan export: ' . $e->getMessage());
            return response()->json(['code' => 500, 'message' => 'Terjadi kesalahan sistem'], 500);
        }
    }

    // update visit via web
    public function updateViaWeb(Request $r)
    {
        // Validasi input
        $this->validate($r, [
            'id' => 'required|exists:visit,id',
            'status_kehadiran' => 'nullable|string',
        ]);

        try {
            // Lakukan update data
            $affectedRows = DB::table('morning_meeting')->where('id', $r->id)->update([
                'status_kehadiran' => $r->status_kehadiran,
                'updated_at' => Carbon::now() // pastikan ada updated_at jika pakai timestamps
            ]);

            // Cek apakah data benar-benar diupdate
            if ($affectedRows == 0) {
                return response()->json([
                    'status' => false,
                    'message' => 'Data tidak berubah atau tidak ditemukan',
                    'code' => 400
                ], 400);
            }

            // Ambil kembali data yang sudah diupdate
            $updatedData = DB::table('morning_meeting')->where('id', $r->id)->first();

            return response()->json([
                'status' => true,
                'message' => 'Data berhasil diperbarui',
                'data' => $updatedData,
                'code' => 200
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
                'code' => 500
            ], 500);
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
        if (!($sql = (new Visit)->del($r->id))) {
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
