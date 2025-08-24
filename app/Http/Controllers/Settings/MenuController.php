<?php

namespace App\Http\Controllers\Settings;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Settings\{Menu, Submenu, RoleAccess};
use App\Models\User\{User};
use App\Models\Master\{MasterRoles};

// get library of process
use Illuminate\Http\Request;
use Exception;
use DB;

class MenuController extends Controller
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

    public function show(Request $request)
    {
        try {
            $menuStatus = $request->route()[2]['menu_status'] ?? null;
            if ($menuStatus === 'all') {
                $menuStatus = null;
            }

            $query = Menu::selectRaw('id, menu_code, menu_name, menu_component, menu_status, menu_urutan')
                ->orderBy('menu_urutan', 'asc');

            if ($menuStatus !== null && $menuStatus !== '') {
                $query->where('menu_status', $menuStatus);
            }


            $menus = $query->get();

            $data = [];
            foreach ($menus as $menu) {
                $submenu = Submenu::selectRaw('id AS submenu_id, submenu_name, submenu_component, submenu_status')
                    ->where('menu_code', $menu->menu_code)
                    ->orderBy('submenu_urutan', 'asc')
                    ->get();

                $data[] = [
                    'menu_id' => $menu->id,
                    'menu_code' => $menu->menu_code,
                    'menu_name' => $menu->menu_name,
                    'menu_component' => $menu->menu_component,
                    'menu_status' => $menu->menu_status,
                    'menu_urutan' => $menu->menu_urutan,
                    'submenu' => $submenu
                ];
            }

            return response()->json([
                'message' => 'Data menu berhasil diambil',
                'data' => $data
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }



    public function getSubmenu()
    {
        try {
            // get all menu
            $data = Submenu::selectRaw('id, submenu_name, submenu_component, submenu_status')
                ->orderBy('submenu_urutan', 'asc')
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

    public function getByUsersId($id)
    {
        try {
            $data = [];
            $users = RoleAccess::selectRaw('role_access.mst_roles_id, mr.role_name, role_access.menu_access, role_access.submenu_access')
                ->leftJoin('mst_roles AS mr', 'mr.id', '=', 'mst_roles_id')
                ->leftJoin('user_roles AS ur', 'mr.id', '=', 'ur.mst_roles_id')
                ->leftJoin('users', 'ur.users_id', '=', 'users.id')
                ->where('users.id', $id)
                ->first();
            if (!empty($users)) {
                $listmenu = (!empty($users->menu_access) ? explode(',', $users->menu_access) : [0]);
                $listsubmenu = (!empty($users->submenu_access) ? explode(',', $users->submenu_access) : [0]);

                // return $listsubmenu;

                // get menu by users id
                $menu = Menu::selectRaw('id, menu_code, menu_name, menu_component, menu_status')
                    ->whereIn('id', $listmenu)
                    ->where('menu_status', 1)
                    ->orderBy('menu_urutan', 'asc')
                    ->get();

                foreach ($menu as $key => $value) {
                    $submenu = Submenu::selectRaw('id, submenu_name, submenu_component, submenu_status')
                        ->where('menu_code', $value->menu_code)
                        ->whereIn('id', $listsubmenu)
                        ->where('submenu_status', 1)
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
    //add menu
    public function add(Request $r)
    {
        try {
            $r['menu_name'] = strtoupper($r->menu_name);
            // $menuModel = new Menu;
            $id = (new Menu)->add($r->all());
            if (!$id) {
                throw new Exception("Gagal menyimpan data menu");
            }

            if ($r->has('submenu') && is_array($r->submenu) && count($r->submenu) > 0) {
                foreach ($r->submenu as $value) {
                    $data = [
                        'menu_code' => $r->menu_code,
                        'submenu_name' => strtoupper($value['submenuName']),
                        'submenu_component' => $value['submenuComponent'],
                        'submenu_status' => $value['submenuStatus'],
                        'submenu_urutan' => $value['submenuUrutan'] ?? 0, // ← default value
                        'created_by' => $r->created_by
                    ];

                    // $save = (new Submenu)->add($data);
                    $save = Submenu::insert($data);

                    if (!$save) {
                        throw new Exception("Gagal menyimpan salah satu submenu");
                    }
                }
            }

            $this->return = array_merge((array)$this->return, [
                'status' => true,
                'message' => 'Data berhasil disimpan',
                'data' => $id,
                'code' => 200
            ]);
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => $err->getMessage(),
                'data' => [],
                'code' => 401
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }


    public function edit(Request $r)
    {
        try {
            $r['menu_name'] = strtoupper($r->menu_name);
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

    public function editSubmenu(Request $r)
    {
        try {
            if (!($sql = (new Submenu)->edit($r->all(), $r->id))) {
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
            return 'M' . $kode;
        } else {
            return 'M' . $kode;
        }
    }

    public function changeStatus(Request $r)
    {
        // proses soft delete
        if (!($sql = (new Menu)->edit($r->all(), $r->id))) {
            // if failed
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Gagal mengubah data',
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

    public function changeStatusSubmenu(Request $r)
    {
        // proses soft delete
        if (!($sql = (new Submenu)->edit($r->all(), $r->id))) {
            // if failed
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Gagal mengubah data',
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
