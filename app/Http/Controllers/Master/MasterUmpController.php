<?php

namespace App\Http\Controllers\Master;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterUmp};
use App\Models\Master\{MasterCustomer};

// get library of process
use Illuminate\Http\Request;;
use Exception;
use DB;

use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;


class MasterUmpController extends Controller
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
            $data = MasterUmp::select('mc.customer_name', 'mcp.customer_placement', 'mst_ump.id', 'mst_ump.ump_nilai', 'mst_ump.ump_tahun', 'mst_ump.ump_bulan', 'mst_ump.ump_status')
            ->join('mst_customer as mc', 'mc.customer_code', '=', 'mst_ump.customer_code')
            ->join('mst_customer_placement as mcp', 'mcp.customer_code', '=', 'mst_ump.customer_code')
            ->where('mst_ump.deleted_at', null)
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
            // get data master customer by id
            $data = MasterUmp::find($id);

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

    public function getByCustomerCode($customer_code)
    {
        try {
            // get data master customer by id
            $data = MasterUmp::select('mst_departemen.*', 'mst_customer.customer_name')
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

    public function ExportExcel()
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');
        try {
            // Buat objek Spreadsheet
            $spreadSheet = new Spreadsheet();

            // Worksheet 1 (Sheet pertama)
            $sheet1 = $spreadSheet->getActiveSheet();
            $sheet1->setTitle('Data UMP');
            $sheet1->getDefaultColumnDimension()->setWidth(20);
            $sheet1->setCellValue('A1', 'ump_provinsi');
            $sheet1->setCellValue('B1', 'ump_nilai');
            $sheet1->setCellValue('C1', 'ump_tahun');

                       
            if (!File::isDirectory(base_path('public/excel'))) {
                File::makeDirectory(base_path('public/excel'));
            }

            if (!File::isDirectory(base_path('public/excel/ump'))) {
                File::makeDirectory(base_path('public/excel/ump'));
            }

            // Simpan file Excel
            $Excel_writer = new Xls($spreadSheet);
            $path = base_path('public/excel/ump/') . 'template_ump.xls';
            $Excel_writer->save($path);

        } catch (Exception $e) {
            return;
        }
    }

    public function exportData(Request $r)
    {
        
        $this->ExportExcel();

        // setup filename
        $this->return = array_merge((array)$this->return, [
            'data' => url('excel/ump/template_ump.xls')
        ]);

        return response()->json($this->return, $this->return['code']);
    }

    public function uploadUmp(Request $r)
    {
        try {
            unset($r['userAccess']);
            unset($r['appAccess']);
            unset($r['auth']);
            DB::beginTransaction();
            
            // Pastikan data request berupa array
            $data = $r->post();
            if (!is_array($data)) {
                throw new \Exception('Format data tidak valid, harus berupa array.');
            }

            foreach ($data as $key => $value) {
                $newUmp = [     
                    'ump_code' => $this->getCode(),
                    'ump_provinsi' => $value['ump_provinsi'],
                    'ump_nilai' => $value['ump_nilai'],
                    'ump_tahun' => $value['ump_tahun'],
                    'created_by' => $value['created_by'],
                ];

                $id = (new MasterUmp)->add($newUmp);

                if (!$id) {
                    DB::rollback();
                    $this->return = array_merge((array)$this->return, [
                        'status' => false,
                        'message' => 'Gagal Menambahkan Data UMP',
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
        } catch (\Exception $th) {
            DB::rollback(); // Tambahkan rollback di sini untuk memastikan konsistensi
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => $th->getMessage(),
                'code' => 500
            ]);

            return response()->json($this->return, $this->return['code']);
        }
    }

    
    public function add(Request $r)
    {

        try {
            if (!($id = (new MasterUmp)->add($r->all()))) {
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
        ]);

        try {
            if (!($sql = (new MasterUmp)->edit($r->all(), $r->id))) {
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

    public function editS(Request $r)
    {
        // validation input
        $this->validate($r, [
            'id' => 'required',            
        ]);

        try {
            if (!($sql = (new MasterUmp)->edit($r->all(), $r->id))) {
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

    public function editSelected(Request $r)
    {
        try {
            // Pastikan data dikonversi ke array
            $data = json_decode($r->getContent(), true);

            if (!is_array($data)) {
                throw new Exception("Data yang dikirim harus berupa array.");
            }

            foreach ($data as $ump) {  
                if (!isset($ump['ump_status'])) {
                    throw new Exception("Key 'ump_status' tidak ditemukan dalam salah satu elemen data.");
                }

                if (!isset($ump['id'])) {
                    throw new Exception("Key 'id' tidak ditemukan dalam salah satu elemen data.");
                }

                if ($ump['ump_status'] == 0) {
                    $ump['ump_status'] = 1; 
                }

                if (!(new MasterUmp)->edit($ump, $ump['id'])) {
                    throw new Exception("Gagal menyimpan data untuk ID: " . $ump['id']);
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'Data berhasil diupdate',
                'code' => 200,
                'data' => $data
            ], 200);

        } catch (\Throwable $err) {
            \Log::error('Error editSelected:', ['error' => $err->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => $err->getMessage(),
                'code' => 401,
                'data' => []
            ], 401);
        }
    }

    public function delete(Request $r)
    {
        // proses soft delete
        if (!($sql = (new MasterUmp)->del($r->id))) {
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

    public function changeStatus(Request $r)
    {
        // proses soft delete
        if (!($sql = (new MasterUmp)->edit($r->all(), $r->id))) {
            // if failed
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Gagal mengubah data',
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

        $count = MasterUmp::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'UMP' . $kode;
        } else {
            return 'UMP' . $kode;
        }
    }
}
