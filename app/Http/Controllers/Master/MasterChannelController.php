<?php

namespace App\Http\Controllers\Master;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterChannel};

// get library of process
use Illuminate\Http\Request;;

use Exception;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;



class MasterChannelController extends Controller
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
            $data = MasterChannel::orderBy('id', 'asc')->get();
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
        // return $r;
        try {
            $id = (new MasterChannel)->add([
                'channel_code' => strtoupper($r->channel_code),
                'channel_name' => strtoupper($r->channel_name),
                'channel_status' => $r->channel_status,
                'created_by' => $r->created_by
            ]);
            if (!$id) {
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

    public function ubahStatus(Request $r)
    {
        try {
            if ($r->channel_status === 1) {
                $status = 0;
            } else {
                $status = 1;
            }
            
            $sql = MasterChannel::where('channel_code', $r->channel_code)->update([
                'channel_status' => $status,
                'updated_by' => (int)$r->updated_by
            ]);
            if (!$sql) {
                // if failed
                throw new Exception("Gagal Mengubah Data");
            } else {
                // if success
                $this->return = array_merge((array)$this->return, [
                    'status' => true,
                    'code' => 200,
                    'message' => 'Berhasil mengubah status',
                    'data' => [
                        'channel_code' => $r->channel_code,
                        'channel_status' => $status
                    ]
                ]);
            }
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
        if (!($sql = (new MasterChannel)->del($r->id))) {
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
}
