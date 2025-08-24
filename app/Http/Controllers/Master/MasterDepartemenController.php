<?php

namespace App\Http\Controllers\Master;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterDepartemen, MasterCustomer};

// get library of process
use Illuminate\Http\Request;;
use Exception;
use DB;

// export excel
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;


class MasterDepartemenController extends Controller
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
            // get data master customer join users
            $data = MasterDepartemen::orderBy('id', 'desc')->where('deleted_at', null)->get();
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
            // get data master customer by id
            $data = MasterDepartemen::find($id);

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

    public function ExportExcel($customer)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');
        try {
            // worksheet 1
            $spreadSheet = new Spreadsheet();
            $spreadSheet->getActiveSheet()->getDefaultColumnDimension()->setWidth(20);
            $spreadSheet->getActiveSheet()->setCellValue('A1', 'nama_departemen');
            $spreadSheet->getActiveSheet()->setCellValue('B1', 'prefix');

            // worksheet 2
            $sheet_2 = $spreadSheet->createSheet();
            $sheet_2->setTitle("Master Customer");

            // master jadwal pada customer tersebut
            $sheet_2->setCellValue('A1', 'LIST PERUSAHAAN');
            $sheet_2->setCellValue('A2', 'Nama Perusahaan');
            $sheet_2->setCellValue('B2', 'Prefix');
            $ccount = 3;
            foreach ($customer as $c) {
                $sheet_2->setCellValue('A' . $ccount, $c->customer_name);
                $sheet_2->setCellValue('B' . $ccount, $c->prefix);

                $ccount = $ccount + 1;
            }           

            // check folder is exists
            if (!File::isDirectory(base_path('public/excel'))) {
                // if not exists then create folder
                File::makeDirectory(base_path('public/excel'));
            }

            if (!File::isDirectory(base_path('public/excel/departemen'))) {
                File::makeDirectory(base_path('public/excel/departemen'));
            }

            $Excel_writer = new Xls($spreadSheet);
            $path = base_path('public/excel/departemen/') . 'template_departemen.xls';
            $Excel_writer->save($path);
            // exit();
        } catch (Exception $e) {
            return;
        }
    }

    public function exportData(Request $r)
    {
        // get customer code
        $customer = MasterCustomer::selectRaw('customer_name,prefix')
            ->where('status', 1)
            ->get();       

        // export excel
        $this->ExportExcel($customer);
        // setup filename
        $this->return = array_merge((array)$this->return, [
            'data' => url('excel/departemen/template_departemen.xls')
        ]);

        return response()->json($this->return, $this->return['code']);
    }

    public function uploadDepartemen(Request $r)
    {
        unset($r['userAccess']);
        unset($r['appAccess']);
        unset($r['auth']);
        DB::beginTransaction();
        
        foreach ($r->post() as $key => $value) {               
            $getCustomerCode = MasterCustomer::whereRaw('LOWER(prefix) = ?', [strtolower($value['prefix'])])->value('customer_code');
            $newDepartemen = [     
                'departemen_code' => $this->getCode(),
                'departemen_name' => $value['departemen_name'],
                'customer_code' => $getCustomerCode,
                'created_by' => $value['created_by'],
            ];

            $id = (new MasterDepartemen)->add($newDepartemen);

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

    public function getByCustomerCode($customer_code)
    {
        try {
            // get data master customer by id
            $data = MasterDepartemen::select('mst_departemen.departemen_code', 'mst_departemen.departemen_name', 'mst_customer.customer_name')
                ->join('mst_customer', 'mst_customer.customer_code', '=', 'mst_departemen.customer_code')
                ->where('mst_departemen.customer_code', $customer_code)
                ->where('mst_departemen.deleted_at', null)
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

    public function add(Request $r)
    {
        // Validation code exists
        if ((new MasterDepartemen)->isExists($r)) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Kode atau nama telah terdaftar',
                'code' => 401
            ]);

            return response()->json($this->return, $this->return['code']);
        }

        try {
            if (!($id = (new MasterDepartemen)->add($r->all()))) {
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

    public function edit(Request $r)
    {
        // validation input
        $this->validate($r, [
            'id' => 'required',
            'departemen_code' => 'required',
            'departemen_name' => 'required',
            'updated_by' => 'required',
        ]);

        try {
            if (!($sql = (new MasterDepartemen)->edit($r->all(), $r->id))) {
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
        if (!($sql = (new MasterDepartemen)->del($r->id))) {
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

        $count = MasterDepartemen::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'MD' . $kode;
        } else {
            return 'MD' . $kode;
        }
    }
}
