<?php

namespace App\Http\Controllers\Master;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterArea, MasterCabang};
use App\Models\Transaction\{AreaSalesManager, Profiles};

// get library of process
use Illuminate\Http\Request;;

use Exception;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;



class MasterAreaController extends Controller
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
            $data = MasterArea::LeftJoin('area_sales_manager as asm', 'asm.area_code', '=', 'mst_area.area_code')
                ->leftJoin('profiles as p', 'p.users_id', '=', 'asm.users_id')
                ->select('mst_area.id', 'mst_area.area_code', 'mst_area.nama_area', 'mst_area.area_status', 'p.profile_name', 'asm.asm_status')
                ->orderBy('area_code', 'asc')
                ->where('mst_area.deleted_at', null)
                ->get();

            if (count($data) > 0) {
                $dataArea = [];
                    foreach ($data as $area) {
                        $countCabang = MasterCabang::where('area_code', $area['area_code'])
                        ->whereNull('deleted_at')
                        ->where('cabang_status', 1)
                        ->count('id');

                        $dataArea [] = [
                            'id' => $area['id'],
                            'area_code' => $area['area_code'],
                            'nama_area' => $area['nama_area'],
                            'area_status' => $area['area_status'],
                            'profile_name' => $area['profile_name'],
                            'asm_status' => $area['asm_status'],
                            'count_cabanng' => $countCabang
                        ];
                    }
                $this->return = array_merge((array)$this->return, [
                    'data' => $dataArea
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

    public function showUserSalesManager(){
        try {
            $ASMStatus = AreaSalesManager::where('asm_status', 1)->pluck('users_id');
            $data = Profiles::selectRaw('id, users_id, profile_name, nik')->orderBy('id', 'desc')->where('deleted_at', null)->where('nik', 'like', 'MBM%')->whereNotIn('users_id', $ASMStatus)->get();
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
            if (!($id = (new MasterArea)->add($r->all()))) {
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
    public function addASM(Request $r)
    {
        try {
            $area_code = MasterArea::where('nama_area', $r->area_code)->value('area_code');
            $newASM = [
                'area_code' => $area_code,
                'asm_code' => $this->getASMCode(),
                'users_id' => $r->users_id,
                'asm_status' => 1,
                'created_by' => $r->created_by
            ];
            // return $id;
            if (!($id = (new AreaSalesManager)->add($newASM))) {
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
    public function deleteASM(Request $r)
    {
        try {
            $area_code = MasterArea::where('nama_area', $r->area_code)->value('area_code');
            $id = AreaSalesManager::where('area_code', $area_code)->where();
            $newASM = [
                'area_code' => $area_code,
                'asm_code' => $this->getASMCode(),
                'users_id' => $r->users_id,
                'asm_status' => 1,
                'created_by' => $r->created_by
            ];
            // return $id;
            if (!($id = (new AreaSalesManager)->add($newASM))) {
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
        $this->validate($r, [
            'id' => 'required|integer',
            'area_code' => 'required|string',
            'asm_code' => 'required|string',
            'users_id' => 'required|integer',
            'asm_status' => 'required|integer',
            'updated_by' => 'required|integer',
        ]);

        $this->return = [
            'status' => true,
            'message' => 'Data berhasil diupdate',
            'code' => 200,
        ];

        try {
            if (!($sql = (new AreaSalesManager)->edit($r->all(), $r->id))) {
                // if failed
                throw new Exception("Gagal Menyimpan Data");
            } else {
                // if success
                $this->return = array_merge((array)$this->return, [
                    'data' => $sql->id
                ]);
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

    public function changeStatus(Request $r)
    
    {
        $id = $r->input('id');
        $currentStatus = $r->input('area_status');

        if (!is_null($id) && in_array($currentStatus, [0, 1])) {
            try {
                $newStatus = $currentStatus == 1 ? 0 : 1;

                MasterArea::where('id', $id)->update([
                    'area_status' => $newStatus,
                    'updated_at' => Carbon::now()
                ]);

                $message = $newStatus == 1
                    ? 'Data berhasil diaktifkan'
                    : 'Data berhasil dinonaktifkan';  

                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'new_status' => $newStatus
                ]);
            } catch (\Exception $e) {
                \Log::error(json_encode($e));
                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan saat memperbarui data.'
                ], 500);
            }
        }

        return response()->json([
            'success' => false,
            'message' => 'ID atau status area tidak valid.'
        ], 400);
    }

    public function delete(Request $r)
    {
        // proses soft delete
        if (!($sql = (new MasterArea)->del($r->id))) {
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

        $count = MasterArea::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'MBA' . $kode;
        } else {
            return 'MBA' . $kode;
        }
    }
    public function getASMCode()
    {
        $kode =  '001';

        $count = AreaSalesManager::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'ASM' . $kode;
        } else {
            return 'ASM' . $kode;
        }
    }
}
