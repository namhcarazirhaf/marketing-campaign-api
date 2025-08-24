<?php

namespace App\Http\Controllers\Master;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterPTKP};
use App\Models\User\{User, UserRoles};
use App\Models\Transaction\{Profiles, Placement, Pic, PlacementDepartemen};

// get library of process
use Illuminate\Http\Request;;
use Exception;
use Crypt;

use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use Illuminate\Support\Facades\DB;

class MasterPtkpController extends Controller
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
            $data = MasterPTKP::orderBy('id', 'desc')->where('deleted_at', null)->get();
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
            $data = MasterCustomer::where('customer_code', $customer_code)->first();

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
            if (!($id = (new MasterPTKP)->add($r->all()))) {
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

    public function uploadCustomer(Request $r)
    {
        unset($r['userAccess']);
        unset($r['appAccess']);
        unset($r['auth']);
        DB::beginTransaction();
        
        foreach ($r->post() as $key => $value) {
            // if ((new MasterCustomer)->isExists($value)) {
            //     $this->return = array_merge((array)$this->return, [
            //         'status' => false,
            //         'message' => 'Kode atau nama telah terdaftar',
            //         'code' => 401
            //     ]);

            //     return response()->json($this->return, $this->return['code']);
            // }
            
            $newCustomer = [     
                'customer_code' => $this->getCode(),
                'unit_code' => $value['unit_code'],
                'customer_name' => $value['customer_name'],
                'customer_address' => $value['customer_address'],
                'customer_placement' => $value['customer_placement'],
                'prefix' => $value['prefix'],
                'status' => 1,
                'created_by' => $value['created_by'],
            ];

            $id = (new MasterCustomer)->add($newCustomer);

            // if (!$id) {
            //     DB::rollback();
            //     $this->return = array_merge((array)$this->return, [
            //         'status' => false,
            //         'message' => 'Gagal Menambahkan Pelanggan',
            //         'code' => 400
            //     ]);

            //     return response()->json($this->return, $this->return['code']);
            // }

            if (!empty($value['cutoff_start']) && !empty($value['cutoff_end'])) {
                $cutoff = [
                    'customer_code' => $newCustomer['customer_code'],
                    'cutoff_start' => $value['cutoff_start'],
                    'cutoff_gaji' => $value['cutoff_gaji'],
                    'cutoff_end' => $value['cutoff_end'],
                    'created_by' => $value['created_by']
                ];

                // if (!(new MasterCutoff)->add($cutoff)) {
                //     DB::rollback();
                //     $this->return = array_merge((array)$this->return, [
                //         'status' => false,
                //         'message' => 'Gagal Menambahkan Cutoff',
                //         'code' => 400
                //     ]);

                //     return response()->json($this->return, $this->return['code']);
                // }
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

    public function ExportExcel()
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');
        try {
            // worksheet 1
            $spreadSheet = new Spreadsheet();
            $spreadSheet->getActiveSheet()->getDefaultColumnDimension()->setWidth(20);
            $spreadSheet->getActiveSheet()->setCellValue('A1', 'kode_perusahaan');
            $spreadSheet->getActiveSheet()->setCellValue('B1', 'nama_perusahaan');
            $spreadSheet->getActiveSheet()->setCellValue('C1', 'Alamat');
            $spreadSheet->getActiveSheet()->setCellValue('D1', 'Lokasi Kerja');
            $spreadSheet->getActiveSheet()->setCellValue('E1', 'Prefix');            
            $spreadSheet->getActiveSheet()->setCellValue('F1', 'tanggal_mulai_cut_off');
            $spreadSheet->getActiveSheet()->setCellValue('G1', 'tanggal_selesai_cut_off');
            $spreadSheet->getActiveSheet()->setCellValue('H1', 'tanggal_gaji');
            
            // // worksheet 2
            // $sheet_2 = $spreadSheet->createSheet();
            // $sheet_2->setTitle("Master Customer");

            // // master jadwal pada customer tersebut
            // $sheet_2->setCellValue('A1', 'LIST PERUSAHAAN');
            // $sheet_2->setCellValue('A2', 'Nama Perusahaan');
            // $sheet_2->setCellValue('B2', 'Prefix');
            // $sheet_2->setCellValue('D2', 'Kode Departemen');
            // $sheet_2->setCellValue('E2', 'Nama Departemen');
            // $sheet_2->setCellValue('G2', 'Role Akses');

            

            // check folder is exists
            if (!File::isDirectory(base_path('public/excel'))) {
                // if not exists then create folder
                File::makeDirectory(base_path('public/excel'));
            }

            if (!File::isDirectory(base_path('public/excel/customers'))) {
                File::makeDirectory(base_path('public/excel/customers'));
            }

            $Excel_writer = new Xls($spreadSheet);
            $path = base_path('public/excel/customers/') . 'template_customer.xls';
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
            'data' => url('excel/customers/template_customer.xls')
        ]);

        return response()->json($this->return, $this->return['code']);
    }



    public function edit(Request $r)
    {
        // validation input
        $this->validate($r, [
            'id' => 'required',
            'customer_code' => 'required',
            'customer_name' => 'required',
            'customer_address' => 'required',
            'updated_by' => 'required',
        ]);

        try {
            $update = [
                'customer_code' => $r->customer_code,
                'customer_name' => $r->customer_name,
                'customer_address' => $r->customer_address,
                'customer_pos_code' => $r->customer_pos_code,
                'prefix' => $r->prefix,
                'status' => $r->status,
                'updated_by' => $r->updated_by
            ];
            if (!($sql = (new MasterCustomer)->edit($update, $r->id))) {
                // if failed
                throw new Exception("Gagal Menyimpan Data");
            } else {
                if ($r->has('cutoff_start')) {
                    (new MasterCutoff)->edit([
                        'cutoff_start' => $r->cutoff_start,
                        'cutoff_end' => $r->cutoff_end,
                    ], $r->id);
                }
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
        if (!($sql = (new MasterCustomer)->del($r->id))) {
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

        $count = MasterCustomer::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'MC' . $kode;
        } else {
            return 'MC' . $kode;
        }
    }
}