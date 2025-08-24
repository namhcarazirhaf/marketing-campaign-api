<?php

namespace App\Http\Controllers\Settings;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Settings\{Menu, Submenu};

// get library of process
use Illuminate\Http\Request;
use Exception;
use DB;

class RoleAccessController extends Controller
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
            // get all menu
            $menu = Menu::selectRaw('menu_code, menu_name, menu_component, menu_status')
                ->orderBy('menu_urutan', 'asc')
                ->get();

            foreach ($menu as $key => $value) {
                $submenu = Submenu::selectRaw('submenu_name, submenu_component, submenu_status')
                    ->where('menu_code', $value->menu_code)
                    ->orderBy('submenu_urutan', 'asc')
                    ->get();
                // foreach ($submenu as $k => $v)
                $data[] = [
                    'menu_code' => $value->menu_code,
                    'menu_name' => $value->menu_name,
                    'menu_component' => $value->menu_component,
                    'submenu' => $submenu
                ];
            }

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
            // get data master ump by id
            $data = Menu::find($id);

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
            // get data master ump by id
            $data = Menu::leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'mst_ump.customer_code')
                ->selectRaw('mst_customer.customer_name, mst_ump.nilai_ump, mst_ump. tahun')
                ->where('mst_ump.deleted_at', null)
                ->where('mst_ump.customer_code', $customer_code)
                ->orderBy('mst_ump.id', 'desc')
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
        // Validation code exists
        // if ((new Menu)->isExists($r)) {
        //     $this->return = array_merge((array)$this->return, [
        //         'status' => false,
        //         'message' => 'Kode atau nama telah terdaftar',
        //         'code' => 401
        //     ]);

        //     return response()->json($this->return, $this->return['code']);
        // }

        try {
            if (!($id = (new Menu)->add($r->all()))) {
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
            'id' => 'required',
            'ump_code' => 'required',
            'ump_name' => 'required',
            'ump_address' => 'required',
            'updated_by' => 'required',
        ]);

        try {
            if (!($sql = (new Menu)->edit($r->all(), $r->id))) {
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

    public function delete(Request $r)
    {
        // proses soft delete
        if (!($sql = (new Menu)->del($r->id))) {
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

        $count = Menu::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'MC' . $kode;
        } else {
            return 'MC' . $kode;
        }
    }
}
