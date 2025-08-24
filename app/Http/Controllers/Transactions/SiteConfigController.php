<?php

namespace App\Http\Controllers\Transactions;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Transaction\{SiteConfig};
use App\Models\Transaction\{SiteBpjs};
use App\Models\Master\{MasterCustomer};
use App\Models\Master\{MasterConfig};

// get library of process
use Illuminate\Http\Request;;
use Exception;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;

class SiteConfigController extends Controller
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
            // get data cuti by id user
            $data = SiteConfig::join('mst_config as mc', 'mc.config_code', '=', 'site_config.config_code')
                ->join('mst_customer as mcus', 'mcus.customer_code', '=', 'site_config.customer_code')
                ->select('mcus.customer_name', 'mc.config_name', 'site_config.config_code', 'site_config.config_status')
                ->where('site_config.deleted_at', null)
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

    public function getByCustomerCode($customer_code)
    {
        try {
            // get data cuti by id user
            $data = SiteConfig::select('site_config.id', 'site_config.customer_code', 'mcus.customer_name', 'mc.config_name', 'mc.config_tipe', 'site_config.config_code', 'site_config.config_status')
                ->join('mst_config as mc', 'mc.config_code', '=', 'site_config.config_code')
                ->join('mst_customer as mcus', 'mcus.customer_code', '=', 'site_config.customer_code')
                ->where('site_config.deleted_at', null)
                ->where('site_config.customer_code', $customer_code)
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

    public function getBpjsByCustomerCode($customer_code)
    {
        try {
            // get data cuti by id user
            $data = SiteConfig::select('site_config.id', 'site_config.customer_code', 'mcus.customer_name', 'mc.config_name', 'mc.config_tipe', 'site_config.config_code', 'site_config.config_status')
                ->join('mst_config as mc', 'mc.config_code', '=', 'site_config.config_code')
                ->join('mst_customer as mcus', 'mcus.customer_code', '=', 'site_config.customer_code')
                ->where('site_config.deleted_at', null)
                ->where('site_config.customer_code', $customer_code)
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

    public function getByConfigCode(Request $r)
    {
        try {
            // get data cuti by id user
            $data = SiteConfig::join('mst_config as mc', 'mc.config_code', '=', 'site_config.config_code')
                ->join('mst_customer as mcus', 'mcus.customer_code', '=', 'site_config.customer_code')                
                ->select('mcus.customer_name', 'mc.config_name', 'site_config.config_code', 'site_config.config_status')
                ->where('site_config.deleted_at', null)
                ->where('site_config.customer_code', $r->customer_code)
                ->where('mc.config_code', $r->config_code)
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

    public function ExportExcel($customer, $config)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');
        try {
            // worksheet 1
            $spreadSheet = new Spreadsheet();
            $spreadSheet->getActiveSheet()->getDefaultColumnDimension()->setWidth(20);
            $spreadSheet->getActiveSheet()->setCellValue('A1', 'nama_perusahaan');
            $spreadSheet->getActiveSheet()->setCellValue('B1', 'kode_unit');
            $spreadSheet->getActiveSheet()->setCellValue('C1', 'komponen_gaji');
            $spreadSheet->getActiveSheet()->setCellValue('D1', 'tipe_komponen');

            // worksheet 2
            $sheet_2 = $spreadSheet->createSheet();
            $sheet_2->setTitle("Daftar Komponen Input");

            // master jadwal pada customer tersebut
            $sheet_2->setCellValue('A1', 'LIST PERUSAHAAN');
            $sheet_2->setCellValue('A2', 'Nama Perusahaan');
            $sheet_2->setCellValue('B2', 'Kode Unit');
            $sheet_2->setCellValue('D2', 'Komponen Gaji');
            $sheet_2->setCellValue('E2', 'Tipe Komponen');

            $ccount = 3;
            foreach ($customer as $c) {
                $sheet_2->setCellValue('A' . $ccount, $c->customer_name);
                $sheet_2->setCellValue('B' . $ccount, $c->unit_code);

                $ccount++;
            }

            $dcount = 3;
            foreach ($config as $d) {
                $sheet_2->setCellValue('D' . $dcount, $d->config_name);
                $sheet_2->setCellValue('E' . $dcount, $d->config_tipe);

                $dcount++;
            }

            // Check if folders exist, create if not
            if (!File::isDirectory(base_path('public/excel'))) {
                File::makeDirectory(base_path('public/excel'));
            }

            if (!File::isDirectory(base_path('public/excel/siteconfig'))) {
                File::makeDirectory(base_path('public/excel/siteconfig'));
            }

            // Ambil customer_name dari customer pertama
            $customer_name = isset($customer[0]) ? $customer[0]->customer_name : 'default';

            // Bersihkan karakter yang tidak diizinkan dalam nama file
            $customer_name = preg_replace('/[^A-Za-z0-9_\-]/', '_', $customer_name);

            // Set path dengan customer_name dalam nama file
            $file_name = "template_konfigurasi_{$customer_name}.xls";
            $path = base_path("public/excel/siteconfig/{$file_name}");

            $Excel_writer = new Xls($spreadSheet);
            $Excel_writer->save($path);

        } catch (Exception $e) {
            return;
        }
    }

    public function exportData(Request $r)
    {
        // get customer prefix
        $customer = MasterCustomer::select('customer_name', 'unit_code')
            ->where('status', 1)
            ->where('customer_code', $r->customer_code)
            ->get();

        $config = MasterConfig::select('config_name', 'config_tipe')
            ->where('deleted_at', null)
            ->whereIn('config_tipe', ["pendapatan", "potongan", "lembur", "gaji_pokok", "upah_minimum"])
            ->get();
        
        // Export excel
        $this->ExportExcel($customer, $config);

        // Ambil customer_name untuk digunakan dalam respons JSON
        $customer_name = isset($customer[0]) ? $customer[0]->customer_name : 'default';
        $customer_name = preg_replace('/[^A-Za-z0-9_\-]/', '_', $customer_name);

        // Setup filename dalam response JSON
        $file_name = "template_konfigurasi_{$customer_name}.xls";
        
        $this->return = array_merge((array)$this->return, [
            'data' => url("excel/siteconfig/{$file_name}")
        ]);

        return response()->json($this->return, $this->return['code']);
    }

    public function uploadSiteConfig(Request $r)
    {
        unset($r['userAccess']);
        unset($r['appAccess']);
        unset($r['auth']);
        DB::beginTransaction();
        
        foreach ($r->post() as $key => $value) {               
            $getPerusahaanCode = MasterCustomer::where('unit_code', $value['customer_code'])->first();
            $getConfigCode = MasterConfig::where('config_name', $value['config_code'])->first();
            $newSiteConfig = [     
                'customer_code' => $getPerusahaanCode['customer_code'],
                'config_code' => $getConfigCode['config_code'],
                'config_status' => 1,
                'created_by' => $value['created_by'],
            ];

            $id = (new SiteConfig)->add($newSiteConfig);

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

    // get ubah data mandiri
    public function getChangeScheduleByCustomerCode($customer_code)
    {
        try {
            // get data cuti by id user
            $data = SiteConfig::join('mst_config as mc', 'mc.config_code', '=', 'site_config.config_code')
                ->join('mst_customer as mcus', 'mcus.customer_code', '=', 'site_config.customer_code')
                ->select('mcus.customer_name', 'mc.config_name', 'site_config.config_code', 'site_config.config_status')
                ->where('site_config.deleted_at', null)
                ->where('site_config.config_code', 'CONF001')
                ->where('site_config.customer_code', $customer_code)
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
        // if ((new SiteConfig)->isExists($r)) {
        //     $this->return = array_merge((array)$this->return, [
        //         'status' => false,
        //         'message' => 'List konfigurasi telah terdaftar',
        //         'code' => 401
        //     ]);

        //     return response()->json($this->return, $this->return['code']);
        // }

        if (!($id = (new SiteConfig)->add($r->all()))) {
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
        // Validation holiday date exists
        if ((new SiteConfig)->isExists($r)) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'List konfigurasi telah terdaftar',
                'code' => 401
            ]);

            return response()->json($this->return, $this->return['code']);
        }

        if (!($id = (new SiteConfig)->edit($r->all(), $r->id))) {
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
        $del = (new siteConfig)->where(['id' => $r->id])->update([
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
}
