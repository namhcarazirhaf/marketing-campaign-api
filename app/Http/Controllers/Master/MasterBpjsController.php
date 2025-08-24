<?php

namespace App\Http\Controllers\Master;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterBpjs, MasterBpjsUmur};

// get library of process
use Illuminate\Http\Request;;
use Exception;
use DB;
use Carbon\Carbon;



class MasterBpjsController extends Controller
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
            $data = MasterBpjs::select('mst_bpjs.id', 'mst_bpjs.bpjs_code', 'mst_bpjs.bpjs_name', 'mst_bpjs.bpjs_jht',
            'mst_bpjs.bpjs_jkk','mst_bpjs.bpjs_jkm','mst_bpjs.bpjsk_persen','mst_bpjs.bpjsk_maks',
            'mst_bpjs.bpjsp_persen','mst_bpjs.bpjsp_maks','mst_bpjs.bpjs_tahun','mst_bpjs.bpjs_status',
            'mst_bpjs.bpjst_persen_karyawan','mst_bpjs.bpjsk_persen_karyawan', 'mst_bpjs.bpjsp_persen_karyawan', 'mst_umur_bpjs_pensiun.usia' )
            ->leftjoin('mst_umur_bpjs_pensiun', 'mst_umur_bpjs_pensiun.usia', '=', 'mst_umur_bpjs_pensiun.usia')
            ->where('mst_bpjs.deleted_at', null)
            ->where('mst_umur_bpjs_pensiun.usia_status', 1)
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
        public function showUmur()
        {
            try {
                // get data master customer join users
                $data = MasterBpjsUmur::orderBy('id', 'desc')->where('deleted_at', null)->get();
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
        public function showUmurActive()
        {
            try {
                // get data master customer join users
                $data = MasterBpjsUmur::select('mst_umur_bpjs_pensiun.usia')->where('deleted_at', null)->where('usia_status', 1)->first();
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
            $data = MasterBpjs::find($id);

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
            if (!($id = (new MasterBpjs)->add($r->all()))) {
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
    public function addUmur(Request $r)
    {
        try {
            if (!($id = (new MasterBpjsUmur)->add($r->all()))) {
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
            'id' => '',
            'bpjs_code' => '',
            'updated_by' => 'required',
        ]);

        try {
            if (!($sql = (new MasterBpjs)->edit($r->all(), $r->id))) {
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

    public function ubahStatus(Request $r)
    {
        try {
            // Cari data berdasarkan ID
            $data = MasterBpjsUmur::find($r->id);
            
            if (!$data) {
                throw new Exception("Data tidak ditemukan");
            }
            
            // Ubah usia_status menjadi 0
            $data->usia_status = 0;
            
            if (!$data->save()) {
                throw new Exception("Gagal menyimpan data");
            }
            
            // Jika sukses
            $this->return = array_merge((array)$this->return, [
                'status' => true,
                'message' => "Data berhasil diperbarui",
                'data' => $data
            ]);
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => $err->getMessage(),
                'code' => 401
            ]);
        }

        return response()->json($this->return, $this->return['code'] ?? 200);
    }
    public function ubahStatusNonAktif(Request $r)
    {
        try {
            // Cari data berdasarkan ID
            $data = MasterBpjsUmur::find($r->id);
            
            if (!$data) {
                throw new Exception("Data tidak ditemukan");
            }
            
            // Ubah usia_status menjadi 0
            $data->usia_status = 1;
            
            if (!$data->save()) {
                throw new Exception("Gagal menyimpan data");
            }
            
            // Jika sukses
            $this->return = array_merge((array)$this->return, [
                'status' => true,
                'message' => "Data berhasil diperbarui",
                'data' => $data
            ]);
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => $err->getMessage(),
                'code' => 401
            ]);
        }

        return response()->json($this->return, $this->return['code'] ?? 200);
    }


    public function delete(Request $r)
    {
        // proses soft delete
        if (!($sql = (new MasterBpjs)->del($r->id))) {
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

        $count = MasterBpjs::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'BPJS' . $kode;
        } else {
            return 'BPJS' . $kode;
        }
    }
}
