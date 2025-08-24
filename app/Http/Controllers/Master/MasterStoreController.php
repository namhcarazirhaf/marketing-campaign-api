<?php

namespace App\Http\Controllers\Master;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterArea, MasterCabang, MasterChannel, MasterStore};

// get library of process
use Illuminate\Http\Request;;

use Exception;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;



class masterStoreController extends Controller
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
            $data = MasterStore::whereNull('deleted_at')
            ->selectRaw('
                id,
                channel_code,
                area_code,
                store_name,
                store_status
            ')
            ->distinct()
            ->get();
            if (count($data) > 0) {
                $dataStore = [];
                $tempStore = [];

                foreach ($data as $key => $value) {
                    $storeName = trim($value['store_name']);
                    $area = null;

                    if ($value['area_code'] !== null) {
                        $area = MasterArea::where('area_code', $value['area_code'])->value('nama_area');
                    }

                    // Kunci unik per nama toko
                    $storeKey = strtoupper($storeName);

                    if (!isset($tempStore[$storeKey])) {
                        $tempStore[$storeKey] = [
                            'id' => $value['id'], // ambil ID pertama (atau bisa disesuaikan)
                            'channel_code' => $value['channel_code'],
                            'area_codes' => [],
                            'store_name' => $storeName,
                            'store_status' => $value['store_status']
                        ];
                    }

                    if ($area) {
                        $tempStore[$storeKey]['area_codes'][] = $area;
                    }
                }

                // Gabungkan area_code ke dalam nama toko
                foreach ($tempStore as $store) {
                    if (count($store['area_codes']) > 0) {
                        $areaString = implode(', ', array_unique($store['area_codes']));
                        $store['store_name'] .= ' (' . $areaString . ')';
                        $store['area_code'] = $areaString;
                    } else {
                        $store['area_code'] = null;
                    }

                    $dataStore[] = $store;
                }

                $this->return = array_merge((array)$this->return, [
                    'data' => $dataStore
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

    public function showChannelList()
    {
        try {
            // get data master customer join users
            $data = MasterChannel::whereNull('deleted_at')
            ->selectRaw('
                channel_code,
                channel_name
            ')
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

    public function showCabangLMT()
    {
        try {
            // get data master customer join users
            $data = MasterArea::whereNull('deleted_at')
            ->selectRaw('
                area_code,
                nama_area
            ')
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

    public function add(Request $r)
    {
        try {
            $exist = MasterStore::where('channel_code', $r->channel_code)
            ->where('store_name', strtoupper($r->store_name))
            ->whereNull('deleted_at')
            ->first();

            if (!$exist) {
                $areaCode = $r->area_code;
                if (!$areaCode) {
                   $areaCode = [
                    'null'
                   ];
                }
                
                foreach ($areaCode as $key => $value) {
                    if ($value === 'null') {
                        $kodeArea = null;
                    } else {
                        $kodeArea = $value;
                    }
                    $id = (new MasterStore)->add([
                        'channel_code' => $r->channel_code,
                        'area_code' => $kodeArea,
                        'store_name' => strtoupper($r->store_name),
                        'store_status' => $r->store_status,
                        'created_by' => $r->created_by
                    ]);
                    if (!$id) {
                        throw new Exception("Gagal Menambahkan Data"); 
                    } else {
                        $this->return = array_merge((array)$this->return, [
                            'status' => true,
                            'message' => 'Berhasil Menambahkan Data',
                            'data' => $id,
                            'code' => 200
                        ]);
                    }
                }
            } else {
                throw new Exception("Store '$exist->store_name' Sudah ada, Periksa Kembali Data Anda!");
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'    => false,
                'message'   => $err->getMessage(),
                'code'      => 401
            ]);
        }
        return response()->json($this->return, $this->return['code']);
    }

    public function ubahStatus(Request $r)
    {
        try {
            if ((int)$r->store_status === 1) {
                $status = 0;
            } else {
                $status = 1;
            }
            $update = MasterStore::where('id', $r->id)->update([
                'store_status' => $status,
                'updated_by' => $r->updated_by
            ]);
            if (!$update) {
                throw new Exception("Gagal Mengubah Data");
            } else {
                $this->return = array_merge((array)$this->return, [
                    'status' => true,
                    'message' => 'Berhasil Mengubah Data',
                    'data' => $update,
                    'code' => 200
                ]);
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'    => false,
                'message'   => $err->getMessage(),
                'code'      => 401
            ]);
        }
        return response()->json($this->return, $this->return['code']);
    }
}
