<?php

namespace App\Http\Controllers\Transactions;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Transaction\{GajiPokok, Profiles};

// get library of process
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

use Exception;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class GajiPokokController extends Controller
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

    public function show($customer_code)
    {
        try {
            $data = GajiPokok::selectRaw('
                gaji_pokok.id,
                profiles.profile_name,
                gaji_pokok.gapok_status,
                gaji_pokok.gapok_nilai,
                gaji_pokok.gapok_tahun,
                gaji_pokok.tunjangan_tetap,
                gaji_pokok.gapok_bulan,
                mst_customer.customer_name,
                mst_customer.customer_code,
                mst_customer.unit_code
            ')
                ->leftJoin('profiles', 'profiles.users_id', '=', 'gaji_pokok.users_id')
                ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'gaji_pokok.customer_code')
                ->where('gaji_pokok.customer_code', $customer_code)
                ->orderBy('gaji_pokok.gapok_status', 'desc') // Ubah jika tidak ada kolom `status`
                ->get();

            if ($data->isNotEmpty()) {
                $this->return = array_merge((array)$this->return, [
                    'status' => true,
                    'data'   => $data,
                    'code'   => 200
                ]);
            } else {
                throw new \Exception("Data Kosong");
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'  => false,
                'message' => $err->getMessage(),
                'code'    => 400
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }


    public function getByCustomerCode($customer_code)
    {
        try {
            // get data cuti by id user
            $data = GajiPokok::selectRaw('gaji_pokok.id, profiles.profile_name, gaji_pokok.gapok_status, gaji_pokok.gapok_bulan, gaji_pokok.gapok_nilai, gaji_pokok.tunjangan_jabatan, gaji_pokok.tunjangan_khusus, gaji_pokok.tunjangan_tetap, gaji_pokok.gapok_tahun, mst_customer.customer_name, mst_customer.customer_code, mst_customer.unit_code')
                ->leftJoin('profiles', 'profiles.users_id', '=', 'gaji_pokok.users_id')
                ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'gaji_pokok.customer_code')
                ->where('gaji_pokok.customer_code', $customer_code)
                ->orderBy('status', 'desc')
                ->get();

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
                'status'    => false,
                'message'   => $err->getMessage(),
                'code'      => 400
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function ExportExcel($data)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');
        try {
            // worksheet 1
            $spreadSheet = new Spreadsheet();
            $sheet_1 = $spreadSheet->getActiveSheet();
            $spreadSheet->getActiveSheet()->getDefaultColumnDimension()->setWidth(20);
            $spreadSheet->getActiveSheet()->setCellValue('A1', 'Nama Karyawan');
            $spreadSheet->getActiveSheet()->setCellValue('B1', 'NIK');
            $spreadSheet->getActiveSheet()->setCellValue('C1', 'GAJI');
            $spreadSheet->getActiveSheet()->setCellValue('D1', 'TUNJANGAN JABATAN');
            $spreadSheet->getActiveSheet()->setCellValue('E1', 'TUNJANGAN KHUSUS');
            $spreadSheet->getActiveSheet()->setCellValue('F1', 'TUNJANGAN TETAP');
            $spreadSheet->getActiveSheet()->setCellValue('G1', 'TAHUN');
            $spreadSheet->getActiveSheet()->setCellValue('H1', 'TIPE');

            $dcount = 3;
            foreach ($data as $d) {
                $sheet_1->setCellValue('A' . $dcount, $d->profile_name);
                $sheet_1->setCellValue('B' . $dcount, $d->nik);
                $sheet_1->setCellValue('C' . $dcount, $d->gapok_nilai);
                $sheet_1->setCellValue('D' . $dcount, $d->tunjangan_jabatan);
                $sheet_1->setCellValue('E' . $dcount, $d->tunjangan_khusus);
                $sheet_1->setCellValue('F' . $dcount, $d->tunjangan_tetap);
                $sheet_1->setCellValue('G' . $dcount, $d->gapok_tahun);
                $sheet_1->setCellValue('H' . $dcount, $d->bpjs_name);

                $dcount = $dcount + 1;
            }           

            // check folder is exists
            if (!File::isDirectory(base_path('public/excel'))) {
                // if not exists then create folder
                File::makeDirectory(base_path('public/excel'));
            }

            if (!File::isDirectory(base_path('public/excel/gajipokok'))) {
                File::makeDirectory(base_path('public/excel/gajipokok'));
            }

            $Excel_writer = new Xls($spreadSheet);
            $path = base_path('public/excel/gajipokok/') . 'template_gajipokok.xls';
            $Excel_writer->save($path);
            // exit();
        } catch (Exception $e) {
            return;
        }
    }
    

    public function getUserByCustomer(Request $r)
    {
        try {
            $data = DB::table('users')
            ->join('profiles', 'profiles.users_id', '=', 'users.id')
            ->leftJoin('gaji_pokok', 'gaji_pokok.users_id', '=', 'users.id')
            ->leftJoin('placement', 'placement.users_id', '=', 'users.id')
            ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
            ->leftJoin(DB::raw("(
                SELECT DISTINCT ON (customer_code) *
                FROM site_bpjs
                WHERE bpjs_status = '1'
                ORDER BY customer_code, id ASC
            ) as site_bpjs"), 'site_bpjs.customer_code', '=', 'placement.customer_code')
            ->leftJoin('mst_bpjs', 'mst_bpjs.bpjs_code', '=', 'site_bpjs.bpjs_code')
            ->select(
                'profiles.profile_name',
                'profiles.nik',
                'gaji_pokok.gapok_nilai',
                'gaji_pokok.tunjangan_khusus',
                'gaji_pokok.tunjangan_jabatan',
                'gaji_pokok.tunjangan_tetap',
                'gaji_pokok.gapok_tahun',
                DB::raw("split_part(mst_bpjs.bpjs_name, ' ', 1) as bpjs_name"),
                'mst_customer.customer_name'
            )
            ->where('users.status', 1)
            ->whereNull('gaji_pokok.gapok_status')
            
            ->where('placement.customer_code', $r->customer_code)
            ->get();


            $this->ExportExcel($data);
            // setup filename
            $this->return = array_merge((array)$this->return, [
                'data' => url('excel/gajipokok/template_gajipokok.xls')
            ]); 
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'    => false,
                'message'   => $err->getMessage(),
                'code'      => 400
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function uploadGaji(Request $r)
    {
        unset($r['userAccess']);
        unset($r['appAccess']);
        unset($r['auth']);
        DB::beginTransaction();
        
        foreach ($r->post() as $key => $value) {  
            $getUser =  DB::table('profiles')
            ->join('placement', 'placement.users_id', '=', 'profiles.users_id')
            ->where('profiles.nik', $value['nik'])
            ->value('profiles.users_id');

            $getCustomer = DB::table('placement')
            ->join('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
            ->where('placement.users_id', $getUser)
            ->value('mst_customer.customer_code');

            $tahun = Carbon::now()->year;
            $bulanAngka = Carbon::now()->month;
            $namaBulan = [
                1 => 'Januari',
                2 => 'Februari',
                3 => 'Maret',
                4 => 'April',
                5 => 'Mei',
                6 => 'Juni',
                7 => 'Juli',
                8 => 'Agustus',
                9 => 'September',
                10 => 'Oktober',
                11 => 'November',
                12 => 'Desember',
            ];

            $bulan = $namaBulan[$bulanAngka];

            $GajiPokokNew = [     
                'users_id' => $getUser,
                'customer_code' => $getCustomer,
                'gapok_nilai' => $value['gapok_nilai'],
                'tunjangan_jabatan' => $value['tunjangan_jabatan'],
                'tunjangan_khusus' => $value['tunjangan_khusus'],
                'tunjangan_tetap' => $value['tunjangan_tetap'],
                'gapok_tahun' => $tahun,
                'gapok_bulan' => $bulan,
                'gapok_status' => 1,
                'gapok_status_bpjs' => 1,
                'created_by' => $value['created_by']
            ];

            $id = (new GajiPokok)->add($GajiPokokNew);

            if (!$id) {
                DB::rollback();
                $this->return = array_merge((array)$this->return, [
                    'status' => false,
                    'message' => 'Gagal Menambahkan Pelanggan',
                    'code' => 400
                ]);

                return response()->json($this->return, $this->return['code']);
            }                
        }

        DB::commit();
        $this->return = array_merge((array)$this->return, [
            'status' => true,
            'message' => 'Data berhasil diunggah',
            'code' => 200
        ]);

        return response()->json($this->return, $this->return['code']);
    }

    public function add(Request $r)
    {
        // Validation holiday date exists
        // if ((new GajiPokok)->isExists($r)) {
        //     $this->return = array_merge((array)$this->return, [
        //         'status' => false,
        //         'message' => 'User telah terdaftar sebagai GajiPokok',
        //         'code' => 401
        //     ]);

        //     return response()->json($this->return, $this->return['code']);
        // }

        if (!($id = (new GajiPokok)->add($r->all()))) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Gagal menambahkan data',
                'code' => 401
            ]);
        } else {
            $this->return = array_merge((array)$this->return, [
                'data'  => $id
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function edit(Request $r)
    {
        if (!($id = (new GajiPokok)->edit($r->all(), $r->id))) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Gagal mengubah data',
                'code' => 401
            ]);
        } else {
            $this->return = array_merge((array)$this->return, [
                'data'  => $id
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }
}
