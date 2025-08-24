<?php

namespace App\Http\Controllers\Settings;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\User\{User, UserRoles, AccessToken};
use App\Models\Transaction\{Placement, Profiles, PlacementDepartemen, DataRekening, GajiPokok};
use App\Models\Master\{MasterCustomer, MasterBank, MasterDepartemen, MasterRoles, MasterPTKP};

// get library of process
use Illuminate\Http\Request;
use Mail;
use Exception;
use Illuminate\Support\Facades\{DB, Crypt};
use Carbon\Carbon;


use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class UserController extends Controller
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
            // get data users
            $data = User::leftjoin('user_roles', 'user_roles.users_id', '=', 'users.id')
                ->leftjoin('data_rekening', 'data_rekening.users_id', '=', 'users.id')
                ->leftjoin('mst_roles', 'mst_roles.id', '=', 'user_roles.mst_roles_id')
                ->leftjoin('placement', 'placement.users_id', '=', 'users.id')
                ->leftjoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
                ->leftjoin('profiles', 'profiles.users_id', '=', 'users.id')
                ->leftjoin('placement_departemen AS pd', 'pd.users_id', '=', 'users.id')
                ->leftjoin('mst_departemen', 'mst_departemen.departemen_code', '=', 'pd.departemen_code')
                ->select('users.id', 'mst_roles.role_name', 'users.email', 'users.status', 'users.username', 'mst_customer.customer_name', 'mst_customer.customer_code', 'profiles.profile_name', 'profiles.profile_gender', 'profiles.nik', 'profiles.profile_address', 'profiles.profile_phone', 'profiles.mariage_status', 'profiles.no_npwp', 'profiles.no_bpjs', 'profiles.joindate', 'mst_departemen.departemen_name', 'mst_departemen.departemen_code', 'user_roles.mst_roles_id', 'profiles.birthplace', 'profiles.birthdate', 'profiles.identity_number', 'data_rekening.bi_code', 'data_rekening.account_name', 'data_rekening.no_rekening', 'data_rekening.bank_name')
                ->where('users.deleted_at', null)
                ->orderBy('users.id', 'desc')
                ->get();
            //     ->toSql();
            // return $data;

            foreach ($data as $key => $value) {
                $value['absence_attachment'] = url('documents/' . $value['absence_attachment']);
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

    public function getByUserFullname($users_id)
    {
        try {
            // get data users
            $data = User::leftjoin('user_roles', 'user_roles.users_id', '=', 'users.id')
                ->leftjoin('data_rekening', 'data_rekening.users_id', '=', 'users.id')
                ->leftjoin('mst_roles', 'mst_roles.id', '=', 'user_roles.mst_roles_id')
                ->leftjoin('placement', 'placement.users_id', '=', 'users.id')
                ->leftjoin('placement_departemen AS pd', 'pd.users_id', '=', 'users.id')
                ->leftjoin('mst_departemen', 'mst_departemen.departemen_code', '=', 'pd.departemen_code')
                ->leftjoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
                ->leftjoin('profiles', 'profiles.users_id', '=', 'users.id')
                ->select(
                    'users.id',
                    'mst_roles.role_name',
                    'users.email',
                    'users.status',
                    'users.username',
                    'mst_customer.customer_name',
                    'mst_departemen.departemen_name',
                    'profiles.profile_name',
                    // DB::raw("SPLIT_PART(profiles.profile_name, ' ', 1) AS profile_name"), // Perbaikan di sini
                    'profiles.profile_gender',
                    'profiles.nik',
                    'profiles.profile_address',
                    'profiles.profile_phone',
                    'profiles.profile_phone2',
                    'profiles.remaining_leave',
                    'profiles.cuti_besar',
                    'profiles.mariage_status',
                    'profiles.no_npwp', 
                    'profiles.no_bpjsk',
                    'profiles.joindate',
                    'data_rekening.bi_code',
                    'data_rekening.account_name',
                    'data_rekening.no_rekening'
                )
                ->where('users.id', $users_id)
                ->whereNull('users.deleted_at')
                ->orderBy('users.id', 'desc')
                ->first();

            if ($data) {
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
    public function getByUserId($users_id)
    {
        try {
            // get data users
            $data = User::leftjoin('user_roles', 'user_roles.users_id', '=', 'users.id')
                ->leftjoin('data_rekening', 'data_rekening.users_id', '=', 'users.id')
                ->leftjoin('mst_roles', 'mst_roles.id', '=', 'user_roles.mst_roles_id')
                ->leftjoin('placement', 'placement.users_id', '=', 'users.id')
                ->leftjoin('placement_departemen AS pd', 'pd.users_id', '=', 'users.id')
                ->leftjoin('mst_departemen', 'mst_departemen.departemen_code', '=', 'pd.departemen_code')
                ->leftjoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
                ->leftjoin('profiles', 'profiles.users_id', '=', 'users.id')
                ->select(
                    'users.id',
                    'mst_roles.role_name',
                    'users.email',
                    'users.status',
                    'users.username',
                    'mst_customer.customer_name',
                    'mst_departemen.departemen_name',
                    DB::raw("SPLIT_PART(profiles.profile_name, ' ', 1) AS profile_name"), // Perbaikan di sini
                    'profiles.profile_gender',
                    'profiles.nik',
                    'profiles.profile_address',
                    'profiles.profile_phone',
                    'profiles.profile_phone2',
                    'profiles.remaining_leave',
                    'profiles.cuti_besar',
                    'profiles.mariage_status',
                    'profiles.no_npwp',
                    'profiles.no_bpjsk',
                    'profiles.joindate',
                    'data_rekening.bi_code',
                    'data_rekening.account_name',
                    'data_rekening.no_rekening'
                )
                ->where('users.id', $users_id)
                ->whereNull('users.deleted_at')
                ->orderBy('users.id', 'desc')
                ->first();

            if ($data) {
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

    public function getKFTDid($users_id)
    {
        try {
            // get data users
            $data = User::leftjoin('user_roles', 'user_roles.users_id', '=', 'users.id')
                ->leftjoin('data_rekening', 'data_rekening.users_id', '=', 'users.id')
                ->leftjoin('mst_roles', 'mst_roles.id', '=', 'user_roles.mst_roles_id')
                ->leftjoin('placement', 'placement.users_id', '=', 'users.id')
                ->leftjoin('placement_departemen AS pd', 'pd.users_id', '=', 'users.id')
                ->leftjoin('mst_departemen', 'mst_departemen.departemen_code', '=', 'pd.departemen_code')
                ->leftjoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
                ->leftjoin('profiles', 'profiles.users_id', '=', 'users.id')
                ->select(
                    'users.id',
                    'mst_roles.role_name',
                    'users.email',
                    'users.status',
                    'users.username',
                    'mst_customer.customer_name',
                    'mst_departemen.departemen_name',
                    DB::raw("SPLIT_PART(profiles.profile_name, ' ', 1) AS profile_name"), // Perbaikan di sini
                    'profiles.profile_gender',
                    'profiles.nik',
                    'profiles.profile_address',
                    'profiles.profile_phone',
                    'profiles.profile_phone2',
                    'profiles.remaining_leave',
                    'profiles.cuti_besar',
                    'profiles.mariage_status',
                    'profiles.no_npwp',
                    'profiles.no_bpjsk',
                    'profiles.joindate',
                    'data_rekening.bi_code',
                    'data_rekening.account_name',
                    'data_rekening.no_rekening'
                )
                ->where('users.id', $users_id)
                ->where('mst_customer.visit_status', 1)
                ->whereNull('users.deleted_at')
                ->orderBy('users.id', 'desc')
                ->first();

            if ($data) {
                $this->return = array_merge((array)$this->return, [
                    'data' => $data
                ]);
            } else {
                throw new Exception("Data Kosong");
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'    => false,
                'message'   => 'Bukan Karyawan KFTD Co-Marketing',
                'code'      => 200
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function getSlipByUserId($users_id)
    {
        try {
            // get data users
            $data = User::leftjoin('placement', 'placement.users_id', '=', 'users.id')
                ->leftjoin('placement_departemen AS pd', 'pd.users_id', '=', 'users.id')
                ->leftjoin('mst_departemen', 'mst_departemen.departemen_code', '=', 'pd.departemen_code')
                ->leftjoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
                ->leftjoin('profiles', 'profiles.users_id', '=', 'users.id')
                ->leftjoin('gaji_pokok', 'gaji_pokok.users_id', '=', 'users.id')
                ->select('users.id', 'users.status', 'users.username', 'mst_customer.customer_name', 'gaji_pokok.gapok_nilai', 'mst_customer.customer_placement', 'mst_departemen.departemen_name', 'profiles.profile_name', 'profiles.nik')
                ->where('users.id', $users_id)
                ->where('users.deleted_at', null)
                ->orderBy('users.id', 'desc')
                ->first();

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

    public function getCategoryPtkp($users_id)
    {
        try {
            // get data users
            $data = User::leftjoin('profiles', 'profiles.users_id', '=', 'users.id')
                ->leftjoin('mst_ptkp', 'mst_ptkp.mariage_status', '=', 'profiles.mariage_status')
                ->select('users.id', 'users.status', 'profiles.profile_name', 'profiles.mariage_status', 'mst_ptkp.kode_ptkp')
                ->where('users.id', $users_id)
                ->where('users.deleted_at', null)
                ->orderBy('users.id', 'desc')
                ->first();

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

    public function getBy(Request $request, $customer_code)
    {
        try {
            if (!$request->has('status')) {
                $request->status = 1;
            }
            // get data users
            $data = (new User)->getBy($customer_code);

            foreach ($data as $key => $value) {
                $value['absence_attachment'] = url('documents/' . $value['absence_attachment']);
            }

            $count['total_user'] = count($data);
            $count['total_aktif'] = (new User)->getActiveUserByCustomer($customer_code);
            $count['total_nonaktif'] = (new User)->getNonActiveUserByCustomer($customer_code);

            if (count($data) > 0) {
                $this->return = array_merge((array)$this->return, [
                    'data' => $data,
                    'count' => $count,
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
        DB::beginTransaction();

        // Validation email exists
        if ((new User)->isExists($r)) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Email atau username telah terdaftar',
                'code' => 401
            ]);

            return response()->json($this->return, $this->return['code']);
        }

        // Append new request parameter
        $token = md5($this->curTimestamp);
        $r->request->add([
            'pwd_hash' => Crypt::encrypt(substr($token, 0, 8)),
            'verified_token' => md5($token)
        ]);

        // Save user data
        $id = (new User)->add([
            'email' => $r->email,
            'username' => $r->username,
            'pwd_hash' => $r->pwd_hash,
            'verified_token' => $r->verified_token,
            'created_by' => $r->created_by,
            'device_id' => '',
            'status' => 0,
        ]);

        if (!$id) {
            DB::rollback();
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Gagal Menambahkan Pengguna',
                'code' => 401
            ]);
        } else {
            // Insert to gaji_pokok table
            $gapokData = [
                'users_id' => $id,
                'customer_code' => $r->customer_code,
                'gapok_nilai' => $r->gapok_nilai,
                'tunjangan_jabatan' => ($r->filled('tunjangan_jabatan') && is_numeric($r->tunjangan_jabatan)) ? $r->tunjangan_jabatan : 0.00,
                'tunjangan_khusus' => ($r->filled('tunjangan_khusus') && is_numeric($r->tunjangan_khusus)) ? $r->tunjangan_khusus : 0.00,
                'tunjangan_tetap' => ($r->filled('tunjangan_tetap') && is_numeric($r->tunjangan_tetap)) ? $r->tunjangan_tetap : 0.00,
                'gapok_tahun' => Carbon::now()->year, // current year
                'gapok_bulan' => null, // nullable
                'gapok_status' => 1, // assuming status active
                'created_by' => $r->created_by
            ];

            // Insert gapok data into the gaji_pokok table
            (new GajiPokok)->add($gapokData);

            // Check profile post
            if ($r->has('nik')) {
                $profile = [
                    'users_id' => $id,
                    'nik' => $r->nik,
                    'profile_name' => strtoupper($r->profile_name),
                    'profile_gender' => strtoupper($r->profile_gender),
                    'profile_address' => ($r->profile_address != '' ? strtoupper($r->profile_address) : '-'),
                    'profile_phone' => ($r->profile_phone != '' ? strtoupper($r->profile_phone) : '-'),
                    'profile_phone2' => '',
                    'remaining_leave' => 0,
                    'identity_number' => $r->identity_number,
                    'birthplace' => strtoupper($r->birthplace),
                    'birthdate' => $r->birthdate,
                    'mariage_status' => $r->mariage_status,
                    'no_npwp' => $r->no_npwp,
                    'no_bpjsk' => $r->no_bpjs,
                    'joindate' => $r->joindate,
                    'end_date' => $r->end_date,
                    'created_by' => $r->created_by
                ];
                $save = (new Profiles)->add($profile);
            }

            // Check customer post
            if ($r->has('customer_code')) {
                $customer = [
                    'users_id' => $id,
                    'customer_code' => $r->customer_code,
                    'created_by' => $r->created_by
                ];
                $save = (new Placement)->add($customer);
            }

            // Check placement departemen code
            if ($r->has('departemen_code')) {
                $placement_departemen = [
                    'users_id' => $id,
                    'departemen_code' => $r->departemen_code,
                    'created_by' => $r->created_by
                ];
                $save = (new PlacementDepartemen)->add($placement_departemen);
            }

            // Check role access post
            if ($r->has('mst_roles_id')) {
                $userRole = [
                    'users_id' => $id,
                    'mst_roles_id' => $r->mst_roles_id,
                    'created_by' => $r->created_by
                ];
                $save = (new UserRoles)->add($userRole);
            }

            if ($r->has('bi_code')) {
                $dataRekening = [
                    'users_id' => $id,
                    'bi_code' => $r->bi_code,
                    'no_rekening' => $r->no_rekening,
                    'account_name' => $r->account_name,
                    'rek_status' => 1,
                    'created_by' => $r->created_by
                ];
                $save = (new DataRekening)->add($dataRekening);
            }

            DB::commit();
            $this->return = array_merge((array)$this->return, [
                'data' => $id
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function edit(Request $r)
    {
        // Validation email exists
        if (!(new User)->isExists($r)) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Email Pengguna tidak terdaftar',
                'code' => 401
            ]);

            return response()->json($this->return, $this->return['code']);
        }

        // check apakah password diubah atau tidak
        if ($r->has('password') && $r->password != null) {
            $r->request->add([
                'pwd_hash' => Crypt::encrypt(substr($r->password, 0, 8))
            ]);
        }

        // check profile post
        $profilesCheck = null;
        if ($r->has('nik')) {
            // check profile exists
            $profilesCheck = Profiles::where('users_id', $r->id)->first();
            if (count($profilesCheck) > 0) {
                // if exists
                $profile = array(
                    'nik' => $r->nik,
                    'profile_name' => strtoupper($r->profile_name),
                    'profile_gender' => strtoupper($r->profile_gender),
                    'profile_address' => strtoupper($r->profile_address),
                    'profile_phone' => $r->profile_phone,
                    // 'profile_phone2' => $r->profile_phone2,
                    'identity_number' => ($r->has('identity_number') ? $r->identity_number : $profilesCheck->identity_number),
                    'birthplace' => ($r->has('birthplace') ? strtoupper($r->birthplace) : $profilesCheck->birthplace),
                    'birthdate' => ($r->has('birthdate') ? $r->birthdate : $profilesCheck->birthdate),
                    'remaining_leave' => ($r->has('remaining_leave') ? $r->remaining_leave : $profilesCheck->remaining_leave),
                    'updated_by' => $r->updated_by,
                    'updated_at' => date("Y-m-d H:i:s"),
                );
                if (!($update = (new Profiles)->edit($profile, $profilesCheck->id))) {
                    $this->return = array_merge((array)$this->return, [
                        'status' => false,
                        'message' => 'Gagal merubah profile',
                        'code' => 400
                    ]);
                }
            } else {
                // if not exists
                $profile = array(
                    'users_id' => $r->id,
                    'nik' => $r->nik,
                    'identity_number' => ($r->has('identity_number') ? $r->identity_number : null),
                    'profile_name' => strtoupper($r->profile_name),
                    'profile_gender' => strtoupper($r->profile_gender),
                    'profile_address' => strtoupper($r->profile_address),
                    'profile_phone' => $r->profile_phone,
                    'profile_phone2' => '',
                    'birthplace' => ($r->has('birthplace') ? strtoupper($r->birthplace) : null),
                    'birthdate' => ($r->has('birthdate') ? $r->birthdate : null),
                    'created_by' => $r->created_by,
                    'remaining_leave' => ($r->has('remaining_leave') ? $r->remaining_leave : 0),
                );
                if (!($insert = (new Profiles)->add($profile))) {
                    $this->return = array_merge((array)$this->return, [
                        'status' => false,
                        'message' => 'Gagal menambah data profile',
                        'code' => 400
                    ]);
                }
            }
        }

        // check placement post
        $placementsCheck = null;
        if ($r->has('customer_code')) {
            // check placement exists
            $placementsCheck = Placement::where('users_id', $r->id)->first();
            if (count($placementsCheck) > 0) {
                // if exists
                $placement = array(
                    'customer_code' => $r->customer_code,
                    'updated_by' => $r->updated_by,
                    'updated_at' => date("Y-m-d H:i:s"),
                );
                if (!($update = (new Placement)->edit($placement, $placementsCheck->id))) {
                    $this->return = array_merge((array)$this->return, [
                        'status' => false,
                        'message' => 'Gagal merubah penempatan perusahaan',
                        'code' => 400
                    ]);
                }
            } else {
                // if not exists
                $placement = array(
                    'users_id' => $r->id,
                    'customer_code' => $r->customer_code,
                    'created_by' => $r->created_by,
                    'created_at' => date("Y-m-d H:i:s"),
                    'updated_at' => date("Y-m-d H:i:s"),
                );
                if (!($insert = (new Placement)->add($placement))) {
                    $this->return = array_merge((array)$this->return, [
                        'status' => false,
                        'message' => 'Gagal menambah penempatan perusahaan',
                        'code' => 400
                    ]);
                }
            }
        }

        // check placement departemen post
        $placementDepartemensCheck = null;
        if ($r->has('departemen_code')) {
            // check placement departemen exists
            $placementDepartemensCheck = PlacementDepartemen::where('users_id', $r->id)->first();
            if (count($placementDepartemensCheck) > 0) {
                // if exists
                $placementDepartemen = array(
                    'departemen_code' => $r->departemen_code,
                    'updated_by' => $r->updated_by,
                    'updated_at' => date("Y-m-d H:i:s")
                );
                if (!($update = (new PlacementDepartemen)->edit($placementDepartemen, $placementDepartemensCheck->id))) {
                    $this->return = array_merge((array)$this->return, [
                        'status' => false,
                        'message' => 'Gagal merubah penempatan departemen',
                        'code' => 400
                    ]);
                }
            } else {
                // if not exists
                $placementDepartemen = array(
                    'users_id' => $r->id,
                    'departemen_code' => $r->departemen_code,
                    'created_by' => $r->created_by,
                    'created_at' => date("Y-m-d H:i:s"),
                    'updated_at' => date("Y-m-d H:i:s"),
                );
                if (!($insert = (new PlacementDepartemen)->add($placementDepartemen))) {
                    $this->return = array_merge((array)$this->return, [
                        'status' => false,
                        'message' => 'Gagal menambah penempatan departemen',
                        'code' => 400
                    ]);
                }
            }
        }

        // check role access post
        $rolesCheck = null;
        if ($r->has('mst_roles_id')) {
            // check user role exists
            $rolesCheck = UserRoles::where('users_id', $r->id)->first();
            if (count($rolesCheck) > 0) {
                // if exists
                $userRole = array(
                    'mst_roles_id' => $r->mst_roles_id,
                    'updated_by' => $r->updated_by,
                    'updated_at' => date("Y-m-d H:i:s"),
                );
                if (!($update = (new UserRoles)->edit($userRole, $rolesCheck->id))) {
                    $this->return = array_merge((array)$this->return, [
                        'status' => false,
                        'message' => 'Gagal merubah role akses',
                        'code' => 400
                    ]);
                }
            } else {
                // if not exists
                $userRole = array(
                    'users_id' => $r->id,
                    'mst_roles_id' => $r->mst_roles_id,
                    'created_by' => $r->updated_by,
                    'updated_by' => $r->updated_by,
                    'updated_at' => date("Y-m-d H:i:s"),
                );

                if (!($insert = (new UserRoles)->add($userRole))) {
                    $this->return = array_merge((array)$this->return, [
                        'status' => false,
                        'message' => 'Gagal merubah role akses',
                        'code' => 400
                    ]);
                }
            }
        }

        if (!($sql = (new User)->edit($r->all(), $r->id))) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Gagal merubah pengguna',
                'code' => 400
            ]);
        } else {
            // generate email confirmation to get password
            // $mail = (new Mail)->to($sql->email)
            //     ->from(env('MAIL_USERNAME'), 'INFO Admin (no-reply)')
            //     ->subject('[KBP] Edit User')
            //     ->body('<h1>Ada yang mengubah user anda</h1><br />Data diubah pada tanggal berikut : ' . date("d-m-Y H:i:s", strtotime($sql->updated_at)))
            //     ->send();

            $this->return = array_merge((array)$this->return, [
                'data' => $sql->id
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function resetPassword(Request $r)
    {
        $isActive = User::where(['id' => $r->id, 'status' => 1])->first();
        if ($isActive) {
            // Append new request parameter
            $token = md5($this->curTimestamp);
            $r->request->add([
                'pwd_hash' => Crypt::encrypt(substr($token, 0, 8))
            ]);

            if (!($sql = (new User)->edit(['pwd_hash' => $r->pwd_hash], $r->id))) {
                $this->return = array_merge((array)$this->return, [
                    'status' => false,
                    'message' => 'Gagal merubah pengguna',
                    'code' => 401
                ]);
            } else {
                // generate email password
                $mail = (new Mail)->to($sql->email)
                    ->from(env('MAIL_USERNAME'), 'INFO Admin (no-reply)')
                    ->subject('[KBP] Reset Password')
                    ->body('<h1>Reset Password Berhasil</h1><br />Kata sandi anda saat ini adalah : ' . Crypt::decrypt($sql->pwd_hash))
                    ->send();

                $this->return = array_merge((array)$this->return, [
                    'data' => $sql->id
                ]);
            }
        } else {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'User tidak aktif',
                'code' => 401
            ]);
        }
        return response()->json($this->return, $this->return['code']);
    }

    public function resetDeviceId(Request $r)
    {
        $isActive = User::where(['id' => $r->id, 'status' => 1])->first();
        if ($isActive) {
            if (!($sql = (new User)->edit(['device_id' => ''], $r->id))) {
                $this->return = array_merge((array)$this->return, [
                    'status' => false,
                    'message' => 'Gagal merubah pengguna',
                    'code' => 401
                ]);
            } else {
                // generate email password
                $mail = (new Mail)->to($sql->email)
                    ->from(env('MAIL_USERNAME'), 'INFO Admin (no-reply)')
                    ->subject('[KBP] Reset ID Perangkat')
                    ->body('<h1>Reset ID Perangkat Berhasil</h1><br />Silahkan login kembali menggunakan perangkat baru')
                    ->send();

                $this->return = array_merge((array)$this->return, [
                    'data' => $sql->id
                ]);
            }
        } else {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'User tidak aktif',
                'code' => 401
            ]);
        }
        return response()->json($this->return, $this->return['code']);
    }

    public function sendVerification(Request $r)
    {
        foreach ($r->users as $key => $value) {
            $data = User::select('email', 'verified_token')
                ->where(['id' => $value['id'], 'verified_at' => null])
                ->first();
            if ($data) {
                $mail = (new Mail)->to($data->email)
                    ->from(env('MAIL_USERNAME'), 'INFO Admin (no-reply)')
                    ->subject('[KBP] User Validation')
                    ->body(
                        '<h1>Selamat Bergabung</h1>
                    <h4>Aplikasi Absensi</h4>
                    <br \/><br \/>
                    <a target="_blank" href="' . env("WEB_URL") . 'verify?token=' . $data->verified_token . '">[ Klik disini untuk mendapatkan kredensial anda ]</a>'
                    )
                    ->send();
            }
        }

        $this->return = array_merge((array)$this->return, [
            'status'    => true,
            'message'   => 'Email berhasil dikirim',
            'code'      => 200
        ]);

        return response()->json($this->return, $this->return['code']);
    }

    public function ExportExcel($customer, $departemen, $roles, $ptkp, $bank)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');
        try {
            // worksheet 1
            $spreadSheet = new Spreadsheet();
            $spreadSheet->getActiveSheet()->getDefaultColumnDimension()->setWidth(20);
            $spreadSheet->getActiveSheet()->setCellValue('A1', 'NIP');
            $spreadSheet->getActiveSheet()->setCellValue('B1', 'username');
            $spreadSheet->getActiveSheet()->setCellValue('C1', 'Nama_Lengkap');
            $spreadSheet->getActiveSheet()->setCellValue('D1', 'Tempat_Lahir');
            $spreadSheet->getActiveSheet()->setCellValue('E1', 'Tanggal_Lahir');
            $spreadSheet->getActiveSheet()->setCellValue('F1', 'Alamat');
            $spreadSheet->getActiveSheet()->setCellValue('G1', 'Jenis_Kelamin');
            $spreadSheet->getActiveSheet()->setCellValue('H1', 'Status_Pernikahan');
            $spreadSheet->getActiveSheet()->setCellValue('I1', 'Telepon');
            $spreadSheet->getActiveSheet()->setCellValue('J1', 'Email');
            $spreadSheet->getActiveSheet()->setCellValue('K1', 'No_KTP');
            $spreadSheet->getActiveSheet()->setCellValue('L1', 'NPWP');
            $spreadSheet->getActiveSheet()->setCellValue('M1', 'Nama_Departemen');
            $spreadSheet->getActiveSheet()->setCellValue('N1', 'Prefix');
            $spreadSheet->getActiveSheet()->setCellValue('O1', 'Role_Akses');
            $spreadSheet->getActiveSheet()->setCellValue('P1', 'No_BPJS_Kesehatan');
            $spreadSheet->getActiveSheet()->setCellValue('Q1', 'No_BPJS_Tenagakerja');
            $spreadSheet->getActiveSheet()->setCellValue('R1', 'Mulai_Masuk');
            $spreadSheet->getActiveSheet()->setCellValue('S1', 'Berakhir_Kontrak');
            $spreadSheet->getActiveSheet()->setCellValue('T1', 'Nama_Bank');
            $spreadSheet->getActiveSheet()->setCellValue('U1', 'Nomor_Rekening');
            $spreadSheet->getActiveSheet()->setCellValue('V1', 'Nama_di_Bank');
            $spreadSheet->getActiveSheet()->setCellValue('W1', 'Gaji_Pokok');
            $spreadSheet->getActiveSheet()->setCellValue('X1', 'Tunjangan_Jabatan');
            $spreadSheet->getActiveSheet()->setCellValue('Y1', 'Tunjangan_Khusus');
            $spreadSheet->getActiveSheet()->setCellValue('Z1', 'Tunjangan_Tetap');

            $sheet_1 = $spreadSheet->getActiveSheet();
            $ccount = 3;
            $startRow = $ccount;
            $maxRow = 100;
            
            $sheet_1->getStyle("I{$startRow}:I{$maxRow}")->getNumberFormat()->setFormatCode('@');
            $sheet_1->getStyle("L{$startRow}:L{$maxRow}")->getNumberFormat()->setFormatCode('0');
            $sheet_1->getStyle("P{$startRow}:P{$maxRow}")->getNumberFormat()->setFormatCode('0');
            $sheet_1->getStyle("Q{$startRow}:Q{$maxRow}")->getNumberFormat()->setFormatCode('0');
            $sheet_1->getStyle("U{$startRow}:U{$maxRow}")->getNumberFormat()->setFormatCode('0');
            $sheet_1->getStyle("W{$startRow}:W{$maxRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet_1->getStyle("X{$startRow}:X{$maxRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet_1->getStyle("Y{$startRow}:Y{$maxRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet_1->getStyle("Z{$startRow}:Z{$maxRow}")->getNumberFormat()->setFormatCode('#,##0');

            // worksheet 2
            $sheet_2 = $spreadSheet->createSheet();
            $sheet_2->setTitle("Master Customer");

            // master jadwal pada customer tersebut
            $sheet_2->setCellValue('A1', 'LIST PERUSAHAAN');
            $sheet_2->setCellValue('A2', 'Nama Perusahaan');
            $sheet_2->setCellValue('B2', 'Prefix');
            $sheet_2->setCellValue('D2', 'Kode Departemen');
            $sheet_2->setCellValue('E2', 'Nama Departemen');
            $sheet_2->setCellValue('G2', 'Role Akses');

            // worksheet 3
            $sheet_3 = $spreadSheet->createSheet();
            $sheet_3->setTitle("Status_Pernikahan");

            // master status pada customer tersebut
            $sheet_3->setCellValue('A1', 'STATUS PERNIKAHAN');
            $sheet_3->setCellValue('A2', 'Status Pernikahan');
            $sheet_3->setCellValue('B2', 'Keterangan');

            // worksheet 4
            $sheet_4 = $spreadSheet->createSheet();
            $sheet_4->setTitle("Daftar Bank");

            // master status pada customer tersebut
            $sheet_4->setCellValue('A1', 'Nama Bank');

            $ccount = 3;
            foreach ($customer as $c) {
                $sheet_2->setCellValue('A' . $ccount, $c->customer_name);
                $sheet_2->setCellValue('B' . $ccount, $c->prefix);

                $ccount = $ccount + 1;
            }
            $dcount = 3;
            foreach ($departemen as $d) {
                $sheet_2->setCellValue('D' . $dcount, $d->departemen_code);
                $sheet_2->setCellValue('E' . $dcount, $d->departemen_name);

                $dcount = $dcount + 1;
            }
            $rcount = 3;
            foreach ($roles as $role) {
                $sheet_2->setCellValue('G' . $rcount, $role->role_name);

                $rcount = $rcount + 1;
            }
            $rcount = 3;
            foreach ($ptkp as $p) {
                $sheet_3->setCellValue('A' . $rcount, $p->mariage_status);
                $sheet_3->setCellValue('B' . $rcount, $p->deskripsi);

                $rcount = $rcount + 1;
            }
            $rcount = 3;
            foreach ($bank as $b) {
                $sheet_4->setCellValue('A' . $rcount, $b->bank_name);

                $rcount = $rcount + 1;
            }

            // check folder is exists
            if (!File::isDirectory(base_path('public/excel/users'))) {
                File::makeDirectory(base_path('public/excel/users'), 0777, true, true);
            }

            $fileName = 'template_karyawan_' . ($customer->first()->customer_name ?? 'unknown') . '.xls';
            $Excel_writer = new Xls($spreadSheet);
            $path = base_path('public/excel/users/') . $fileName;
            $Excel_writer->save($path);
        } catch (Exception $e) {
            return;
        }
    }

    public function exportData(Request $r)
    {
        $customer = MasterCustomer::selectRaw('customer_name, customer_code, prefix')
            ->where('status', 1)
            ->where('customer_code', $r->customer_code)
            ->get();

        $departemen = MasterDepartemen::where('customer_code', $r->customer_code)->get();
        $roles = MasterRoles::where('deleted_at', null)->get();
        $ptkp = MasterPTKP::selectRaw('mariage_status, deskripsi')->where('deleted_at', null)->get();
        $bank = MasterBank::selectRaw('bank_name')->where('deleted_at', null)->get();

        // export excel
        $this->ExportExcel($customer, $departemen, $roles, $ptkp, $bank);

        $fileName = 'template_karyawan_' . ($customer->first()->customer_name ?? 'unknown') . '.xls';

        return response()->json(['data' => url('excel/users/' . $fileName)]);
    }

    public function ExportUser($userData, $customer, $departemen, $roles, $ptkp, $bank)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');
        try {
            // worksheet 1
            $spreadSheet = new Spreadsheet();
            $spreadSheet->getActiveSheet()->getDefaultColumnDimension()->setWidth(20);
            $spreadSheet->getActiveSheet()->setCellValue('A1', 'NIP');
            $spreadSheet->getActiveSheet()->setCellValue('B1', 'username');
            $spreadSheet->getActiveSheet()->setCellValue('C1', 'Nama_Lengkap');
            $spreadSheet->getActiveSheet()->setCellValue('D1', 'Tempat_Lahir');
            $spreadSheet->getActiveSheet()->setCellValue('E1', 'Tanggal_Lahir');
            $spreadSheet->getActiveSheet()->setCellValue('F1', 'Alamat');
            $spreadSheet->getActiveSheet()->setCellValue('G1', 'Jenis_Kelamin');
            $spreadSheet->getActiveSheet()->setCellValue('H1', 'Status_Pernikahan');
            $spreadSheet->getActiveSheet()->setCellValue('I1', 'Telepon');
            $spreadSheet->getActiveSheet()->setCellValue('J1', 'Email');
            $spreadSheet->getActiveSheet()->setCellValue('K1', 'No_KTP');
            $spreadSheet->getActiveSheet()->setCellValue('L1', 'NPWP');
            $spreadSheet->getActiveSheet()->setCellValue('M1', 'Nama_Departemen');
            $spreadSheet->getActiveSheet()->setCellValue('N1', 'Prefix');
            $spreadSheet->getActiveSheet()->setCellValue('O1', 'Role_Akses');
            $spreadSheet->getActiveSheet()->setCellValue('P1', 'No_BPJS_Kesehatan');
            $spreadSheet->getActiveSheet()->setCellValue('Q1', 'No_BPJS_Tenagakerja');
            $spreadSheet->getActiveSheet()->setCellValue('R1', 'Mulai_Masuk');
            $spreadSheet->getActiveSheet()->setCellValue('S1', 'Berakhir_Kontrak');
            $spreadSheet->getActiveSheet()->setCellValue('T1', 'Nama_Bank');
            $spreadSheet->getActiveSheet()->setCellValue('U1', 'Nomor_Rekening');
            $spreadSheet->getActiveSheet()->setCellValue('V1', 'Nama_di_Bank');
            $spreadSheet->getActiveSheet()->setCellValue('W1', 'Gaji_Pokok');
            $spreadSheet->getActiveSheet()->setCellValue('X1', 'Tunjangan_Jabatan');
            $spreadSheet->getActiveSheet()->setCellValue('Y1', 'Tunjangan_Khusus');
            $spreadSheet->getActiveSheet()->setCellValue('Z1', 'Tunjangan_Tetap');

            // worksheet 2
            $sheet_2 = $spreadSheet->createSheet();
            $sheet_2->setTitle("Master Customer");

            // master jadwal pada customer tersebut
            $sheet_2->setCellValue('A1', 'LIST PERUSAHAAN');
            $sheet_2->setCellValue('A2', 'Nama Perusahaan');
            $sheet_2->setCellValue('B2', 'Prefix');
            $sheet_2->setCellValue('D2', 'Kode Departemen');
            $sheet_2->setCellValue('E2', 'Nama Departemen');
            $sheet_2->setCellValue('G2', 'Role Akses');

            // worksheet 3
            $sheet_3 = $spreadSheet->createSheet();
            $sheet_3->setTitle("Status_Pernikahan");

            // master status pada customer tersebut
            $sheet_3->setCellValue('A1', 'STATUS PERNIKAHAN');
            $sheet_3->setCellValue('A2', 'Status Pernikahan');
            $sheet_3->setCellValue('B2', 'Keterangan');

            // worksheet 4
            $sheet_4 = $spreadSheet->createSheet();
            $sheet_4->setTitle("Daftar Bank");

            // master status pada customer tersebut
            $sheet_4->setCellValue('A1', 'Nama Bank');

            $sheet_1 = $spreadSheet->getActiveSheet();
            $ccount = 3;
            $startRow = $ccount;
            $maxRow = 100;
            foreach ($userData as $u) {
                    $sheet_1->setCellValue('A' . $ccount, $u->nik);
                    $sheet_1->setCellValue('B' . $ccount, $u->username);
                    $sheet_1->setCellValue('C' . $ccount, $u->profile_name);
                    $sheet_1->setCellValue('D' . $ccount, $u->birthplace);
                    $sheet_1->setCellValue('E' . $ccount, $u->birthdate);
                    $sheet_1->setCellValue('F' . $ccount, $u->profile_address);
                    $sheet_1->setCellValue('G' . $ccount, $u->profile_gender);
                    $sheet_1->setCellValue('H' . $ccount, $u->mariage_status);
                    $sheet_1->setCellValue('I' . $ccount, $u->profile_phone);
                    $sheet_1->setCellValue('J' . $ccount, $u->email);
                    $sheet_1->setCellValueExplicit('K' . $ccount, $u->identity_number, DataType::TYPE_STRING);
                    $sheet_1->setCellValue('L' . $ccount, $u->no_npwp);
                    $sheet_1->setCellValue('M' . $ccount, $u->departemen_name);
                    $sheet_1->setCellValue('N' . $ccount, $u->prefix);
                    $sheet_1->setCellValue('O' . $ccount, $u->role_name);
                    $sheet_1->setCellValue('P' . $ccount, $u->no_bpjsk);
                    $sheet_1->setCellValue('Q' . $ccount, $u->no_bpjstk);
                    $sheet_1->setCellValue('R' . $ccount, $u->joindate);
                    $sheet_1->setCellValue('S' . $ccount, $u->end_date);
                    $sheet_1->setCellValue('T' . $ccount, $u->bank_name);
                    $sheet_1->setCellValue('U' . $ccount, $u->no_rekening);
                    $sheet_1->setCellValue('V' . $ccount, $u->account_name);
                    $sheet_1->setCellValue('W' . $ccount, $u->gapok_nilai);
                    $sheet_1->setCellValue('X' . $ccount, $u->tunjangan_jabatan);
                    $sheet_1->setCellValue('Y' . $ccount, $u->tunjangan_khusus);
                    $sheet_1->setCellValue('Z' . $ccount, $u->tunjangan_tetap);
                    $ccount++;
                }
            $sheet_1->getStyle("I{$startRow}:I{$maxRow}")->getNumberFormat()->setFormatCode('@');
            $sheet_1->getStyle("L{$startRow}:L{$maxRow}")->getNumberFormat()->setFormatCode('0');
            $sheet_1->getStyle("P{$startRow}:P{$maxRow}")->getNumberFormat()->setFormatCode('0');
            $sheet_1->getStyle("Q{$startRow}:Q{$maxRow}")->getNumberFormat()->setFormatCode('0');
            $sheet_1->getStyle("U{$startRow}:U{$maxRow}")->getNumberFormat()->setFormatCode('0');
            $sheet_1->getStyle("W{$startRow}:W{$maxRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet_1->getStyle("X{$startRow}:X{$maxRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet_1->getStyle("Y{$startRow}:Y{$maxRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet_1->getStyle("Z{$startRow}:Z{$maxRow}")->getNumberFormat()->setFormatCode('#,##0');


            $ccount = 3;
            foreach ($customer as $c) {
                $sheet_2->setCellValue('A' . $ccount, $c->customer_name);
                $sheet_2->setCellValue('B' . $ccount, $c->prefix);

                $ccount = $ccount + 1;
            }
            $dcount = 3;
            foreach ($departemen as $d) {
                $sheet_2->setCellValue('D' . $dcount, $d->departemen_code);
                $sheet_2->setCellValue('E' . $dcount, $d->departemen_name);

                $dcount = $dcount + 1;
            }
            $rcount = 3;
            foreach ($roles as $role) {
                $sheet_2->setCellValue('G' . $rcount, $role->role_name);

                $rcount = $rcount + 1;
            }
            $rcount = 3;
            foreach ($ptkp as $p) {
                $sheet_3->setCellValue('A' . $rcount, $p->mariage_status);
                $sheet_3->setCellValue('B' . $rcount, $p->deskripsi);

                $rcount = $rcount + 1;
            }
            $rcount = 3;
            foreach ($bank as $b) {
                $sheet_4->setCellValue('A' . $rcount, $b->bank_name);

                $rcount = $rcount + 1;
            }

            // check folder is exists
            if (!File::isDirectory(base_path('public/excel'))) {
                File::makeDirectory(base_path('public/excel'));
            }

            if (!File::isDirectory(base_path('public/excel/users_data'))) {
                File::makeDirectory(base_path('public/excel/users_data'));
            }

            $Excel_writer = new Xls($spreadSheet);
            $filename = 'data_karyawan_' . ($customer->first()->customer_name ?? 'unknown') . '.xls';
            $path = base_path('public/excel/users_data/') . $filename;
            $Excel_writer->save($path);
        } catch (Exception $e) {
            return;
        }
    }

    public function exportDataUser(Request $r)
    {
        $customer = MasterCustomer::selectRaw('customer_name, customer_code, prefix')
            ->where('status', 1)
            ->where('customer_code', $r->customer_code)
            ->get();

        $departemen = MasterDepartemen::where('customer_code', $r->customer_code)->get();
        $roles = MasterRoles::where('deleted_at', null)->get();
        $ptkp = MasterPTKP::selectRaw('mariage_status, deskripsi')->where('deleted_at', null)->get();
        $bank = MasterBank::selectRaw('bank_name')->where('deleted_at', null)->get();

        $userData = User::leftjoin('user_roles', 'user_roles.users_id', '=', 'users.id')
        ->leftjoin('data_rekening', 'data_rekening.users_id', '=', 'users.id')
        ->leftjoin('gaji_pokok', 'gaji_pokok.users_id', '=', 'users.id')
        ->leftjoin('mst_bank', 'mst_bank.bi_code', '=', 'data_rekening.bi_code')
        ->leftjoin('mst_roles', 'mst_roles.id', '=', 'user_roles.mst_roles_id')
        ->leftjoin('placement', 'placement.users_id', '=', 'users.id')
        ->leftjoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
        ->leftjoin('profiles', 'profiles.users_id', '=', 'users.id')
        ->leftjoin('placement_departemen AS pd', 'pd.users_id', '=', 'users.id')
        ->leftjoin('mst_departemen', 'mst_departemen.departemen_code', '=', 'pd.departemen_code')
        ->select(
            'users.id',
            'mst_roles.role_name',
            'users.email',
            'users.status',
            'users.username',
            'mst_customer.customer_name',
            'mst_customer.prefix',
            'profiles.profile_name',
            'profiles.profile_gender',
            'profiles.nik',
            'profiles.profile_address',
            'profiles.profile_phone',
            'profiles.mariage_status',
            'profiles.no_npwp',
            'profiles.no_bpjsk',
            'profiles.no_bpjstk',
            'profiles.joindate',
            'mst_departemen.departemen_name',
            'user_roles.mst_roles_id',
            'profiles.birthplace',
            'profiles.birthdate',
            'profiles.identity_number',
            'profiles.joindate',
            'profiles.end_date',
            'mst_bank.bank_name',
            'data_rekening.no_rekening',
            'data_rekening.account_name',
            'gaji_pokok.gapok_nilai',
            'gaji_pokok.tunjangan_jabatan',
            'gaji_pokok.tunjangan_khusus',
            'gaji_pokok.tunjangan_tetap'
        )
        ->whereNull('users.deleted_at')
        ->where('users.status', 1)
        ->where(function ($query) {
            $query->where('data_rekening.rek_status', 1)
                ->orWhereNull('data_rekening.rek_status');
        })
        ->where('placement.customer_code', $r->customer_code)
        ->orderBy('users.id', 'desc')
        ->get();


        $this->ExportUser($userData, $customer, $departemen, $roles, $ptkp, $bank);
        $fileName = 'data_karyawan_' . ($customer->first()->customer_name ?? 'unknown') . '.xls';

        return response()->json(['data' => url('excel/users_data/' . $fileName)]);
    }
    public function uploadUser(Request $r)
    {
        unset($r['userAccess']);
        unset($r['appAccess']);
        unset($r['auth']);

        DB::beginTransaction();

        foreach ($r->post() as $key => $value) {
            $existingProfile = Profiles::where('nik', $value['nik'])
                ->where('profile_name', $value['profile_name'])
                ->first();

            if ($existingProfile) {
                $users_id = $existingProfile->users_id;

                // update user
                User::where('id', $users_id)->update([
                    'email' => $value['email'],
                    'username' => $value['username'],
                    'updated_by' => $value['created_by']
                ]);

                // update profile
                Profiles::where('users_id', $users_id)->update([
                    'profile_gender' => $value['profile_gender'],
                    'profile_address' => $value['profile_address'] ?? '-',
                    'profile_phone' => $value['profile_phone'] ?? '-',
                    'identity_number' => $value['identity_number'],
                    'birthplace' => $value['birthplace'],
                    'birthdate' => $value['birthdate'],
                    'no_bpjsk' => $value['no_bpjsk'] ?? '-',
                    'no_bpjstk' => $value['no_bpjstk'] ?? '-',
                    'no_npwp' => $value['no_npwp'] ?? '-',
                    'mariage_status' => $value['mariage_status'],
                    'joindate' => $value['joindate'],
                    'end_date' => $value['end_date'],
                    'updated_by' => $value['created_by']
                ]);

                // update placement
                $getPerusahaan = MasterCustomer::where('prefix', $value['perusahaan'])->first();
                if ($getPerusahaan) {
                    Placement::updateOrCreate(
                        ['users_id' => $users_id],
                        [
                            'customer_code' => $getPerusahaan['customer_code'],
                            'updated_by' => $value['created_by']
                        ]
                    );

                    if (!empty($value['departemen'])) {
                        $getDepartemen = MasterDepartemen::where([
                            'customer_code' => $getPerusahaan['customer_code'],
                            'departemen_name' => $value['departemen']
                        ])->first();

                        if ($getDepartemen) {
                            PlacementDepartemen::updateOrCreate(
                                ['users_id' => $users_id],
                                [
                                    'departemen_code' => $getDepartemen['departemen_code'],
                                    'updated_by' => $value['created_by']
                                ]
                            );
                        }
                    }

                    if (!empty($value['role_access'])) {
                        $getRoles = MasterRoles::where('role_name', strtoupper($value['role_access']))->first();
                        if ($getRoles) {
                            UserRoles::updateOrCreate(
                                ['users_id' => $users_id],
                                [
                                    'mst_roles_id' => $getRoles->id,
                                    'updated_by' => $value['created_by']
                                ]
                            );
                        }
                    }

                    if (!empty($value['bank_name']) && !empty($users_id)) {
                        $getBankCode = MasterBank::whereRaw('LOWER(bank_name) = ?', [strtolower($value['bank_name'])])->value('bi_code');
                        $dataRekeningExist = DataRekening::where('users_id', $users_id)->where('rek_status', 1)->first();
                        if (!$dataRekeningExist) {
                            $dataRekeningNew = [     
                                'users_id' => $users_id,
                                'bi_code' => $getBankCode,
                                'no_rekening' => $value['no_rekening'],
                                'account_name' => $value['account_name'],
                                'rek_status' => 1,
                                'created_by' => $value['created_by'],
                                'updated_by' => $value['created_by'],
                                'updated_at' => date("Y-m-d H:i:s"),
                            ];

                            $id = (new DataRekening)->add($dataRekeningNew);

                            if (!$id) {
                                DB::rollback();
                                $this->return = array_merge((array)$this->return, [
                                    'status' => false,
                                    'message' => 'Gagal Menambahkan Rekening',
                                    'code' => 400
                                ]);

                                return response()->json($this->return, $this->return['code']);
                            } 
                            
                        } else {
                            // return $dataRekeningExist;
                            // return 'rekening ada';
                            DataRekening::where('id', $dataRekeningExist['id'])->update([
                                'rek_status' => 0,
                                'updated_by' => $value['created_by'],
                                'updated_at' => date("Y-m-d H:i:s"),
                            ]);

                            $dataRekeningNew = [     
                                'users_id' => $users_id,
                                'bi_code' => $getBankCode,
                                'no_rekening' => $value['no_rekening'],
                                'account_name' => $value['account_name'],
                                'rek_status' => 1,
                                'created_by' => $value['created_by'],
                                'updated_by' => $value['created_by'],
                                'updated_at' => date("Y-m-d H:i:s"),
                            ];

                            $id = (new DataRekening)->add($dataRekeningNew);

                            if (!$id) {
                                DB::rollback();
                                $this->return = array_merge((array)$this->return, [
                                    'status' => false,
                                    'message' => 'Gagal Menambahkan Rekening',
                                    'code' => 400
                                ]);

                                return response()->json($this->return, $this->return['code']);
                            } 
                        } 
                    }
                    if (!empty($value['gapok_nilai'])) {
                        $gajiExist = GajiPokok::where('users_id', $users_id)->where('gapok_status', 1)->first();
                        if (!$gajiExist) {
                            $GajiPokokNew = [     
                                'users_id' => $users_id,
                                'customer_code' => $getPerusahaan['customer_code'],
                                'gapok_nilai' => $value['gapok_nilai'],
                                'tunjangan_jabatan' => $value['tunjangan_jabatan'],
                                'tunjangan_khusus' => $value['tunjangan_khusus'],
                                'tunjangan_tetap' => $value['tunjangan_tetap'],
                                'gapok_tahun' => Carbon::now()->year,
                                'gapok_bulan' => Carbon::now()->month,
                                'gapok_status' => 1,
                                'gapok_status_bpjs' => 1,
                                'created_by' => $value['created_by']
                            ];

                            $id = (new GajiPokok)->add($GajiPokokNew);

                            if (!$id) {
                                DB::rollback();
                                $this->return = array_merge((array)$this->return, [
                                    'status' => false,
                                    'message' => 'Gagal Menambahkan Gaji Pokok',
                                    'code' => 400
                                ]);

                                return response()->json($this->return, $this->return['code']);
                            }   
                        } else {
                            GajiPokok::where('id', $gajiExist['id'])->update([
                                'gapok_status' => 0,
                                'gapok_status_bpjs' => 0,
                                'updated_by' => $value['created_by'],
                                'updated_at' => date("Y-m-d H:i:s"),
                            ]);

                            $GajiPokokNew = [     
                                'users_id' => $users_id,
                                'customer_code' => $getPerusahaan['customer_code'],
                                'gapok_nilai' => $value['gapok_nilai'],
                                'tunjangan_jabatan' => $value['tunjangan_jabatan'],
                                'tunjangan_khusus' => $value['tunjangan_khusus'],
                                'tunjangan_tetap' => $value['tunjangan_tetap'],
                                'gapok_tahun' => Carbon::now()->year,
                                'gapok_bulan' => Carbon::now()->month,
                                'gapok_status' => 1,
                                'gapok_status_bpjs' => 1,
                                'created_by' => $value['created_by']
                            ];

                            $id = (new GajiPokok)->add($GajiPokokNew);

                            if (!$id) {
                                DB::rollback();
                                $this->return = array_merge((array)$this->return, [
                                    'status' => false,
                                    'message' => 'Gagal Menambahkan Gaji Pokok',
                                    'code' => 400
                                ]);

                                return response()->json($this->return, $this->return['code']);
                            }  
                        }  
                    }
                }
            } else {
                // Insert as usual
                $token = md5($value['email']);
                $value['pwd_hash'] = Crypt::encrypt(substr($token, 0, 8));
                $value['verified_token'] = md5($token);

                $id = (new User)->add([
                    'email' => $value['email'],
                    'username' => $value['username'],
                    'pwd_hash' => $value['pwd_hash'],
                    'verified_token' => $value['verified_token'],
                    'created_by' => $value['created_by'],
                    'device_id' => '',
                    'status' => 0,
                ]);

                if (!$id) {
                    DB::rollback();
                    return response()->json([
                        'status' => false,
                        'message' => 'Gagal Menambahkan Pengguna',
                        'code' => 401
                    ], 401);
                }

                // Insert profile
                (new Profiles)->add([
                    'users_id' => $id,
                    'nik' => $value['nik'],
                    'profile_name' => $value['profile_name'],
                    'profile_gender' => $value['profile_gender'],
                    'profile_address' => $value['profile_address'] ?? '-',
                    'profile_phone' => $value['profile_phone'] ?? '-',
                    'profile_phone2' => '-',
                    'remaining_leave' => 0,
                    'identity_number' => $value['identity_number'],
                    'birthplace' => $value['birthplace'],
                    'birthdate' => $value['birthdate'],
                    'created_by' => $value['created_by'],
                    'no_bpjsk' => $value['no_bpjsk'] ?? '-',
                    'no_bpjstk' => $value['no_bpjstk'] ?? '-',
                    'no_npwp' => $value['no_npwp'] ?? '-',
                    'mariage_status' => $value['mariage_status'],
                    'joindate' => $value['joindate'],
                    'end_date' => $value['end_date']
                ]);

                // Insert placement dan lainnya (copy dari blok sebelumnya)
                $getPerusahaan = MasterCustomer::where('prefix', $value['perusahaan'])->first();
                if ($getPerusahaan) {
                    (new Placement)->add([
                        'users_id' => $id,
                        'customer_code' => $getPerusahaan['customer_code'],
                        'created_by' => $value['created_by']
                    ]);

                    if (!empty($value['departemen'])) {
                        $getDepartemen = MasterDepartemen::where([
                            'customer_code' => $getPerusahaan['customer_code'],
                            'departemen_name' => $value['departemen']
                        ])->first();
                        if ($getDepartemen) {
                            (new PlacementDepartemen)->add([
                                'users_id' => $id,
                                'departemen_code' => $getDepartemen['departemen_code'],
                                'created_by' => $value['created_by']
                            ]);
                        }
                    }

                    if (!empty($value['role_access'])) {
                        $getRoles = MasterRoles::where('role_name', strtoupper($value['role_access']))->first();
                        if ($getRoles) {
                            (new UserRoles)->add([
                                'users_id' => $id,
                                'mst_roles_id' => $getRoles->id,
                                'created_by' => $value['created_by']
                            ]);
                        }
                    }

                    if (!empty($value['bank_name'])) {
                        $getBankCode = MasterBank::whereRaw('LOWER(bank_name) = ?', [strtolower($value['bank_name'])])->value('bi_code');
                        if ($getBankCode) {
                            (new DataRekening)->add([
                                'users_id' => $id,
                                'bi_code' => $getBankCode,
                                'no_rekening' => $value['no_rekening'],
                                'account_name' => $value['account_name'],
                                'rek_status' => 1,
                                'created_by' => $value['created_by']
                            ]);
                        }
                    }

                    if (!empty($value['gapok_nilai'])) {
                        (new GajiPokok)->add([
                            'users_id' => $id,
                            'customer_code' => $getPerusahaan['customer_code'],
                            'gapok_nilai' => $value['gapok_nilai'],
                            'tunjangan_khusus' => $value['tunjangan_khusus'],
                            'tunjangan_tetap' => $value['tunjangan_tetap'],
                            'tunjangan_jabatan' => $value['tunjangan_jabatan'],
                            'gapok_tahun' => '2025',
                            'gapok_status' => 1,
                            'created_by' => $value['created_by']
                        ]);
                    }
                }
            }
        }

        DB::commit();
        return response()->json([
            'status' => true,
            'message' => 'Proses upload berhasil',
            'code' => 200
        ], 200);
    }


    public function delete(Request $r)
    {
        // proses soft delete
        if (!($sql = (new User)->del($r->id))) {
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
