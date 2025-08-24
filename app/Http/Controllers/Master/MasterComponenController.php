<?php

namespace App\Http\Controllers\Master;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterComponen};

// get library of process
use Illuminate\Http\Request;;
use Exception;
use DB;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;

class MasterComponenController extends Controller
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
            $data = MasterComponen::orderBy('componen_name', 'asc')->where('deleted_at', null)->get();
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
    public function cobaQuery()
    {
        try {
            // get data master special leave join users
            $data = MasterComponen::orderBy('id')->where('deleted_at', null)->pluck('componen_tipe');
            return $data;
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

    public function showcomponenList()
    {
        try {
            // get data master special leave join users
            $data = MasterComponen::orderBy('componen_name', 'asc')
            ->where('deleted_at', null)
            ->whereIn('componen_tipe', ["pendapatan", "potongan", "lembur", "jam_lembur", "gaji_pokok", "upah_minimum"])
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
            $data = MasterComponen::find($id);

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
                'componen_code'    => strtoupper($r->componen_code),
                'componen_name'    => strtoupper($r->componen_name),
                'componen_tipe'    => strtoupper($r->componen_tipe),
                'tagihan_potongan'    => strtoupper($r->tagihan_potongan),
                'componen_input'    => strtoupper($r->componen_input),
                'tipe_input'    => strtoupper($r->tipe_input),
                'created_by'     => $r->created_by
            ];

            if (!($id = (new MasterComponen)->add($data))) {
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
            $spreadSheet->getActiveSheet()->setCellValue('A1', 'Nama Komponen');
            $spreadSheet->getActiveSheet()->setCellValue('B1', 'Tipe Komponen');
            $spreadSheet->getActiveSheet()->setCellValue('C1', 'Tipe');
            $spreadSheet->getActiveSheet()->setCellValue('D1', 'Tipe Input');
            $spreadSheet->getActiveSheet()->setCellValue('E1', 'Potongan Tagihan');

            
            // check folder is exists
            if (!File::isDirectory(base_path('public/excel'))) {
                // if not exists then create folder
                File::makeDirectory(base_path('public/excel'));
            }

            if (!File::isDirectory(base_path('public/excel/componen'))) {
                File::makeDirectory(base_path('public/excel/componen'));
            }

            $Excel_writer = new Xls($spreadSheet);
            $path = base_path('public/excel/componen/') . 'template_componen.xls';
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
            'data' => url('excel/componen/template_componen.xls')
        ]);

        return response()->json($this->return, $this->return['code']);
    }

    public function uploadComponen(Request $r)
    {
        unset($r['userAccess']);
        unset($r['appAccess']);
        unset($r['auth']);

        DB::beginTransaction();

        $lastCode = MasterComponen::count(); // ambil jumlah terakhir
        $prefix = 'COMP';

        foreach ($r->post() as $key => $value) {
            // Kalau componen_code kosong, generate manual
            if (empty($value['componen_code'])) {
                $lastCode++; // tambah 1 untuk tiap item baru
                $code = $prefix . str_pad($lastCode, 3, '0', STR_PAD_LEFT);
            } else {
                $code = $value['componen_code'];
            }

            $newcomponen = [
                'componen_code' => $code,
                'componen_name' => $value['componen_name'],
                'componen_tipe' => $value['componen_tipe'],
                'tagihan_potongan' => $value['potongan_tagihan'],
                'componen_input' => ($value['componen_input'] === 'input') 
                    ? 1 
                    : (($value['componen_input'] === 'fix') 
                        ? 0 
                        : (int) $value['componen_input']),
                'tipe_input' => $value['tipe_input'],
                'created_by' => (int) $value['created_by'],
            ];

            // return $newcomponen;

            $id = (new MasterComponen)->add($newcomponen);

            if (!$id) {
                DB::rollback();
                return response()->json([
                    'status' => false,
                    'message' => 'Gagal menambahkan komponen',
                    'code' => 400
                ], 400);
            }
        }

        DB::commit();

        return response()->json([
            'status' => true,
            'message' => 'Data berhasil diunggah',
            'code' => 200
        ], 200);
    }


    public function edit(Request $r)
    {
        // validation input
        $this->validate($r, [
            'id' => 'required',
            'componen_code' => 'required',
            'componen_name' => 'required',
            'updated_by' => 'required',
        ]);

        try {
            if (!($sql = (new MasterComponen)->edit($r->all(), $r->id))) {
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
        if (!($sql = (new MasterComponen)->del($r->id))) {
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

        $count = MasterComponen::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'COMP' . $kode;
        } else {
            return 'COMP' . $kode;
        }
    }
}
