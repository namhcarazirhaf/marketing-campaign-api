<?php

namespace App\Http\Controllers\Transactions;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Transaction\{Position};
use App\Models\Master\{MasterDepartemen};

// get library of process
use Illuminate\Http\Request;;
use Exception;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;

class PositionController extends Controller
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
            $data = Position::leftJoin('mst_departemen as md', 'md.departemen_code', '=', 'position.departemen_code')
                ->select('md.departemen_name', 'position.departemen_code', 'position.position_name')
                ->where('position.deleted_at', null)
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
                'status'    => true,
                'message'   => $err->getMessage(),
                'code'      => 200
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function getByCustomerCode($departemen_code)
    {
        try {
            // get data cuti by id user
            $data = Position::leftJoin('mst_departemen as md', 'md.departemen_code', '=', 'position.departemen_code')
                ->select('md.departemen_name', 'position.departemen_code', 'position.position_name')
                ->where('position.deleted_at', null)
                ->where('position.departemen_code', $departemen_code)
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

    public function getBybpjsCode(Request $r)
    {
        try {
            // get data cuti by id user
            $data = Position::join('mst_bpjs as mc', 'mc.bpjs_code', '=', 'site_bpjs.bpjs_code')
                ->join('mst_customer as mcus', 'mcus.customer_code', '=', 'site_bpjs.customer_code')
                ->select('mcus.customer_name', 'mc.bpjs_name', 'site_bpjs.bpjs_code', 'site_bpjs.bpjs_status')
                ->where('site_bpjs.deleted_at', null)
                ->where('site_bpjs.customer_code', $r->customer_code)
                ->where('mc.bpjs_code', $r->bpjs_code)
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

    public function ExportExcel($customer, $bpjs)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');
        try {
            // worksheet 1
            $spreadSheet = new Spreadsheet();
            $spreadSheet->getActiveSheet()->getDefaultColumnDimension()->setWidth(20);
            $spreadSheet->getActiveSheet()->setCellValue('A1', 'customer_code');
            $spreadSheet->getActiveSheet()->setCellValue('B1', 'bpjs code');

            // worksheet 2
            $sheet_2 = $spreadSheet->createSheet();
            $sheet_2->setTitle("Master bpjs");

            // master jadwal pada customer tersebut
            $sheet_2->setCellValue('A1', 'LIST PERUSAHAAN');
            $sheet_2->setCellValue('A2', 'Nama Perusahaan');
            $sheet_2->setCellValue('B2', 'customer_code');
            $sheet_2->setCellValue('D2', 'Konfigurasi');
            $sheet_2->setCellValue('E2', 'bpjs_code');

            $ccount = 3;
            foreach ($customer as $c) {
                $sheet_2->setCellValue('A' . $ccount, $c->customer_name);
                $sheet_2->setCellValue('B' . $ccount, $c->customer_code);

                $ccount = $ccount + 1;
            }

            $dcount = 3;
            foreach ($bpjs as $d) {
                $sheet_2->setCellValue('D' . $dcount, $d->bpjs_name);
                $sheet_2->setCellValue('E' . $dcount, $d->bpjs_code);

                $dcount = $dcount + 1;
            }

           
            // check folder is exists
            if (!File::isDirectory(base_path('public/excel'))) {
                // if not exists then create folder
                File::makeDirectory(base_path('public/excel'));
            }

            if (!File::isDirectory(base_path('public/excel/bpjs'))) {
                File::makeDirectory(base_path('public/excel/bpjs'));
            }

            $Excel_writer = new Xls($spreadSheet);
            $path = base_path('public/excel/bpjs/') . 'template_konfigurasi.xls';
            $Excel_writer->save($path);
            // exit();
        } catch (Exception $e) {
            return;
        }
    }

    public function exportData(Request $r)
    {
        // get customer prefix
        $customer = MasterCustomer::selectRaw('customer_name, customer_code')
            ->where('status', 1)
            ->where('customer_code', $r->customer_code)
            ->get();

        $bpjs = MasterBpjs::where('bpjs_code', $r->bpjs_code)->get();
        
        // export excel
        $this->ExportExcel($customer, $bpjs);
        // setup filename
        $this->return = array_merge((array)$this->return, [
            'data' => url('excel/bpjs/template_konfigurasi.xls')
        ]);

        return response()->json($this->return, $this->return['code']);
    }

    // get ubah data mandiri
    public function getChangeScheduleByCustomerCode($customer_code)
    {
        try {
            // get data cuti by id user
            $data = Position::join('mst_bpjs as mc', 'mc.bpjs_code', '=', 'site_bpjs.bpjs_code')
                ->join('mst_customer as mcus', 'mcus.customer_code', '=', 'site_bpjs.customer_code')
                ->select('mcus.customer_name', 'mc.bpjs_name', 'site_bpjs.bpjs_code', 'site_bpjs.bpjs_status')
                ->where('site_bpjs.deleted_at', null)
                ->where('site_bpjs.bpjs_code', 'CONF001')
                ->where('site_bpjs.customer_code', $customer_code)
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
                'status'    => false,
                'message'   => $err->getMessage(),
                'code'      => 400
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function add(Request $r)
    {

        if (!($id = (new Position)->add($r->all()))) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Gagal menambahkan data Posisi',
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
        // Validation holiday date exists
        if ((new Position)->isExists($r)) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'List konfigurasi telah terdaftar',
                'code' => 401
            ]);

            return response()->json($this->return, $this->return['code']);
        }

        if (!($id = (new Position)->edit($r->all(), $r->id))) {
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

    public function delete(Request $r)
    {
        // proses soft delete
        $del = (new Position)->where(['id' => $r->id])->update([
            'deleted_by' => $r->deleted_by,
            'deleted_at' => $this->curTimestamp
        ]);
        if (!$del) {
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

    public function getCode()
    {
        $kode =  '001';

        $count = Position::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'POSTN' . $kode;
        } else {
            return 'POSTN' . $kode;
        }
    }
}
