<?php

namespace App\Http\Controllers\Master;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterCabang, MasterArea};
use App\Models\Transaction\{Profiles, AreaSalesSupervisor};

// get library of process
use Illuminate\Http\Request;;

use Exception;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;



class MasterCabangController extends Controller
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
            $data = MasterCabang::Join('mst_area as ma', 'ma.area_code', '=', 'mst_cabang.area_code')
            ->select(
                'mst_cabang.cabang_code',
                'ma.area_code',
                'ma.nama_area',
                DB::raw('UPPER(mst_cabang.cabang_name) as cabang_name'),
                'mst_cabang.cabang_status'
            )
            ->whereNull('mst_cabang.deleted_at')
            ->whereNull('ma.deleted_at')
            ->where('mst_cabang.cabang_status', 1)
            ->where('ma.area_status', 1)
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

    public function showUserSalesSupervisor(){
        try {
            // $ASMStatus = AreaSalesManager::where('asm_status', 1)->pluck('users_id');
            $data = Profiles::selectRaw('id, users_id, profile_name, nik')
                ->where('deleted_at', null)
                ->where('nik', 'like', 'MBS%')
                ->orderBy('id', 'asc')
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

    public function getCabangByArea($area)
    {
        try {
            // get data master customer join users
            $data = MasterCabang::Join('mst_area as ma', 'ma.area_code', '=', 'mst_cabang.area_code')
            ->select(
                'mst_cabang.id',
                'mst_cabang.cabang_code',
                'ma.area_code',
                'ma.nama_area',
                'mst_cabang.cabang_name',
                'mst_cabang.cabang_status'
            )
            ->whereNull('mst_cabang.deleted_at')
            ->whereNull('ma.deleted_at')
            // ->where('mst_cabang.cabang_status', 1)
            ->where('ma.area_status', 1)
            ->where('mst_cabang.area_code', $area)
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

    // public function getById($id)
    // {
    //     try {
    //         // get data master customer by id
    //         $data = MasterCabang::find($id);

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

    public function add(Request $r)
    {
        // return $r;
        try {
            $areaCode = MasterArea::where('nama_area', $r->nama_area)->value('area_code');
            $post = [
                'cabang_code' => $this->getCode(),
                'area_code' => $areaCode,
                'cabang_name' => $r->nama_cabang,
                'cabang_status' => 1,
                'created_by' => $r->created_by
            ];
            $id = (new MasterCabang)->add($post);
            if (!$id) {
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
            'cabang_code' => 'required|string',
            'area_code' => 'required|string',
            'cabang_name' => 'required|string',
            'cabang_status' => 'required|integer',
            'updated_by' => 'required|integer',
        ]);

        $this->return = [
            'status' => true,
            'message' => 'Data berhasil diupdate',
            'code' => 200,
        ];

        try {
            if (!($sql = (new MasterCabang)->edit($r->all(), $r->id))) {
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

    public function delete(Request $r)
    {
        // proses soft delete
        if (!($sql = (new MasterCabang)->del($r->id))) {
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
        $id = $r->input('id');
        $currentStatus = $r->input('cabang_status');

        if (!is_null($id) && in_array($currentStatus, [0, 1])) {
            try {
                $newStatus = $currentStatus == 1 ? 0 : 1;

                MasterCabang::where('id', $id)->update([
                    'cabang_status' => $newStatus,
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
    

    public function getCode()
    {
        $kode =  '001';

        $count = MasterCabang::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'MBC' . $kode;
        } else {
            return 'MBC' . $kode;
        }
    }

    public function addASS(Request $r)
    {
        unset($r['userAccess']);
        unset($r['appAccess']);
        unset($r['auth']);

        try {
            DB::beginTransaction();
            foreach ($r->post() as $key => $value) {
                $exist = AreaSalesSupervisor::whereNull('deleted_at')
                ->where('ass_status', 1)
                ->where('users_id', $value['area_sales_supervisor'])
                ->where('cabang_code', $value['cabang_code'])
                ->where('channel_code', $value['channel_code'])
                ->first();

                if (!$exist) {
                    $id = (new AreaSalesSupervisor)->add([
                        'cabang_code' => $value['cabang_code'],
                        'channel_code' => $value['channel_code'],
                        'users_id' => $value['area_sales_supervisor'],
                        'ass_status' => 1,
                        'created_by' => $value['created_by'],
                    ]);
                    if (!$id) {
                        throw new Exception("Gagal Menambahkan Data");
                    }
                }
            }
            $this->return = [
                'status' => true,
                'message' => 'Data berhasil diupdate',
                'code' => 200,
            ];
        DB::commit();
        } catch (\Throwable $err) {
            $this->return = [
                'status' => false,
                'message' => $err->getMessage(),
                'code' => 500,
            ];
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function showASS()
    {
        try {
            $rawData = AreaSalesSupervisor::join('mst_cabang as mc', 'mc.cabang_code', '=', 'area_sales_supervisor.cabang_code')
                ->join('mst_channel as channel', 'channel.channel_code', '=', 'area_sales_supervisor.channel_code')
                ->join('profiles as p', 'p.users_id', '=', 'area_sales_supervisor.users_id')
                ->select(
                    'area_sales_supervisor.ass_status',
                    'mc.cabang_name',
                    'channel.channel_code',
                    'p.profile_name'
                )
                ->whereNull('area_sales_supervisor.deleted_at')
                ->where('ass_status', 1)
                ->orderBy('area_sales_supervisor.users_id', 'asc')
                ->get();

            if ($rawData->count() == 0) {
                throw new \Exception("Data Kosong");
            }

            // Group by profile_name
            $grouped = $rawData->groupBy('profile_name')->map(function ($items, $profileName) {
                return [
                    'ass_status'   => 1,
                    'cabang_name'  => $items->pluck('cabang_name')->unique()->implode(', '),
                    'channel_code' => $items->pluck('channel_code')->unique()->implode(', '),
                    'profile_name' => $profileName
                ];
            })->values(); // reset index

            $this->return = [
                'status' => true,
                'message' => 'Berhasil',
                'data' => $grouped,
                'code' => 200
            ];

        } catch (\Throwable $err) {
            $this->return = [
                'status' => false,
                'message' => $err->getMessage(),
                'code' => 500
            ];
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function showByUser(Request $r)
    {   
        try {
            $uid = Profiles::where('profile_name', $r->nama)->value('users_id');
            $data = AreaSalesSupervisor::join('mst_cabang as mc', 'mc.cabang_code', '=', 'area_sales_supervisor.cabang_code')
            ->join('mst_channel as channel', 'channel.channel_code', '=', 'area_sales_supervisor.channel_code')
            ->join('profiles as p', 'p.users_id', '=', 'area_sales_supervisor.users_id')
            ->select(
                'area_sales_supervisor.id',
                'area_sales_supervisor.ass_status',
                'mc.cabang_name',
                'channel.channel_code',
                'p.profile_name'
            )
            ->whereNull('area_sales_supervisor.deleted_at')
            ->where('area_sales_supervisor.users_id', $uid)
            ->orderBy('area_sales_supervisor.ass_status', 'desc')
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

    public function ubahStatusS(Request $r)
    {
        $this->return = [
            'status' => true,
            'message' => 'Data berhasil diupdate',
            'code' => 200,
        ];

        try {
            if ($r->ass_status === 1) {
                $status = 0;
            } else {
                $status = 1;
            }

            $sql = AreaSalesSupervisor::where('id', $r->id)->update([
                'ass_status' => $status,
                'updated_by' => (int)$r->updated_by
            ]);
            
            if (!$sql) {
                // if failed
                throw new Exception("Gagal Menyimpan Data");
            } else {
                // if success
                $this->return = array_merge((array)$this->return, [
                    'data' => $sql
                ]);
            }

            $this->return['data'] = $sql;
        } catch (\Throwable $err) {
            $this->return = [
                'status' => false,
                'message' => $err->getMessage(),
                'code' => 500,
            ];
        }

        return response()->json($this->return, $this->return['code']);
    }

}
