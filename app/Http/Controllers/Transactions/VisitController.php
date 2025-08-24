<?php

namespace App\Http\Controllers\Transactions;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterTarget, MasterVisitPlan, MasterCustomer, MasterOutlet};
use App\Models\Transaction\{MorningMeeting, Profiles, Visit, UserPlacement};
use App\Models\User\{User};

// get library of process
use Illuminate\Http\Request;
use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\{DB, Validator, File, Log, Storage};
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\{Alignment, Border, Borders, Fill};

class VisitController extends Controller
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
            $data = (new Visit)->getShowAll();

            // get images in
            foreach ($data as $key => $value) {
                $value->img_in = url('visit/' . $value->img_in);
            }

            // // get images out
            // foreach ($data as $key => $value) {
            //     $value->img_out = url('visit/' . $value->img_out);
            // }

            // reverse date format to dmy
            foreach ($data as $key => $value) {
                $value->visit_date = date('d-m-Y', strtotime($value->visit_date));
            }

            foreach ($data as $key => $value) {
                $value->images = url('visit/' . $value->images);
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
            'users_id'         => 'required|integer',
            'outlet_code'      => 'required|string|max:255',
            'visit_date'       => 'nullable|date',
            'visit_time_in'    => 'nullable|date_format:H:i:s',
            'keterangan'       => 'required|string|max:255',
            'activity'         => 'required|string|max:255',
            'pic_outlet'       => 'required|string|max:255',
            'created_by'       => 'nullable|integer',
            'images_visit_in'  => 'required|string|max:512',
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
            // Ambil data input dari request
            $users_id       = $request->input('users_id');
            $outlet_code    = $request->input('outlet_code');
            $visit_date     = Carbon::now()->toDateString(); // Kunjungan hari ini
            $visit_time_in  = $request->input('visit_time_in', Carbon::now()->toTimeString());
            $keterangan     = strtoupper($request->input('keterangan'));
            $activity       = strtoupper($request->input('activity'));
            $pic_outlet     = strtoupper($request->input('pic_outlet'));
            $images_visit_in = $request->input('images_visit_in');

            $tahun = Carbon::now()->year;

            $target = DB::table('mst_target')
                ->where('tahun', $tahun)
                ->first();

            if (!$target) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Target tidak ditemukan untuk tahun ini',
                    'code'    => 404
                ], 404);
            }

            $target_code   = $target->target_code;


            // **Ambil morning meeting dari visit pertama hari ini**
            $firstVisit = Visit::where('users_id', $users_id)
                ->whereDate('visit_date', $visit_date)
                ->orderBy('visit_time_in', 'asc')
                ->first();

            // if ($firstVisit) {
            //     // Jika sudah ada visit sebelumnya, gunakan status_kehadiran dari visit pertama
            //     $status_kehadiran = $firstVisit->status_kehadiran;
            // }

            // Simpan visit baru ke database
            Visit::insert([
                'users_id'          => $users_id,
                'outlet_code'       => $outlet_code,
                'target_code'       => $target_code,
                'visit_date'        => $visit_date,
                'visit_time_in'     => $visit_time_in,
                'images_visit_in'   => $images_visit_in,
                'keterangan'        => $keterangan,
                'activity'          => $activity,
                'pic_outlet'        => $pic_outlet,
                'created_by'        => $request->input('created_by'),
                'created_at'        => Carbon::now(),
                'updated_at'        => Carbon::now(),
            ]);

            // **Hitung total visit hari ini untuk users_id yang sama**
            $total_visit = Visit::where('users_id', $users_id)
                ->whereDate('visit_date', $visit_date)
                ->count();

            // **Ambil target harian dari mst_target**
            $target_harian = DB::table('mst_target')
                ->where('target_code', $target_code)
                ->value('target_harian');

            $persentase = $target_harian > 0 ? ($total_visit / $target_harian) * 100 : 0;

            // **Update total_visit dan persentase pada semua record hari ini**
            Visit::where('users_id', $users_id)
                ->whereDate('visit_date', $visit_date)
                ->update([
                    'total_visit' => $total_visit,
                    'persentase'  => round($persentase, 2),
                    'updated_at'  => Carbon::now(),
                ]);

            return response()->json([
                'status'  => true,
                'message' => 'Check-in berhasil',
                'total_visit' => $total_visit,
                'persentase'  => round($persentase, 2),
                'code'    => 201
            ], 201);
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
        $visit_date = $request->query('visit_date');

        $totalVisit = Visit::where('users_id', $users_id)
            ->whereDate('visit_date', $visit_date)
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
            $data = Visit::find($id);
            $data['images'] = url('Visit/' . $data['images']);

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

    public function getByUserId($user_id)
    {
        try {
            // get data users
            $data = Visit::leftJoin('users', 'users.id', '=', 'visit.users_id')
                ->leftJoin('profiles', 'profiles.users_id', '=', 'users.id')
                ->leftJoin('user_customer_placement', 'user_customer_placement.users_id', '=', 'users.id')
                ->leftJoin('mst_customer_placement', 'mst_customer_placement.placement_code', '=', 'user_customer_placement.placement_code')
                ->select(
                    'users.id AS users_id',
                    DB::raw("SPLIT_PART(profiles.profile_name, ' ', 1) AS profile_name"), // Ambil kata pertama saja
                    'profiles.nik',
                    'mst_customer_placement.customer_placement'
                )
                ->where('users.id', $user_id) // Filter berdasarkan user_id
                ->whereNull('users.deleted_at')
                ->groupBy('users.id', 'profiles.profile_name', 'profiles.nik', 'mst_customer_placement.customer_placement')
                ->get();

            if ($data->isNotEmpty()) {
                return response()->json([
                    'status' => true,
                    'data' => $data
                ], 200);
            } else {
                return response()->json([
                    'status' => false,
                    'message' => 'Data Kosong'
                ], 404);
            }
        } catch (\Throwable $err) {
            return response()->json([
                'status' => false,
                'message' => $err->getMessage()
            ], 500);
        }
    }

    // get by tanggal
    //DATA VISIT
    public function getRekapVisitByDate(Request $request)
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

            // Query menggunakan Eloquent
            $query = Visit::leftJoin('profiles', 'profiles.users_id', '=', 'visit.users_id')
                ->leftJoin('mst_outlet', 'mst_outlet.outlet_code', '=', 'visit.outlet_code')
                ->leftJoin('placement', 'placement.users_id', '=', 'visit.users_id')
                ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
                ->leftJoin('user_customer_placement', 'user_customer_placement.users_id', '=', 'visit.users_id')
                ->leftJoin('mst_customer_placement', 'mst_customer_placement.placement_code', '=', 'user_customer_placement.placement_code')
                ->leftJoin('morning_meeting', function ($join) {
                    $join->on('morning_meeting.users_id', '=', 'visit.users_id')
                        ->on('morning_meeting.mm_date', '=', 'visit.visit_date'); // Pastikan tanggal sama
                })
                ->select(
                    'visit.id',
                    'profiles.nik',
                    'profiles.profile_name',
                    'visit.visit_date',
                    'visit.users_id',
                    'visit.visit_time_in',
                    'visit.images_visit_in',
                    'visit.keterangan',
                    'visit.activity',
                    'visit.pic_outlet',
                    'visit.total_visit',
                    'mst_outlet.id AS outlet_id',
                    'mst_outlet.outlet_name',
                    'mst_customer.customer_code',
                    'mst_customer_placement.customer_placement',
                    'morning_meeting.status_kehadiran' // Tambahkan status_kehadiran dari morning_meeting
                )
                ->whereBetween('visit.visit_date', [$fromParsed, $toParsed])
                ->whereNull('visit.deleted_at');

            // Jika users_id diberikan, tambahkan ke query
            if ($usersId) {
                $query->where('visit.users_id', $usersId);
            }

            // Urutkan berdasarkan tanggal visit terbaru
            $query->orderBy('visit.visit_date', 'DESC');

            $data = $query->get();

            // Mapping data agar images_visit_in menjadi URL lengkap
            $data->transform(function ($item) {
                $item->img_in = !empty($item->images_visit_in) ? url('Visit/' . ltrim($item->images_visit_in, '/')) : null;
                return $item;
            });

            return response()->json([
                'status' => true,
                'data' => $data,
                'message' => count($data) ? 'Data ditemukan' : 'Data tidak ditemukan',
            ], 200);
        } catch (\Throwable $err) {
            Log::error('Error getRekapVisitByDate: ' . $err->getMessage());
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

            // Ambil data visit dengan join ke tabel outlets dan subquery untuk morning_meeting
            $visits = Visit::select(
                'visit.id',
                'visit.users_id',
                'visit.outlet_code',
                'mst_outlet.outlet_name',
                'visit.target_code',
                'visit.visit_date',
                'visit.visit_time_in',
                'visit.images_visit_in',
                'visit.keterangan',
                'visit.activity',
                'visit.pic_outlet',
                'visit.total_visit',
                'visit.persentase',
                DB::raw('(SELECT status_kehadiran FROM morning_meeting WHERE users_id = visit.users_id ORDER BY id DESC LIMIT 1) AS status_kehadiran')
            )
                ->leftJoin('mst_outlet', 'mst_outlet.outlet_code', '=', 'visit.outlet_code')
                ->where('visit.users_id', $r->users_id)
                ->whereBetween('visit.visit_date', [$r->start, $r->end])
                // ->orderBy('visit.visit_time_in', 'desc')
                ->orderBy('visit.visit_date', 'asc')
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


    // summary report
    //VISIT SUMMARY
    public function getReportVisit(Request $request)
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

            $query = Visit::leftJoin('profiles', 'profiles.users_id', '=', 'visit.users_id')
                ->leftJoin('mst_target', 'mst_target.target_code', '=', 'visit.target_code')
                ->leftJoin('placement', 'placement.users_id', '=', 'visit.users_id')
                ->leftJoin('morning_meeting', function ($join) {
                    $join->on('morning_meeting.users_id', '=', 'visit.users_id')
                        ->on('morning_meeting.mm_date', '=', 'visit.visit_date');
                })
                ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
                ->leftJoin('user_customer_placement', 'user_customer_placement.users_id', '=', 'visit.users_id')
                ->leftJoin('mst_customer_placement', 'mst_customer_placement.placement_code', '=', 'user_customer_placement.placement_code')
                ->select(
                    'visit.id',
                    'visit.users_id',
                    'profiles.nik',
                    'profiles.profile_name',
                    'visit.visit_date',
                    'visit.visit_time_in',
                    'visit.total_visit',
                    'mst_target.target_harian',
                    'visit.persentase',
                    'morning_meeting.status_kehadiran',
                    'mst_customer.customer_code',
                    'mst_customer.customer_name',
                    'mst_customer_placement.customer_placement'
                )
                ->whereNull('visit.deleted_at')
                ->where('mst_customer.customer_code', $customer)
                ->when($dateFrom && $dateTo, function ($query) use ($dateFrom, $dateTo) {
                    return $query->whereBetween('visit.visit_date', [$dateFrom, $dateTo]);
                })
                ->whereRaw('visit.id = (SELECT MIN(v2.id) FROM visit v2 WHERE v2.users_id = visit.users_id AND v2.visit_date = visit.visit_date)')
                ->orderBy('visit.visit_date', 'desc')
                ->orderBy('visit.visit_time_in', 'desc')
                ->get();

            if ($query->isNotEmpty()) {
                $result = $query->map(function ($data) {
                    return [
                        'id'               => $data->id,
                        'users_id'         => $data->users_id,
                        'nama'             => $data->profile_name,
                        'nik'              => $data->nik,
                        'visit_date'       => date('d-m-Y', strtotime($data->visit_date)),
                        'visit_time_in'    => $data->visit_time_in ? date('H:i:s', strtotime($data->visit_time_in)) : '-',
                        'status_kehadiran' => $data->status_kehadiran,
                        'total_visit'      => $data->total_visit,
                        'target_harian'    => $data->target_harian,
                        'persentase'       => round($data->persentase, 2),
                        'customer_code'    => $data->customer_code,
                        'customer_name'    => $data->customer_name,
                        'customer_placement' => $data->customer_placement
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
            Log::error('Error getReportVisit: ' . $err->getMessage());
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
            $data = Visit::leftJoin('profiles', 'profiles.users_id', '=', 'visit.users_id')
                ->leftJoin('mst_target', 'mst_target.target_code', '=', 'visit.target_code')
                ->leftJoin('user_customer_placement', 'user_customer_placement.users_id', '=', 'visit.users_id')
                ->leftJoin('mst_customer_placement', 'mst_customer_placement.placement_code', '=', 'user_customer_placement.placement_code')
                ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'mst_customer_placement.customer_code')
                ->select(
                    'visit.id',
                    'visit.users_id',
                    'profiles.nik',
                    'profiles.profile_name AS nama',
                    'visit.visit_date',
                    'visit.visit_time_in',
                    'visit.status_kehadiran',
                    'visit.total_visit',
                    'mst_target.target_harian',
                    'visit.persentase',
                    'mst_customer_placement.placement_code',
                    'mst_customer_placement.customer_placement'
                )
                ->where('mst_customer.customer_code', $customer_code)
                ->whereNull('visit.deleted_at')
                ->whereBetween('visit.visit_date', [$customer_code->start, $customer_code->end]) // Sesuaikan input tanggal
                ->orderBy('visit.visit_date', 'ASC')
                ->orderBy('visit.visit_time_in', 'ASC')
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

    //Upload FOTO
    public function upload(Request $r)
    {
        try {
            if (!File::isDirectory(base_path('public/Visit'))) {
                //MAKA FOLDER TERSEBUT AKAN DIBUAT
                File::makeDirectory(base_path('public/Visit'));
            }

            // convert base64 to image
            if (!file_put_contents(base_path('public/Visit/' . $r->name), base64_decode($r->img))) {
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
            // Inisialisasi Spreadsheet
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

            // Header Data Visit (Baris ke-5)
            $headerRow = 5;
            $sheet->setCellValue('A' . $headerRow, 'Tanggal Visit');
            $sheet->setCellValue('B' . $headerRow, 'Jam Visit');
            $sheet->setCellValue('C' . $headerRow, 'Photo Visit');
            $sheet->setCellValue('D' . $headerRow, 'Keterangan');
            $sheet->setCellValue('E' . $headerRow, 'Activity');
            $sheet->setCellValue('F' . $headerRow, 'PIC Outlet');
            $sheet->setCellValue('G' . $headerRow, 'Nama Outlet');
            $sheet->setCellValue('H' . $headerRow, 'MM');
            $sheet->setCellValue('I' . $headerRow, 'Area Coverage');
            // $sheet->setCellValue('J' . $headerRow, 'Area Coverage');

            // Isi Data Visit
            $row = $headerRow + 1;
            foreach ($customer_data as $data) {
                $sheet->setCellValue('A' . $row, $data->visit_date ?? '-');
                $sheet->setCellValue('B' . $row, $data->visit_time_in ?? '-');
                // $sheet->setCellValue('C' . $row, 'http://localhost:8000/Visit/' . ($data->images_visit_in ?? '-'));
                if (!empty($data->images_visit_in)) {
                    $photoUrl = url('Visit/' . $data->images_visit_in);
                    $safeUrl = str_replace('"', '""', $photoUrl); // Escape tanda kutip
                    $formula = '=HYPERLINK("' . $safeUrl . '", "Lihat Foto")';

                    // Gunakan setCellValueExplicit untuk memastikan formula terbaca
                    $sheet->setCellValueExplicit('C' . $row, $formula, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_FORMULA);
                } else {
                    $sheet->setCellValue('C' . $row, '-');
                }
                $sheet->setCellValue('D' . $row, $data->keterangan ?? '-');
                $sheet->setCellValue('E' . $row, $data->activity ?? '-');
                $sheet->setCellValue('F' . $row, $data->pic_outlet ?? '-');
                $sheet->setCellValue('G' . $row, $data->outlet_name ?? '-');
                $sheet->setCellValue('H' . $row, $data->status_kehadiran ?? '-');
                $sheet->setCellValue('I' . $row, $data->customer_placement ?? '-');
                // $sheet->setCellValue('J' . $row, $data->customer_placement ?? '-');

                $row++;
            }

            // Pastikan folder tersedia
            if (!File::isDirectory(base_path('public/excel/visit'))) {
                File::makeDirectory(base_path('public/excel/visit'), 0777, true, true);
            }

            // Format Nama File
            $fileName = '_rp_visit_' . str_replace(' ', '_', $user->profile_name) . '_tgl_' . $r->from . '_sd_' . $r->to . '.xlsx';
            $path = base_path('public/excel/visit/' . $fileName);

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
        // Validasi: users_id wajib diberikan
        if (!$r->has('users_id') || empty($r->users_id)) {
            return response()->json([
                'code' => 400,
                'message' => 'users_id wajib diberikan'
            ], 400);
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

        // Ambil data user berdasarkan users_id
        $user = Profiles::leftJoin('placement', 'placement.users_id', '=', 'profiles.users_id')
            ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
            ->where('profiles.users_id', $r->users_id)
            ->select('profiles.*', 'mst_customer.customer_name')
            ->first();



        // Jika user tidak ditemukan, kembalikan error
        if (!$user) {
            return response()->json([
                'code' => 404,
                'message' => 'User tidak ditemukan untuk users_id: ' . $r->users_id
            ], 404);
        }

        // Ambil data visit berdasarkan users_id
        $data = Visit::leftJoin('profiles', 'profiles.users_id', '=', 'visit.users_id')
            ->leftJoin('mst_target', 'mst_target.target_code', '=', 'visit.target_code')
            ->leftJoin('mst_outlet', 'mst_outlet.outlet_code', '=', 'visit.outlet_code')
            ->leftJoin('placement', 'placement.users_id', '=', 'visit.users_id')
            ->leftJoin('morning_meeting', function ($join) {
                $join->on('morning_meeting.users_id', '=', 'visit.users_id')
                    ->on('morning_meeting.mm_date', '=', 'visit.visit_date');
            })
            ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
            ->leftJoin('user_customer_placement', 'user_customer_placement.users_id', '=', 'visit.users_id')
            ->leftJoin('mst_customer_placement', 'mst_customer_placement.placement_code', '=', 'user_customer_placement.placement_code')
            ->select(
                'visit.visit_date',
                'visit.visit_time_in',
                'visit.images_visit_in',
                'visit.keterangan',
                'visit.activity',
                'visit.pic_outlet',
                'mst_outlet.outlet_name',
                'morning_meeting.status_kehadiran',
                'visit.total_visit',
                'mst_customer_placement.customer_placement',
                'mst_customer.customer_name'
            )
            ->where('visit.users_id', $r->users_id) // Pastikan hanya mengambil data berdasarkan users_id
            ->whereBetween('visit.visit_date', [$from, $to])
            ->whereNull('visit.deleted_at')
            ->orderBy('visit.visit_date', 'asc')
            ->orderBy('visit.visit_time_in', 'asc')
            ->get();

        // Jika tidak ada data, kembalikan pesan error
        if ($data->isEmpty()) {
            return response()->json([
                'code' => 404,
                'message' => 'Data tidak ditemukan untuk users_id: ' . $r->users_id
            ], 404);
        }

        $fileName = $this->ExportExcel($user, $data, $r);

        if (!$fileName) {
            return response()->json(['code' => 500, 'message' => 'Gagal membuat file Excel'], 500);
        }

        return response()->json([
            'code' => 200,
            'message' => 'Export berhasil',
            'data' => url('excel/visit/' . $fileName)
        ]);
    }

    public function exportDataSummary(Request $r)
    {
        try {
            // Validasi awal
            if (!$r->customer_code || !$r->dateFrom || !$r->dateTo) {
                return response()->json([
                    'status' => false,
                    'message' => 'Parameter tidak lengkap',
                    'data' => null,
                    'code' => 422
                ]);
            }

            // Ambil data
            $data = Visit::leftJoin('users', 'users.id', '=', 'visit.users_id')
                ->leftJoin('placement', 'placement.users_id', '=', 'visit.users_id')
                ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
                ->leftJoin('profiles', 'profiles.users_id', '=', 'visit.users_id')
                ->leftJoin('mst_target', 'mst_target.target_code', '=', 'visit.target_code')
                ->leftJoin('morning_meeting', function ($join) {
                    $join->on('morning_meeting.users_id', '=', 'visit.users_id')
                        ->on('morning_meeting.mm_date', '=', 'visit.visit_date');
                })
                ->leftJoin('user_customer_placement', 'user_customer_placement.users_id', '=', 'visit.users_id')
                ->leftJoin('mst_customer_placement', 'mst_customer_placement.placement_code', '=', 'user_customer_placement.placement_code')
                ->select(
                    'profiles.nik',
                    'profiles.profile_name',
                    'visit.visit_date',
                    'visit.total_visit',
                    'mst_target.target_harian',
                    DB::raw("visit.persentase AS persentase"),
                    'morning_meeting.status_kehadiran',
                    'mst_customer_placement.customer_placement',
                    'mst_customer.customer_code',
                    'mst_customer.customer_name'
                )
                ->where('mst_customer.customer_code', $r->customer_code)
                ->whereBetween('visit.visit_date', [$r->dateFrom, $r->dateTo])
                ->whereRaw("visit.id = (SELECT MIN(v2.id) FROM visit v2 WHERE v2.users_id = visit.users_id AND v2.visit_date = visit.visit_date)")
                ->whereNotNull('visit_time_in')
                ->orderBy('visit.visit_date', 'ASC')
                ->get();

            $customer = MasterCustomer::select('customer_name')
                ->where('customer_code', $r->customer_code)
                ->first();

            if (!$customer) {
                return response()->json([
                    'status' => false,
                    'message' => 'Customer tidak ditemukan',
                    'data' => null,
                    'code' => 404
                ]);
            }

            if ($data->isEmpty()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Data tidak ditemukan',
                    'data' => null,
                    'code' => 404
                ]);
            }

            // Inisialisasi return jika belum ada
            if (!isset($this->return)) {
                $this->return = [
                    'status' => true,
                    'message' => 'Berhasil mengekspor data',
                    'code' => 200
                ];
            }

            // Ekspor Excel
            $this->exportExcelSummary($customer, $data, $r);

            $this->return['data'] = url('excel/visit_summary/rp_visit_summary_' . str_replace(' ', '_', $customer->customer_name) . '_tgl_' . $r->dateFrom . '_sd_' . $r->dateTo . '.xlsx');

            return response()->json($this->return, $this->return['code']);
        } catch (\Throwable $e) {
            Log::error('Error exportDataSummary: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Terjadi kesalahan server',
                'error' => $e->getMessage(),
                'code' => 500
            ]);
        }
    }

    public function exportExcelSummary($customer, $customer_data, $r)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');

        try {
            $spreadSheet = new Spreadsheet();
            $sheet = $spreadSheet->getActiveSheet();
            $sheet->getDefaultColumnDimension()->setWidth(16);

            // Header perusahaan
            $sheet->setCellValue('A1', 'Perusahaan');
            $sheet->setCellValue('B1', ': ' . $customer->customer_name);
            $sheet->getStyle("A1:B1")->getFont()->setBold(true);

            // Set judul kolom
            $sheet->setCellValue('A3', 'NO.');
            $sheet->setCellValue('B3', 'NIK');
            $sheet->setCellValue('C3', 'NAMA LENGKAP');
            $sheet->setCellValue('D3', 'AREA COVERAGE');

            // Merge header (baris 3-4)
            $sheet->mergeCells('A3:A4');
            $sheet->mergeCells('B3:B4');
            $sheet->mergeCells('C3:C4');
            $sheet->mergeCells('D3:D4');

            // Styling
            $sheet->getStyle('A3:D4')->applyFromArray([
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '6666FF'],
                ],
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => '000000'],
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    ],
                ],
            ]);

            // Ambil tanggal unik
            $dates = collect($customer_data)->pluck('visit_date')->unique()->sort()->values()->toArray();

            // Header tanggal dinamis
            $startColIndex = 5; // E
            foreach ($dates as $date) {
                $formatted = \Carbon\Carbon::parse($date)->format('d-m-Y');
                $startCol = Coordinate::stringFromColumnIndex($startColIndex);
                $endCol = Coordinate::stringFromColumnIndex($startColIndex + 3);

                // Merge tanggal
                $sheet->mergeCells("$startCol" . '3:' . "$endCol" . '3');
                $sheet->setCellValue("$startCol" . '3', $formatted);
                $sheet->getStyle("$startCol" . '3:' . "$endCol" . '3')->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '6666FF'],
                    ],
                    'font' => ['bold' => true],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                // Sub-header
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($startColIndex) . '4', 'Target');
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($startColIndex + 1) . '4', 'Total');
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($startColIndex + 2) . '4', '%');
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($startColIndex + 3) . '4', 'MM');

                // Atur lebar kolom agar pas & tidak terlalu besar
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($startColIndex))->setWidth(7);     // Target
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($startColIndex + 1))->setWidth(6); // Total
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($startColIndex + 2))->setWidth(5); // %
                $sheet->getDefaultColumnDimension(Coordinate::stringFromColumnIndex($startColIndex + 3)); // MM


                $sheet->getStyle(Coordinate::stringFromColumnIndex($startColIndex) . '4:' . Coordinate::stringFromColumnIndex($startColIndex + 3) . '4')->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'CCCCFF'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                $startColIndex += 4;
            }

            $lastCol = Coordinate::stringFromColumnIndex($startColIndex - 1);

            // Data isi
            $grouped = collect($customer_data)->groupBy('nik');
            $row = 5;
            $no = 1;

            foreach ($grouped as $nik => $records) {
                $first = $records->first();
                $sheet->setCellValue("A$row", $no++);
                $sheet->setCellValue("B$row", $nik);
                $sheet->setCellValue("C$row", $first->profile_name);
                $sheet->setCellValue("D$row", $first->customer_placement);

                // Alignment kolom A–D
                $sheet->getStyle("A$row:B$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("C$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle("D$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $colIndex = 5;
                foreach ($dates as $date) {
                    $record = $records->where('visit_date', $date)->first();

                    $targetCol   = Coordinate::stringFromColumnIndex($colIndex);
                    $totalCol    = Coordinate::stringFromColumnIndex($colIndex + 1);
                    $percentCol  = Coordinate::stringFromColumnIndex($colIndex + 2);
                    $mmCol       = Coordinate::stringFromColumnIndex($colIndex + 3);

                    if ($record) {
                        // Target
                        $target = $record->target_harian ?? '-';
                        $sheet->setCellValue("$targetCol$row", $target);

                        // Total
                        $total = (int) $record->total_visit;
                        $sheet->setCellValue("$totalCol$row", $total);
                        if ($total === 0) {
                            $sheet->getStyle("$totalCol$row")->applyFromArray([
                                'fill' => [
                                    'fillType' => Fill::FILL_SOLID,
                                    'startColor' => ['rgb' => 'FF9999'],
                                ],
                            ]);
                        }

                        // Persentase
                        $persenValue = (int) $record->persentase;
                        $sheet->setCellValue("$percentCol$row", $persenValue . ' %');
                        if ($persenValue === 0) {
                            $sheet->getStyle("$percentCol$row")->applyFromArray([
                                'fill' => [
                                    'fillType' => Fill::FILL_SOLID,
                                    'startColor' => ['rgb' => 'FF9999'],
                                ],
                            ]);
                        }

                        // Status Kehadiran (MM)
                        $sheet->setCellValue("$mmCol$row", $record->status_kehadiran ?? '-');
                    } else {
                        // Jika tidak ada data
                        $sheet->setCellValue("$targetCol$row", '-');
                        $sheet->setCellValue("$totalCol$row", 0);
                        $sheet->setCellValue("$percentCol$row", '0 %');
                        $sheet->setCellValue("$mmCol$row", '-');

                        // Warna merah untuk nilai 0
                        $sheet->getStyle("$totalCol$row:$percentCol$row")->applyFromArray([
                            'fill' => [
                                'fillType' => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => 'FF9999'],
                            ],
                        ]);
                    }

                    $colIndex += 4;
                }

                // Alignment semua kolom dinamis (E sampai akhir)
                $sheet->getStyle("E$row:$lastCol$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $row++;
            }
            // Border semua area
            $sheet->getStyle("A3:$lastCol" . ($row - 1))->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ],
            ]);

            // Freeze pane
            $sheet->freezePane('E5');

            // Simpan file
            $folderPath = base_path('public/excel/visit_summary');
            if (!File::isDirectory($folderPath)) {
                File::makeDirectory($folderPath, 0755, true, true);
            }

            $fileName = 'rp_visit_summary_' . str_replace(' ', '_', $customer->customer_name) . '_tgl_' . $r->dateFrom . '_sd_' . $r->dateTo . '.xlsx';
            $filePath = $folderPath . '/' . $fileName;

            $Excel_writer = new Xlsx($spreadSheet);
            $Excel_writer->save($filePath);

            return response()->download($filePath)->deleteFileAfterSend(true);
        } catch (Exception $e) {
            Log::error("Export Excel Error: " . $e->getMessage());
            return response()->json(['error' => 'Gagal mengekspor data'], 500);
        }
    }

    // update visit via web
    public function updateViaWeb(Request $r)
    {
        // Validasi input
        $this->validate($r, [
            'id' => 'required|exists:visit,id',
            'keterangan' => 'nullable|string',
            'activity' => 'nullable|string',
            'pic_outlet' => 'nullable|string',
        ]);

        try {
            // Lakukan update data
            $affectedRows = DB::table('visit')->where('id', $r->id)->update([
                'keterangan' => $r->keterangan,
                'activity' => $r->activity,
                'pic_outlet' => $r->pic_outlet,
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
            $updatedData = DB::table('visit')->where('id', $r->id)->first();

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

    public function getCustomerVisit($user_id)
    {
        try {
            // Get data master customer by id
            $data = DB::table('mst_customer as mc')
                ->select(
                    'mc.customer_name',
                    'mc.customer_code',
                    'mcp.placement_code',
                    'mcp.customer_placement',
                    'up.users_id',
                    'p.nik',
                    'p.profile_name'
                )
                ->leftJoin('mst_customer_placement as mcp', 'mcp.customer_code', '=', 'mc.customer_code')
                ->leftJoin('user_customer_placement as up', 'up.placement_code', '=', 'mcp.placement_code')
                ->leftJoin('profiles as p', 'p.users_id', '=', 'up.users_id')
                ->leftJoin('users as u', 'u.id', '=', 'up.users_id')
                ->whereNull('mc.deleted_at')
                ->where('mc.visit_status', 1)
                ->where('u.id', $user_id)
                // ->where('mc.customer_code', $customer_code)
                ->get();

            if ($data->isNotEmpty()) {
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
