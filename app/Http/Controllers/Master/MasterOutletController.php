<?php

namespace App\Http\Controllers\Master;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterOutlet, MasterCustomerPlacement};
use App\Models\Transaction\{UserPlacement};
use App\Models\User\{UserRoles};

// get library of process
use Illuminate\Http\Request;
use Exception;
use Illuminate\Support\Facades\{DB, Validator, Log};

use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;


class MasterOutletController extends Controller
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
            $data = MasterOutlet::orderBy('id', 'desc')->where('deleted_at', null)->get();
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
            $data = MasterOutlet::find($id);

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

    public function getInactiveOutlets()
    {
        try {
            // Ambil data outlet yang statusnya 0 (tidak aktif) dengan urutan terbaru berdasarkan updated_at
            $data = MasterOutlet::select(
                'mst_outlet.id',
                'mst_outlet.outlet_code',
                'mst_outlet.outlet_name',
                'mst_outlet.outlet_address',
                'mst_outlet.outlet_phone',
                'mst_outlet.placement_code',
                'mst_customer_placement.customer_placement',
                'mst_outlet.status',
                'mst_outlet.updated_at' // Tambahkan agar bisa diurutkan
            )
                ->leftJoin('user_customer_placement', 'user_customer_placement.placement_code', '=', 'mst_outlet.placement_code')
                ->leftJoin('mst_customer_placement', 'mst_customer_placement.placement_code', '=', 'mst_outlet.placement_code')
                ->where('mst_outlet.status', 0)
                ->whereNull('mst_outlet.deleted_at')
                ->orderBy('mst_outlet.updated_at', 'DESC') // Urutkan berdasarkan waktu update terbaru
                ->get();

            // Respons default
            $response = [
                'status' => true,
                'message' => 'Data ditemukan',
                'data' => $data,
                'code' => 200
            ];

            // Jika data kosong, tetap return response normal
            if ($data->isEmpty()) {
                $response['status'] = false;
                $response['message'] = 'Data kosong';
                $response['data'] = [];
            }
        } catch (\Throwable $err) {
            // Tangkap error
            $response = [
                'status'    => false,
                'message'   => 'Terjadi kesalahan: ' . $err->getMessage(),
                'data'      => [],
                'code'      => 500
            ];
        }

        return response()->json($response, $response['code']);
    }

    public function updateStatus(Request $request, $id)
    {
        Log::info('Full Request Data:', $request->all()); // Log request

        $status = $request->input('status');
        $updatedBy = $request->input('updated_by'); // Ambil dari request

        if (is_null($status) || is_null($updatedBy)) {
            return response()->json([
                'status' => false,
                'message' => 'Status atau updated_by tidak ditemukan dalam request'
            ], 400);
        }

        // Cari outlet berdasarkan ID
        $outlet = MasterOutlet::find($id);
        if (!$outlet) {
            return response()->json([
                'status' => false,
                'message' => 'Outlet tidak ditemukan'
            ], 404);
        }

        // Update status dan updated_by
        $outlet->status = $status;
        $outlet->updated_by = $updatedBy;
        $outlet->save();

        return response()->json([
            'status' => true,
            'message' => 'Status berhasil diperbarui',
            'updated_status' => $outlet->status,
            'updated_by' => $outlet->updated_by
        ], 200);
    }

    public function getOutletByUserId($userId)
    {
        try {
            // Query untuk mendapatkan outlet berdasarkan placement_code yang dimiliki oleh users_id
            $data = UserPlacement::select(
                'profiles.profile_name',
                'mst_customer_placement.customer_placement',
                'user_customer_placement.placement_code',
                'mst_customer.customer_name',
                'user_customer_placement.status',
                'mst_outlet.outlet_name',
                'mst_outlet.outlet_code',
                'mst_outlet.placement_code'
            )
                ->join('profiles', 'profiles.users_id', '=', 'user_customer_placement.users_id')
                ->join('mst_customer_placement', 'mst_customer_placement.placement_code', '=', 'user_customer_placement.placement_code')
                ->join('mst_customer', 'mst_customer.customer_code', '=', 'mst_customer_placement.customer_code')
                ->join('mst_outlet', 'mst_outlet.placement_code', '=', 'user_customer_placement.placement_code')
                ->whereNull('user_customer_placement.deleted_at')
                ->where('user_customer_placement.users_id', $userId)
                ->where('mst_outlet.status', 1)
                ->get();

            // Jika data ditemukan, kembalikan response sukses
            if ($data->isNotEmpty()) {
                return response()->json([
                    'status' => true,
                    'message' => 'Data ditemukan',
                    'data' => $data,
                    'code' => 200
                ], 200);
            } else {
                throw new Exception("Data tidak ditemukan");
            }
        } catch (\Throwable $err) {
            return response()->json([
                'status' => false,
                'message' => 'Error: ' . $err->getMessage(),
                'code' => 400
            ], 400);
        }
    }
    public function getOutletByCustomerCode($customer_code)
    {
        try {
            if (!$customer_code) {
                return response()->json([
                    'status' => false,
                    'message' => 'Customer code diperlukan',
                    'code' => 400
                ], 400);
            }

            $data = MasterCustomerPlacement::select(
                'mst_customer_placement.placement_code',
                'mst_customer_placement.customer_code',
                'mst_customer_placement.customer_placement',
                'user_customer_placement.users_id',
                'profiles.nik',
                'profiles.profile_name'
            )
                ->leftJoin('user_customer_placement', 'user_customer_placement.placement_code', '=', 'mst_customer_placement.placement_code')
                ->leftJoin('profiles', 'profiles.users_id', '=', 'user_customer_placement.users_id')
                ->whereNull('mst_customer_placement.deleted_at')
                ->where('mst_customer_placement.customer_code', $customer_code)
                ->get();

            if ($data->isNotEmpty()) {
                return response()->json([
                    'status' => true,
                    'message' => 'Data ditemukan',
                    'data' => $data,
                    'code' => 200
                ], 200);
            } else {
                return response()->json([
                    'status' => false,
                    'message' => 'Data tidak ditemukan',
                    'code' => 404
                ], 404);
            }
        } catch (\Throwable $err) {
            return response()->json([
                'status' => false,
                'message' => 'Error: ' . $err->getMessage(),
                'code' => 500
            ], 500);
        }
    }

    public function add(Request $r)
    {
        try {
            // Ambil placement_code berdasarkan users_id dari request
            $userPlacement = UserPlacement::where('users_id', $r->users_id)
                ->where('status', 1) // Hanya yang aktif
                ->first();

            if (!$userPlacement) {
                return response()->json([
                    'status' => false,
                    'message' => 'User belum memiliki penempatan',
                    'code' => 400
                ], 400);
            }

            // Validasi apakah kode outlet sudah ada
            if ((new MasterOutlet)->isExists($r)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Kode atau nama outlet telah terdaftar',
                    'code' => 401
                ], 401);
            }

            // Tambahkan placement_code ke request data dengan huruf besar
            $data = $r->all();
            $data['placement_code'] = strtoupper($userPlacement->placement_code);

            if (isset($data['nama_outlet'])) {
                $data['nama_outlet'] = strtoupper($data['nama_outlet']);
            }

            // Simpan data outlet
            $id = (new MasterOutlet)->add($data);

            if (!$id) {
                throw new Exception("Gagal Menyimpan Data. Periksa Input atau Database.");
            }

            return response()->json([
                'status' => true,
                'message' => 'Data berhasil disimpan',
                'data' => $id,
                'code' => 200
            ], 200);
        } catch (\Throwable $err) {
            return response()->json([
                'status' => false,
                'message' => 'Error: ' . $err->getMessage(),
                'code' => 401
            ], 401);
        }
    }


    public function addFromWeb(Request $r)
    {
        try {
            // Ambil semua data dari request
            $data = $r->all();

            // Pastikan field tertentu dalam huruf besar
            $fieldsToUpper = ['outlet_name', 'outlet_address', 'outlet_owner'];
            foreach ($fieldsToUpper as $field) {
                if (isset($data[$field])) {
                    $data[$field] = strtoupper($data[$field]);
                }
            }

            if (!($id = (new MasterOutlet)->add($data))) {
                // Jika gagal menyimpan data
                throw new Exception("Gagal Menyimpan Data");
            } else {
                // Jika sukses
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
            'outlet_code' => 'required',
            'outlet_name' => 'required',
            'outlet_address' => 'required',
            'outlet_owner' => 'required',
            'outlet_phone' => 'required',
            'updated_by' => 'required',
        ]);

        try {
            // Ambil semua data dari request
            $data = $r->all();

            // Pastikan field tertentu dalam huruf besar
            $fieldsToUpper = ['outlet_code', 'outlet_name', 'outlet_address', 'outlet_owner'];
            foreach ($fieldsToUpper as $field) {
                if (isset($data[$field])) {
                    $data[$field] = strtoupper($data[$field]);
                }
            }

            if (!($sql = (new MasterOutlet)->edit($data, $r->id))) {
                // Jika gagal menyimpan data
                throw new Exception("Gagal Menyimpan Data");
            } else {
                // Jika sukses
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
        if (!($sql = (new MasterOutlet)->del($r->id))) {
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

    public function getPlacementVisit()
    {
        try {
            // get data master customer by id
            $data = MasterCustomerPlacement::select('mst_customer_placement.placement_code', 'mst_customer.customer_name', 'mst_customer_placement.customer_placement', 'mst_customer_placement.status')
                ->join('mst_customer', 'mst_customer.customer_code', '=', 'mst_customer_placement.customer_code')
                ->where('mst_customer.visit_status', 1)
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

    public function uploadOutlet(Request $r)
    {
        // Hapus data yang tidak perlu
        unset($r['userAccess']);
        unset($r['appAccess']);
        unset($r['auth']);

        DB::beginTransaction();

        foreach ($r->post() as $key => $value) {
            $newOutlet = [
                'outlet_code' => strtoupper($this->getCode()),
                'outlet_name' => strtoupper($value['outlet_name']),
                'outlet_address' => strtoupper($value['outlet_address']),
                'outlet_owner' => strtoupper($value['outlet_owner']),
                'outlet_phone' => $value['outlet_phone'],
                'placement_code' => strtoupper($value['placement_code']),
                'status' => 1,
                'created_by' => $value['created_by'],
            ];

            $id = (new MasterOutlet)->add($newOutlet);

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

    public function ExportExcel($data)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');

        try {
            // Worksheet 1
            $spreadSheet = new Spreadsheet();
            $spreadSheet->getActiveSheet()->getDefaultColumnDimension()->setWidth(20);
            $spreadSheet->getActiveSheet()->setCellValue('A1', 'nama_outlet');
            $spreadSheet->getActiveSheet()->setCellValue('B1', 'alamat_outlet');
            $spreadSheet->getActiveSheet()->setCellValue('C1', 'nama_pemilik');
            $spreadSheet->getActiveSheet()->setCellValue('D1', 'no_telepon');
            $spreadSheet->getActiveSheet()->setCellValue('E1', 'kode_area');

            // $row = 2;
            // foreach ($data as $d) {
            //     $spreadSheet->getActiveSheet()->setCellValue('A' . $row, strtoupper($d->outlet_name));
            //     $spreadSheet->getActiveSheet()->setCellValue('B' . $row, strtoupper($d->outlet_address));
            //     $spreadSheet->getActiveSheet()->setCellValue('C' . $row, strtoupper($d->outlet_owner));
            //     $spreadSheet->getActiveSheet()->setCellValue('D' . $row, $d->outlet_phone);
            //     $spreadSheet->getActiveSheet()->setCellValue('E' . $row, strtoupper($d->customer_placement));

            //     $row++;
            // }

            // Worksheet 2
            $sheet_2 = $spreadSheet->createSheet();
            $sheet_2->setTitle("Area Outlet");
            $sheet_2->setCellValue('A1', 'Kode Area');
            $sheet_2->setCellValue('B1', 'Nama Area');

            $ccount = 2;
            foreach ($data as $d) {
                $sheet_2->setCellValue('A' . $ccount, strtoupper($d->placement_code));
                $sheet_2->setCellValue('B' . $ccount, strtoupper($d->customer_placement));

                $ccount++;
            }

            // Periksa apakah folder tersedia, jika tidak, buat folder baru
            if (!File::isDirectory(base_path('public/excel'))) {
                File::makeDirectory(base_path('public/excel'));
            }

            if (!File::isDirectory(base_path('public/excel/outlet'))) {
                File::makeDirectory(base_path('public/excel/outlet'));
            }

            // Simpan file Excel
            $Excel_writer = new Xls($spreadSheet);
            $path = base_path('public/excel/outlet/') . 'template_outlet.xls';
            $Excel_writer->save($path);
        } catch (Exception $e) {
            return;
        }
    }


    public function exportData(Request $r)
    {
        $data = MasterCustomerPlacement::select('mst_customer_placement.placement_code', 'mst_customer_placement.customer_placement', 'mst_customer_placement.status')
            ->join('mst_customer', 'mst_customer.customer_code', '=', 'mst_customer_placement.customer_code')
            ->where('mst_customer.visit_status', 1)
            ->where('mst_customer_placement.deleted_at', null)
            ->get();
        // export excel
        $this->ExportExcel($data);
        // setup filename
        $this->return = array_merge((array)$this->return, [
            'data' => url('excel/outlet/template_outlet.xls')
        ]);

        return response()->json($this->return, $this->return['code']);
    }

    // get ubah data mandiri
    public function getOutletByCode($outlet_code)
    {
        try {
            $data = MasterOutlet::where('outlet_code', $outlet_code)->whereNull('deleted_at')->first();

            if ($data) {
                return response()->json([
                    'status' => true,
                    'data' => $data,
                    'code' => 200
                ], 200);
            } else {
                throw new Exception("Data Outlet Tidak Ditemukan");
            }
        } catch (\Throwable $err) {
            return response()->json([
                'status' => false,
                'message' => $err->getMessage(),
                'code' => 400
            ], 400);
        }
    }

    public function getCode()
    {
        $kode =  '001';

        $count = MasterOutlet::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'OUT' . $kode;
        } else {
            return 'OUT' . $kode;
        }
    }
}
