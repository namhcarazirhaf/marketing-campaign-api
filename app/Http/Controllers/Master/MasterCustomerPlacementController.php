<?php

namespace App\Http\Controllers\Master;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterCustomerPlacement, MasterCustomer};
use App\Models\Transaction\{UserPlacement};

// get library of process
use Illuminate\Http\Request;;

use Exception;
use DB;

// export excel
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;


class MasterCustomerPlacementController extends Controller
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
            $data = MasterCustomerPlacement::select('mst_customer_placement.id','mst_customer_placement.placement_code', 'mst_customer.customer_name', 'mst_customer_placement.customer_placement', 'mst_customer_placement.status','mst_customer.customer_code','mst_customer.customer_name', 'mst_customer.customer_tipe_company')
                ->join('mst_customer', 'mst_customer.customer_code', '=', 'mst_customer_placement.customer_code')
                ->where('mst_customer_placement.deleted_at', null)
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

    // user placement function
    public function getUserPlacement($customer_code)
    {
        try {
            // get data master customer by id
            $data = UserPlacement::select('mst_customer_placement.id', 'mst_customer_placement.placement_code', 'profiles.profile_name', 'mst_customer_placement.customer_placement', 'mst_customer.customer_name', 'user_customer_placement.status')
                ->join('profiles', 'profiles.users_id', '=', 'user_customer_placement.users_id')
                ->join('mst_customer_placement', 'mst_customer_placement.placement_code', '=', 'user_customer_placement.placement_code')
                ->join('mst_customer', 'mst_customer.customer_code', '=', 'mst_customer_placement.customer_code')
                ->where('user_customer_placement.deleted_at', null)
                ->where('mst_customer.customer_code', $customer_code)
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
    public function getPlacement($id)
    {
        try {
            // get data master customer by id
            $data = UserPlacement::select('profiles.profile_name', 'mst_customer_placement.customer_placement', 'user_customer_placement.placement_code', 'mst_customer.customer_name', 'user_customer_placement.status')
                ->join('profiles', 'profiles.users_id', '=', 'user_customer_placement.users_id')
                ->join('mst_customer_placement', 'mst_customer_placement.placement_code', '=', 'user_customer_placement.placement_code')
                ->join('mst_customer', 'mst_customer.customer_code', '=', 'mst_customer_placement.customer_code')
                ->where('user_customer_placement.deleted_at', null)
                ->where('user_customer_placement.users_id', $id)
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

    public function ExportExcel($customer)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');
        try {
            // worksheet 1
            $spreadSheet = new Spreadsheet();
            $spreadSheet->getActiveSheet()->getDefaultColumnDimension()->setWidth(20);
            $spreadSheet->getActiveSheet()->setCellValue('A1', 'nama_CustomerPlacement');
            $spreadSheet->getActiveSheet()->setCellValue('B1', 'kode_perusahaan');

            // worksheet 2
            $sheet_2 = $spreadSheet->createSheet();
            $sheet_2->setTitle("Master Customer");

            // master jadwal pada customer tersebut
            $sheet_2->setCellValue('A1', 'LIST PERUSAHAAN');
            $sheet_2->setCellValue('A2', 'Nama Perusahaan');
            $sheet_2->setCellValue('B2', 'kode_perusahaan');
            $ccount = 3;
            foreach ($customer as $c) {
                $sheet_2->setCellValue('A' . $ccount, $c->customer_name);
                $sheet_2->setCellValue('B' . $ccount, $c->customer_code);

                $ccount = $ccount + 1;
            }

            // check folder is exists
            if (!File::isDirectory(base_path('public/excel'))) {
                // if not exists then create folder
                File::makeDirectory(base_path('public/excel'));
            }

            if (!File::isDirectory(base_path('public/excel/CustomerPlacement'))) {
                File::makeDirectory(base_path('public/excel/CustomerPlacement'));
            }

            $Excel_writer = new Xls($spreadSheet);
            $path = base_path('public/excel/CustomerPlacement/') . 'template_CustomerPlacement.xls';
            $Excel_writer->save($path);
            // exit();
        } catch (Exception $e) {
            return;
        }
    }

    public function exportData(Request $r)
    {
        // get customer code
        $customer = MasterCustomer::selectRaw('customer_name, customer_code')
            ->where('status', 1)
            ->get();

        // export excel
        $this->ExportExcel($customer);
        // setup filename
        $this->return = array_merge((array)$this->return, [
            'data' => url('excel/CustomerPlacement/template_CustomerPlacement.xls')
        ]);

        return response()->json($this->return, $this->return['code']);
    }

    public function getByCustomerCode($customer_code)
    {
        try {
            // get data master customer by id
            $data = MasterCustomerPlacement::select(
                'mst_customer_placement.placement_code',
                'mst_customer.customer_name',
                'mst_customer_placement.customer_placement',
                'mst_customer_placement.status'
            )
                ->join('mst_customer', 'mst_customer.customer_code', '=', 'mst_customer_placement.customer_code')
                ->where('mst_customer_placement.customer_code', $customer_code)
                ->where('mst_customer_placement.status', '!=', 0) // hanya ambil status selain 0
                ->whereNull('mst_customer_placement.deleted_at')  // lebih rapi pakai whereNull
                ->get();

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


    public function add(Request $r)
    {
        if ((new MasterCustomerPlacement)->isExists($r)) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Kode atau nama telah terdaftar',
                'code' => 401
            ]);

            return response()->json($this->return, $this->return['code']);
        }

        try {
            // Ubah hanya value string ke uppercase
            $input = collect($r->all())->map(function ($value) {
                return is_string($value) ? strtoupper($value) : $value;
            })->toArray();

            if (!($id = (new MasterCustomerPlacement)->add($input))) {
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

    // add user placement
    public function addUserPlacement(Request $r)
    {
        try {
            if (!($id = (new UserPlacement)->add($r->all()))) {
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
        // Validasi input
        $this->validate($r, [
            'id' => 'required',
            'placement_code' => 'required',
            'customer_placement' => 'required',
            'updated_by' => 'required',
        ]);

        try {
            // Mencari data berdasarkan ID
            $item = MasterCustomerPlacement::find($r->id);
            if (!$item) {
                throw new Exception("Data tidak ditemukan");
            }

            // Mengupdate data sesuai inputan
            $item->placement_code = $r->placement_code; 
            $item->customer_placement = strtoupper($r->customer_placement); 
            $item->updated_by = $r->updated_by; 
            $item->save(); 
            // Response sukses
            $this->return = [
                'status' => true,
                'message' => 'Berhasil',
                'data' => $item->id,
                'code' => 200
            ];
        } catch (\Throwable $err) {
            // Response error
            $this->return = [
                'status' => false,
                'message' => $err->getMessage(),
                'code' => 401
            ];
        }

        return response()->json($this->return, $this->return['code']);
    }



    public function delete(Request $r)
    {
        // proses soft delete
        if (!($sql = (new MasterCustomerPlacement)->del($r->id))) {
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

        $count = MasterCustomerPlacement::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'PLC' . $kode;
        } else {
            return 'PLC' . $kode;
        }
    }
}
