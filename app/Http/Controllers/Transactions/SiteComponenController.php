<?php

namespace App\Http\Controllers\Transactions;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Transaction\{SiteComponen};
use App\Models\Master\{MasterComponen};

// get library of process
use Request;
use Exception;
use DB;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;

class SiteComponenController extends Controller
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
            $data = SiteComponen::orderBy('componen_code', 'asc')->where('deleted_at', null)->get();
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
    public function editStatus(Request $r)
    {
        // validation input
        $this->validate($r, [
            'id' => 'required',
            'componen_status' => 'required',
            'componen_order' => '',
            'updated_by' => 'required',
        ]);

        try {
            // Ubah nilai sebelum dikirim ke edit()
            $updateData = [
                'id' => $r->id,
                'componen_status' => $r->componen_status == 1 ? 0 : 1,
                'componen_order' => 0,
                'updated_by' => $r->updated_by,
            ];


            // Proses update
            if (!($sql = (new SiteComponen)->edit($updateData, $r->id))) {
                throw new Exception("Gagal Menyimpan Data");
            } else {
                $this->return = [
                    'status' => true,
                    'message' => 'Data berhasil diperbarui',
                    'data' => $sql->id,
                    'code' => 200
                ];
            }
        } catch (\Throwable $err) {
            $this->return = [
                'status' => false,
                'message' => $err->getMessage(),
                'code' => 401
            ];
        }

        return response()->json($this->return, $this->return['code']);
    }


    public function editSelected(Request $r)
    {
        try {
            $componenFix = SiteComponen::select('site_componen.componen_code', 'site_componen.componen_status', "site_componen.id")
            ->leftJoin('mst_componen as mc', 'mc.componen_code', '=', 'site_componen.componen_code')
            ->whereNotIn('mc.componen_tipe', ['pendapatan', 'potongan', 'tunjangan'])
            ->get();
            $data = json_decode($r->getContent(), true);

            if (!is_array($data)) {
                throw new Exception("Data yang dikirim harus berupa array.");
            }
            foreach ($componenFix as $componen) {
                if (!isset($componen->componen_status)) {
                    throw new Exception("Key 'componen_status' tidak ditemukan dalam salah satu elemen data.");
                }
            
                if (!isset($componen->id)) {
                    throw new Exception("Key 'id' tidak ditemukan dalam salah satu elemen data.");
                }
            
                if ($componen->componen_status == 0) {
                    $componen->componen_status = 1;
                }
            
                if (!(new SiteComponen)->edit($componen->toArray(), $componen->id)) {
                    throw new Exception("Gagal menyimpan data untuk ID: " . $componen->id);
                }
            }
            foreach ($data as $componen) {  
                if (!isset($componen['componen_status'])) {
                    throw new Exception("Key 'componen_status' tidak ditemukan dalam salah satu elemen data.");
                }

                if (!isset($componen['id'])) {
                    throw new Exception("Key 'id' tidak ditemukan dalam salah satu elemen data.");
                }

                if ($componen['componen_status'] == 0) {
                    $componen['componen_status'] = 1; 
                }

                if (!(new SiteComponen)->edit($componen, $componen['id'])) {
                    throw new Exception("Gagal menyimpan data untuk ID: " . $componen['id']);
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
    public function getByCustomer($customer)
    {
        try {
            // get data master special leave join users
            $data = SiteComponen::leftJoin('mst_componen', 'mst_componen.componen_code', '=', 'site_componen.componen_code')
            ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'site_componen.customer_code')
            ->select('mst_customer.customer_name', 'mst_componen.componen_name', 'mst_componen.componen_tipe', 'mst_componen.componen_input', 'mst_componen.tipe_input', 'site_componen.componen_status', 'site_componen.componen_order', 'site_componen.componen_code', 'site_componen.id')
            ->where('site_componen.customer_code', $customer)
            ->whereIn('mst_componen.componen_tipe', ['pendapatan', 'potongan', 'tunjangan', 'tunjangan_jabatan', 'tunjangan_khusus', 'tunjangan_tetap'])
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
    public function getByCustomerActive($customer)
    {
        try {
            // get data master special leave join users
            $data = SiteComponen::leftJoin('mst_componen', 'mst_componen.componen_code', '=', 'site_componen.componen_code')
            ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'site_componen.customer_code')
            ->select('mst_customer.customer_name', 'site_componen.customer_code', 'mst_componen.componen_name', 'mst_componen.componen_tipe', 'mst_componen.componen_input', 'mst_componen.tipe_input', 'site_componen.componen_status', 'site_componen.componen_code', 'site_componen.componen_order', 'site_componen.id')
            ->where('site_componen.customer_code', $customer)
            ->where('site_componen.componen_status', 1)
            ->whereNotNull('componen_order')
            ->whereIn('mst_componen.componen_tipe', ['pendapatan', 'potongan', 'gaji', 'tunjangan'])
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
    public function getComponenSlip($customer)
    {
        try {
            // get data master special leave join users
            $data = SiteComponen::leftJoin('mst_componen', 'mst_componen.componen_code', '=', 'site_componen.componen_code')
            ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'site_componen.customer_code')
            ->select('mst_customer.customer_name', 'mst_componen.componen_name', 'mst_componen.componen_tipe', 'mst_componen.componen_input', 'mst_componen.tipe_input')
            ->where('site_componen.customer_code', $customer)
            ->where('site_componen.componen_status', 1)
            ->whereNotNull('componen_order')
            ->whereIn('mst_componen.componen_tipe', ['pendapatan', 'potongan', 'gaji', 'lembur'])
            ->get();

            $firstRow = $data->first();
            $customerName = $firstRow ? $firstRow->customer_name : null;

            $data = $data->map(function ($item) {
                unset($item->customer_name);
                return $item;
            });
            if (count($data) > 0) {
                $this->return = array_merge((array)$this->return, [
                    'customer' => $customerName,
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
            $data = SiteComponen::find($id);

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
                'created_by'     => $r->created_by
            ];

            if (!($id = (new SiteComponen)->add($data))) {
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

    public function ExportExcel($urutanComponen, $namaPerusahaan)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');
        try {
            // worksheet 1
            $spreadSheet = new Spreadsheet();
            $spreadSheet->getActiveSheet()->getDefaultColumnDimension()->setWidth(20);
            $spreadSheet->getActiveSheet()->setCellValue('A1', 'Nama:');
            $spreadSheet->getActiveSheet()->setCellValue('A3', 'Nama Komponen');
            $spreadSheet->getActiveSheet()->setCellValue('B3', 'Urutan');

            $sheet_1 = $spreadSheet->getActiveSheet();
        $ccount = 4;
        foreach ($urutanComponen as $u) {
            $sheet_1->setCellValue('A' . $ccount, $u->componen_name);
            $sheet_1->setCellValue('B' . $ccount, $u->componen_order);
            $ccount++;
        }
        foreach ($namaPerusahaan as $n) {
            $sheet_1->setCellValue('B1', $n->customer_name);
            $ccount++;
        }
            // check folder is exists
            if (!File::isDirectory(base_path('public/excel'))) {
                // if not exists then create folder
                File::makeDirectory(base_path('public/excel'));
            }

            if (!File::isDirectory(base_path('public/excel/urutan_componen'))) {
                File::makeDirectory(base_path('public/excel/urutan_componen'));
            }

            $Excel_writer = new Xls($spreadSheet);
            $path = base_path('public/excel/urutan_componen/') . 'template_urutan_componen.xls';
            $Excel_writer->save($path);
            // exit();
        } catch (Exception $e) {
            return;
        }
    }

    public function exportData(Request $r)
    {
        $urutanComponen = SiteComponen::leftJoin('mst_componen', 'mst_componen.componen_code', '=', 'site_componen.componen_code')
            ->select('mst_componen.componen_name', 'site_componen.componen_order')
            ->where('site_componen.customer_code', $r->customer_code)
            ->where('site_componen.componen_status', 1)
            ->whereNotNull('componen_order')
            ->whereIn('mst_componen.componen_tipe', ['pendapatan', 'potongan'])
            ->get();

        $namaPerusahaan = SiteComponen::leftJoin('mst_customer as mc', 'mc.customer_code', '=', 'site_componen.customer_code')
        ->select('mc.customer_name')
        ->where('mc.customer_code', $r->customer_code)
        ->get();

        // export excel
        $this->ExportExcel($urutanComponen, $namaPerusahaan);
        // setup filename
        $this->return = array_merge((array)$this->return, [
            'data' => url('excel/urutan_componen/template_urutan_componen.xls')
        ]);

        return response()->json($this->return, $this->return['code']);
    }

    public function uploadComponenSite(Request $r)
    {
        unset($r['userAccess']);
        unset($r['appAccess']);
        unset($r['auth']);
        DB::beginTransaction();
        
        foreach ($r->post() as $key => $value) { 
            $newSiteComp = [     
                'customer_code' => $value['customer_code'],
                'componen_code' => $value['componen_code'],
                'componen_status' => 0,
                'componen_order' => $value['componen_tipe'] === 'gaji' ? 99 : 
                                    (in_array($value['componen_tipe'], ['pendapatan', 'potongan']) ? 0 : null),
                'created_by' => $value['created_by'],
            ];
            
            $id = (new SiteComponen)->add($newSiteComp);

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
            'componen_order' => 'required',
            'customer_code' => 'required'
        ]);

        try {
            // Ambil semua nilai componen_order yang sudah ada untuk customer_code terkait
            $validateOrder = SiteComponen::leftJoin('mst_componen as mc', 'mc.componen_code', '=', 'site_componen.componen_code')
                ->where('customer_code', $r->customer_code)
                ->select('site_componen.componen_order', 'mc.componen_tipe')
                ->get();

            // Cek apakah componen_order yang baru sudah ada dengan componen_tipe yang sama
            $exists = $validateOrder->contains(function ($item) use ($r) {
                return $item->componen_order == $r->componen_order && $item->componen_tipe == $r->componen_tipe;
            });

            if ($exists) {
                throw new Exception("Urutan tidak boleh sama dengan yang sudah ada untuk tipe yang sama");
            }

            // Jalankan edit jika validasi lolos
            if (!($sql = (new SiteComponen)->edit($r->all(), $r->id))) {
                throw new Exception("Gagal Menyimpan Data");
            } else {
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
        if (!($sql = (new SiteComponen)->del($r->id))) {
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

        $count = SiteComponen::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'COMP' . $kode;
        } else {
            return 'COMP' . $kode;
        }
    }
}
