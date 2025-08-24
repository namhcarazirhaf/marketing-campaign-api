<?php

namespace App\Http\Controllers\Master;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterRoles};
use App\Models\Settings\{RoleAccess, Menu, Submenu};
// get library of process
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Exception;
use DB;


class MasterRolesController extends Controller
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
            // get data master role join users
            // $data = MasterRoles::where('deleted_at', null)->orderBy('role_code', 'asc')->get();
            $data = MasterRoles::selectRaw('mst_roles.*, role_access.menu_access, role_access.submenu_access, role_access.id AS role_access_id')
                ->leftJoin('role_access', 'role_access.mst_roles_id', '=', 'mst_roles.id')
                ->where('mst_roles.deleted_at', null)
                ->where('role_access.deleted_at', null)
                ->orderBy('role_name', 'asc')
                ->get();
            foreach ($data as $key => $value) {
                $menuValue = [];
                $expMenu = explode(',', $value['menu_access']);
                foreach ($expMenu as $k => $v) {
                    if ($v != null) {
                        $getMenuList = Menu::selectRaw('id, menu_name')->where('id', $v)->first();
                        $menuValue[] = [
                            'label' => $getMenuList->menu_name,
                            'code' => $getMenuList->id
                        ];
                    }
                }
                $value['menu_access'] = $menuValue;

                $submenuValue = [];
                $expMenu = explode(',', $value['submenu_access']);
                foreach ($expMenu as $k => $v) {
                    if ($v != null) {
                        $getSubmenuList = Submenu::selectRaw('id, submenu_name')->where('id', $v)->first();
                        $submenuValue[] = [
                            'label' => $getSubmenuList->submenu_name,
                            'code' => $getSubmenuList->id
                        ];
                    }
                }
                $value['submenu_access'] = $submenuValue;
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
            // get data master role by id
            $data = MasterRoles::find($id);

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
            // VALIDASI MANUAL
            $validator = Validator::make($r->all(), [
                'role_code' => 'required|string',
                'role_name' => 'required|string',
                'role_description' => 'nullable|string',
                'created_by' => 'required',
                'menu_access' => 'required|array',
                'submenu_access' => 'nullable|array',
            ]);

            if ($validator->fails()) {
                throw new \Exception($validator->errors()->first());
            }

            // Simpan data master role
            $masterRoles = [
                'role_code' => $r->role_code,
                'role_name' => $r->role_name,
                'role_description' => $r->role_description,
                'created_by' => $r->created_by
            ];

            $id = (new MasterRoles)->add($masterRoles);
            if (!$id) {
                throw new \Exception("Gagal Menyimpan Data Role");
            }

            // Proses menu_access
            $idMenu = [];
            if (is_array($r->menu_access)) {
                foreach ($r->menu_access as $value) {
                    if (isset($value['code'])) {
                        $idMenu[] = $value['code'];
                    }
                }
            }

            // Proses submenu_access
            $idSubmenu = [];
            if (is_array($r->submenu_access)) {
                foreach ($r->submenu_access as $value) {
                    if (isset($value['code'])) {
                        $idSubmenu[] = $value['code'];
                    }
                }
            }

            $implodeMenu = implode(',', $idMenu);
            $implodeSubmenu = implode(',', $idSubmenu);

            $r->merge([
                'menu_access' => $implodeMenu,
                'submenu_access' => $implodeSubmenu,
                'mst_roles_id' => $id
            ]);

            $saveRoleAccess = (new RoleAccess)->add($r->all());
            if (!$saveRoleAccess) {
                throw new \Exception("Role Akses Gagal Tersimpan");
            }

            $this->return = [
                'status' => true,
                'message' => 'Data berhasil disimpan',
                'data' => $saveRoleAccess,
                'code' => 200
            ];
        } catch (\Throwable $err) {
            $this->return = [
                'status' => false,
                'message' => $err->getMessage(),
                'data' => [],
                'code' => 401
            ];
        }

        return response()->json($this->return, $this->return['code']);
    }



    public function edit(Request $r)
    {
        // try {
        $masterRoles = [
            'role_code' => $r->role_code,
            'role_name' => strtoupper($r->role_name), // UPPERCASE
            'role_description' => strtoupper($r->role_description), // UPPERCASE
            'updated_by' => $r->updated_by
        ];
        if (!($sql = (new MasterRoles)->edit($masterRoles, $r->id))) {
            // if failed
            throw new Exception("Gagal Menyimpan Data");
        } else {
            // if success
            $idMenu = [];
            $idSubmenu = [];

            // handle menu access
            foreach ($r->menu_access as $key => $value) {
                $idMenu[] = $value['code'];
            }
            // if id menu more than 0
            if (count($idMenu) > 0) {
                $implodeMenu = implode(',', $idMenu);
                $r['menu_access'] = $implodeMenu;
            } else {
                $r['menu_access'] = null;
            }

            // handle submenu access
            foreach ($r->submenu_access as $key => $value) {
                $idSubmenu[] = $value['code'];
            }
            // if id submenu more than 0
            if (count($idSubmenu) > 0) {
                $implodeSubmenu = implode(',', $idSubmenu);
                $r['submenu_access'] = $implodeSubmenu;
            } else {
                $r['submenu_access'] = null;
            }

            // add parameter id to role access
            $r->request->add(['mst_roles_id' => $r->id]);

            $updateRoleAccess = (new RoleAccess)->edit($r->all(), $r->role_access_id);

            if ($updateRoleAccess) {
                $this->return = array_merge((array)$this->return, [
                    'data' => $sql->id
                ]);
            } else {
                // if not updated
                throw new Exception("Role akses gagal diupdate");
            }
        }
        // } catch (\Throwable $err) {
        //     $this->return = array_merge((array)$this->return, [
        //         'status' => false,
        //         'message' => $err->getMessage(),
        //         'code' => 401
        //     ]);
        // }


        return response()->json($this->return, $this->return['code']);
    }

    public function delete(Request $r)
    {
        // proses soft delete
        if (!($sql = (new MasterRoles)->del($r->id))) {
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

        $count = MasterRoles::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'MRA' . $kode;
        } else {
            return 'MRA' . $kode;
        }
    }
}
