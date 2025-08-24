<?php

namespace App\Http\Controllers\Transactions;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Transaction\{DataRekening};

// get library of process
use Illuminate\Http\Request;;
use Illuminate\Support\Facades\DB;

use Exception;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class DataRekeningController extends Controller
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
            $data = DataRekening::selectRaw('data_rekening.id, profiles.profile_name, data_rekening.bi_code, data_rekening.bank_name, data_rekening.no_rekening, data_rekening.account_name, data_rekening.rek_status, mst_customer.customer_name, mst_customer.customer_code, mst_customer.unit_code')
                ->leftJoin('profiles', 'profiles.users_id', '=', 'data_rekening.users_id')
                ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'data_rekening.customer_code')
                ->where('data_rekening.customer_code', $customer_code)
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
                'status'    => true,
                'message'   => $err->getMessage(),
                'code'      => 200
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function uploadRekening(Request $r)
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

            $biCode = DB::table('mst_bank')
            ->where('bank_name', $value['bank_name'])
            ->value('bi_code');

            $dataRekeningNew = [     
                'users_id' => $getUser,
                'bi_code' => $biCode,
                'no_rekening' => $value['no_rekening'],
                'account_name' => $value['account_name'],
                'rek_status' => 1,
                'created_by' => $value['created_by']
            ];

            $id = (new DataRekening)->add($dataRekeningNew);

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
            // get data cuti by id user
            $data = DataRekening::selectRaw('data_rekening.id, profiles.profile_name, data_rekening.bi_code, mst_bank.bank_name, data_rekening.no_rekening, data_rekening.account_name, data_rekening.rek_status, mst_customer.customer_name, mst_customer.customer_code, mst_customer.unit_code')
                ->leftJoin('profiles', 'profiles.users_id', '=', 'data_rekening.users_id')
                ->leftJoin('placement', 'placement.users_id', '=', 'data_rekening.users_id')
                ->leftJoin('mst_bank', 'mst_bank.bi_code', '=', 'data_rekening.bi_code')
                ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
                ->where('placement.customer_code', $customer_code)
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

    public function add(Request $r)
    {
        unset($r['appAccess']);

        DataRekening::where('users_id', $r->users_id)
            // ->where('account_name', $r->account_name)
            ->where('rek_status', 1)
            ->update(['rek_status' => 0]);

        if (!($id = (new DataRekening)->add($r->all()))) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Gagal menambahkan data',
                'code' => 400
            ]);
        } else {
            $this->return = array_merge((array)$this->return, [
                'status' => true,
                'message' => 'Data berhasil ditambahkan',
                'data'  => $id
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function ExportExcel($data, $bank)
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
            $spreadSheet->getActiveSheet()->setCellValue('C1', 'NAMA BANK');
            $spreadSheet->getActiveSheet()->setCellValue('D1', 'NOMOR REKENING');
            $spreadSheet->getActiveSheet()->setCellValue('E1', 'NAMA AKUN');

            // worksheet 2
            $sheet_2 = $spreadSheet->createSheet();
            $sheet_2->setTitle("Data Bank");

            // master jadwal pada customer tersebut
            $sheet_2->setCellValue('A1', 'Nama Bank');

            $dcount = 3;
            foreach ($data as $d) {
                $sheet_1->setCellValue('A' . $dcount, $d->profile_name);
                $sheet_1->setCellValue('B' . $dcount, $d->nik);

                $dcount = $dcount + 1;
            }           
            $bcount = 3;
            foreach ($bank as $b) {
                $sheet_2->setCellValue('A' . $bcount, $b->bank_name);

                $bcount = $bcount + 1;
            }           

            // check folder is exists
            if (!File::isDirectory(base_path('public/excel'))) {
                // if not exists then create folder
                File::makeDirectory(base_path('public/excel'));
            }

            if (!File::isDirectory(base_path('public/excel/data_rekening'))) {
                File::makeDirectory(base_path('public/excel/data_rekening'));
            }

            $Excel_writer = new Xls($spreadSheet);
            $path = base_path('public/excel/data_rekening/') . 'template_data_rekening.xls';
            $Excel_writer->save($path);
            // exit();
        } catch (Exception $e) {
            return;
        }
    }
    

    public function exportData(Request $r)
    {
        try {
            $data = DB::table('users')
            ->join('profiles', 'profiles.users_id', '=', 'users.id')
            ->leftJoin('data_rekening', 'data_rekening.users_id', '=', 'users.id')
            ->leftJoin('placement', 'placement.users_id', '=', 'users.id')
            ->select(
                'profiles.profile_name',
                'profiles.nik'
            )
            ->where('users.status', 1)
            ->whereNull('data_rekening.rek_status')
            
            ->where('placement.customer_code', $r->customer_code)
            ->get();

            $bank = DB::table('mst_bank')->select('bi_code', 'bank_name')->get();

            $this->ExportExcel($data, $bank);
            // setup filename
            $this->return = array_merge((array)$this->return, [
                'data' => url('excel/data_rekening/template_data_rekening.xls')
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
}
