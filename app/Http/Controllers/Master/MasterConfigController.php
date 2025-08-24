<?php

namespace App\Http\Controllers\Master;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterConfig};

// get library of process
use Illuminate\Http\Request;;
use Exception;
use DB;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;

class MasterConfigController extends Controller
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
            // get data master special leave join users
            $data = MasterConfig::orderBy('config_name', 'asc')->where('deleted_at', null)->get();
            if (count($data) > 0) {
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

    public function showConfigList()
    {
        try {
            // get data master special leave join users
            $data = MasterConfig::orderBy('config_name', 'asc')
            ->where('deleted_at', null)
            ->whereIn('config_tipe', ["pendapatan", "potongan", "lembur", "jam_lembur", "gaji_pokok", "upah_minimum"])
            ->get();
            if (count($data) > 0) {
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

    public function getById($id)
    {
        try {
            // get data master special leave by id
            $data = MasterConfig::find($id);

            if (count($data) > 0) {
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

    public function add(Request $r)
    {
        try {
            $data = [
                'config_code'    => strtoupper($r->config_code),
                'config_name'    => strtoupper($r->config_name),
                'config_tipe'    => strtoupper($r->config_tipe),
                'created_by'     => $r->created_by
            ];

            if (!($id = (new MasterConfig)->add($data))) {
                // if not inserted
                throw new Exception("Gagal Menyimpan Data");
            } else {
                // if success
                $this->return = array_merge((array)$this->return, [
                    'data' => $id
                ]);
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => $err->getMessage(),
                'code' => 401
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function ExportExcel()
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');
        try {
            // worksheet 1
            $spreadSheet = new Spreadsheet();
            $spreadSheet->getActiveSheet()->getDefaultColumnDimension()->setWidth(20);
            $spreadSheet->getActiveSheet()->setCellValue('A1', 'config_code');
            $spreadSheet->getActiveSheet()->setCellValue('B1', 'config_name');
            $spreadSheet->getActiveSheet()->setCellValue('C1', 'config_tipe');
            $spreadSheet->getActiveSheet()->setCellValue('D1', 'config_bpjs');

            // isi config_default
            $spreadSheet->getActiveSheet()->setCellValue('B2', 'Gaji Pokok');
            $spreadSheet->getActiveSheet()->setCellValue('B3', 'Upah Minimum');
            $spreadSheet->getActiveSheet()->setCellValue('B4', 'BPJS TK Perusahaan');
            $spreadSheet->getActiveSheet()->setCellValue('B5', 'BPJS Kesehatan Perusahaan');
            $spreadSheet->getActiveSheet()->setCellValue('B6', 'BPJS Pensiun Perusahaan');
            $spreadSheet->getActiveSheet()->setCellValue('B7', 'BPJS TK Karyawan');
            $spreadSheet->getActiveSheet()->setCellValue('B8', 'BPJS Kesehatan Karyawan');
            $spreadSheet->getActiveSheet()->setCellValue('B9', 'BPJS Pensiun Karyawan');
            $spreadSheet->getActiveSheet()->setCellValue('B10', 'Potongan PPH 21');
            $spreadSheet->getActiveSheet()->setCellValue('C2', 'gaji_pokok');
            $spreadSheet->getActiveSheet()->setCellValue('C3', 'upah_minimum');
            $spreadSheet->getActiveSheet()->setCellValue('C4', 'bpjs_perusahaan');
            $spreadSheet->getActiveSheet()->setCellValue('C5', 'bpjs_perusahaan');
            $spreadSheet->getActiveSheet()->setCellValue('C6', 'bpjs_perusahaan');
            $spreadSheet->getActiveSheet()->setCellValue('C7', 'bpjs_karyawan');
            $spreadSheet->getActiveSheet()->setCellValue('C8', 'bpjs_karyawan');
            $spreadSheet->getActiveSheet()->setCellValue('C9', 'bpjs_karyawan');
            $spreadSheet->getActiveSheet()->setCellValue('C10', 'potongan_pph');
            $spreadSheet->getActiveSheet()->setCellValue('D2', '1');
            $spreadSheet->getActiveSheet()->setCellValue('D3', '1');
            $spreadSheet->getActiveSheet()->setCellValue('D4', '0');
            $spreadSheet->getActiveSheet()->setCellValue('D5', '0');
            $spreadSheet->getActiveSheet()->setCellValue('D6', '0');
            $spreadSheet->getActiveSheet()->setCellValue('D7', '0');
            $spreadSheet->getActiveSheet()->setCellValue('D8', '0');
            $spreadSheet->getActiveSheet()->setCellValue('D9', '0');
            $spreadSheet->getActiveSheet()->setCellValue('D10', '0');
            
            // check folder is exists
            if (!File::isDirectory(base_path('public/excel'))) {
                // if not exists then create folder
                File::makeDirectory(base_path('public/excel'));
            }

            if (!File::isDirectory(base_path('public/excel/config'))) {
                File::makeDirectory(base_path('public/excel/config'));
            }

            $Excel_writer = new Xls($spreadSheet);
            $path = base_path('public/excel/config/') . 'template_config.xls';
            $Excel_writer->save($path);
            // exit();
        } catch (Exception $e) {
            return;
        }
    }

    public function exportData(Request $r)
    {

        // export excel
        $this->ExportExcel();
        // setup filename
        $this->return = array_merge((array)$this->return, [
            'data' => url('excel/config/template_config.xls')
        ]);

        return response()->json($this->return, $this->return['code']);
    }

    public function uploadConfig(Request $r)
    {
        unset($r['userAccess']);
        unset($r['appAccess']);
        unset($r['auth']);
        DB::beginTransaction();
        
        foreach ($r->post() as $key => $value) {               
            
            $newConfig = [     
                'config_code' => $this->getCode(),
                'config_name' => $value['config_name'],
                'config_tipe' => $value['config_tipe'],
                // 'bpjs_component' => $value['bpjs_component'],
                'config_status' => 1,
                'created_by' => $value['created_by'],
            ];

            $id = (new Masterconfig)->add($newConfig);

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

    public function edit(Request $r)
    {
        // validation input
        $this->validate($r, [
            'id' => 'required',
            'config_code' => 'required',
            'config_name' => 'required',
            'updated_by' => 'required',
        ]);

        try {
            if (!($sql = (new MasterConfig)->edit($r->all(), $r->id))) {
                // if failed
                throw new Exception("Gagal Menyimpan Data");
            } else {
                // if success
                $this->return = array_merge((array)$this->return, [
                    'data' => $sql->id
                ]);
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => $err->getMessage(),
                'code' => 401
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function delete(Request $r)
    {
        // proses soft delete
        if (!($sql = (new MasterConfig)->del($r->id))) {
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

        $count = MasterConfig::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'CONF' . $kode;
        } else {
            return 'CONF' . $kode;
        }
    }
}
