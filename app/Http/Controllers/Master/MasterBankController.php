<?php

namespace App\Http\Controllers\Master;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterBank};

// get library of process
use Illuminate\Http\Request;;

use Exception;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;



class MasterBankController extends Controller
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

    public function show(Request $request)
    {
        try {
            $query = MasterBank::select('id', 'bi_code', 'rtgs_code', 'bank_name', 'branch_name', 'bank_city', 'skn_status', 'bank_status', 'created_by')
                ->whereNull('deleted_at');

            // Cek filter skn_status
            if ($request->has('skn_status') && $request->skn_status !== null && $request->skn_status !== '') {
                $query->where('skn_status', $request->skn_status);
            }

            $data = $query->get();

            if ($data->count() > 0) {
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

    // public function show()
    // {
    //     try {
    //         // get data master customer join users
    //         $data = MasterBank::orderBy('id', 'desc')->where('deleted_at', null)->get();
    //         if (count($data) > 0) {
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

    public function getById($id)
    {
        try {
            // get data master customer by id
            $data = MasterBank::find($id);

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
            // worksheet 1
            $spreadSheet = new Spreadsheet();
            $spreadSheet->getActiveSheet()->getDefaultColumnDimension()->setWidth(20);
            $spreadSheet->getActiveSheet()->setCellValue('A1', 'bi_code');
            $spreadSheet->getActiveSheet()->setCellValue('B1', 'rtgs_code');
            $spreadSheet->getActiveSheet()->setCellValue('C1', 'bank_name');
            $spreadSheet->getActiveSheet()->setCellValue('D1', 'branch_name');
            $spreadSheet->getActiveSheet()->setCellValue('E1', 'bank_city');
            $spreadSheet->getActiveSheet()->setCellValue('F1', 'skn_status');



            // check folder is exists
            if (!File::isDirectory(base_path('public/excel'))) {
                // if not exists then create folder
                File::makeDirectory(base_path('public/excel'));
            }

            if (!File::isDirectory(base_path('public/excel/bank'))) {
                File::makeDirectory(base_path('public/excel/bank'));
            }

            $Excel_writer = new Xls($spreadSheet);
            $path = base_path('public/excel/bank/') . 'template_bank.xls';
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
            'data' => url('excel/bank/template_bank.xls')
        ]);

        return response()->json($this->return, $this->return['code']);
    }

    private function formatBankData(array $data)
    {
        $fieldsToUpper = ['id', 'rtgs_code', 'bank_name', 'branch_name', 'bank_city'];

        foreach ($fieldsToUpper as $field) {
            if (isset($data[$field])) {
                $data[$field] = strtoupper($data[$field]);
            }
        }

        return $data;
    }

    public function add(Request $r)
    {
        try {
            $data = $this->formatBankData($r->all());

            if (!($id = (new MasterBank)->add($data))) {
                throw new Exception("Gagal Menyimpan Data");
            } else {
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
        $this->validate($r, [
            'id' => 'required|integer',
            'bi_code' => 'required|string',
            'rtgs_code' => 'required|string',
            'bank_name' => 'required|string',
            'branch_name' => 'required|string',
            'bank_city' => 'required|string',
            // 'skn_status' => 'required|integer',
            'updated_by' => 'required|integer',
        ]);

        $this->return = [
            'status' => true,
            'message' => 'Data berhasil diupdate',
            'code' => 200,
        ];

        try {
            // Gunakan hanya formatBankData agar field tertentu jadi UPPERCASE
            $data = $this->formatBankData($r->all());

            // Jalankan method edit dari model
            $sql = (new MasterBank)->edit($data, $r->id);

            if (!$sql) {
                throw new \Exception("Gagal menyimpan data");
            }

            $this->return['data'] = $sql->id;
        } catch (\Throwable $err) {
            $this->return = [
                'status' => false,
                'message' => $err->getMessage(),
                'code' => 500,
            ];
        }

        return response()->json($this->return, $this->return['code']);
    }


    public function uploadBank(Request $r)
    {
        unset($r['userAccess']);
        unset($r['appAccess']);
        unset($r['auth']);
        DB::beginTransaction();

        foreach ($r->post() as $key => $value) {

            $newBank = [
                'bi_code' => $value['bi_code'],
                'rtgs_code' => $value['rtgs_code'],
                'bank_name' => $value['bank_name'],
                'branch_name' => $value['branch_name'],
                'bank_city' => $value['bank_city'],
                'skn_status' => $value['skn_status'],
                'bank_status' => 1,
                'created_by' => $value['created_by'],
            ];

            $id = (new MasterBank)->add($newBank);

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

    public function delete(Request $r)
    {
        // proses soft delete
        if (!($sql = (new MasterBank)->del($r->id))) {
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

        $count = MasterBank::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'BPJS' . $kode;
        } else {
            return 'BPJS' . $kode;
        }
    }
}
