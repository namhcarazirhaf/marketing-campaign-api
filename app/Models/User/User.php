<?php

namespace App\Models\User;

use App\Models\GlobalModel;

use Illuminate\Http\Request;;

use Crypt;

class User extends GlobalModel
{

    protected $table = 'users';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'email',
        'username',
        'pwd_hash',
        'status',
        'verified_token',
        'device_id',
        'created_by',
        'updated_by',
        'deleted_by',
        'verified_at',
        'updated_at',
        'deleted_at',
    ];

    public function __construct()
    {
        parent::__construct();
    }

    public function isExists(Request $r)
    {
        $sql = $this->where('email', $r->email)
            ->orWhere('username', str_replace(' ', '', $r->username));

        return ($sql->count() > 0);
    }

    public function isExistsUpload($value)
    {
        if (empty($value['username'])) {
            return false;
        }

        return $this->where('username', trim((string) $value['username']))->exists();
    }


    public function checkUser(Request $r)
    {
        if ($r->has('email')) return $this->select('user_roles.mst_roles_id', 'users.*')->leftJoin('user_roles', 'user_roles.users_id', '=', 'users.id')->where('email', $r->email)->first();
        if ($r->has('username')) return $this->select('user_roles.mst_roles_id', 'users.*')->leftJoin('user_roles', 'user_roles.users_id', '=', 'users.id')->where('username', str_replace(' ', '', $r->username))->first();
    }

    public function validDeviceId(Request $r, $checkUser)
    {
        return $this->where(['device_id' => $r->device_id, 'id' => $checkUser->id])->first();
    }

    public function validToken(Request $r)
    {
        return $this->where(['verified_token' => $r->token])->first();
    }

    public function login(Request $r)
    {
        try {
            // $sql = $this->whereRaw('1=1');
            $sql = $this->selectRaw('users.*, user_roles.mst_roles_id, placement.customer_code, pic_list.customer_code as pic, pic_list.status as pic_status')
                ->leftJoin('user_roles', 'user_roles.users_id', '=', 'users.id')
                ->leftJoin('pic_list', 'pic_list.users_id', '=', 'users.id')
                ->leftJoin('placement', 'placement.users_id', '=', 'users.id')
                ->leftJoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
                ->where('mst_customer.status', 1);
            if ($r->has('email')) $sql->where('email', $r->email);
            if ($r->has('username')) $sql->where('username', str_replace(' ', '', $r->username));
            $sql = $sql->first();

            // all validation when login
            if (!$sql) throw new \Exception('Email/Nama Pengguna anda tidak ditemukan');
            if ($r->password != Crypt::decrypt($sql->pwd_hash)) throw new \Exception('Kata sandi tidak sesuai');
            if ($sql->verified_at == null) throw new \Exception('Anda belum memvalidasi pengguna anda, cek email sebelumnya dari kami.');
            if ($sql->status == 0) throw new \Exception('Akun anda tidak aktif.');

            // generate token
            $r->request->add([
                'username' => $sql->username,
                'email' => $sql->email,
            ]);
            $token = (new \App\Models\User\AccessToken)->generateToken($r);
            if (isset($token->error)) throw new Exception($token->error, 401);
            $sql->{'access_token'} = $token->access_token;

            return $sql->only(['id', 'email', 'username', 'mst_roles_id', 'customer_code', 'access_token', 'pic', 'pic_status']);
        } catch (\Exception $e) {
            \Log::error(json_encode($e));
            return ['error' => $e->getMessage()];
        }
    }

    public function logout(Request $r)
    {
        try {
            // remove token existing
            $token = (new \App\Models\User\AccessToken)->removeToken($r);
            if (isset($token->error)) throw new Exception($token->error, 401);
        } catch (\Exception $e) {
            \Log::error(json_encode($e));
            return ['error' => $e->getMessage()];
        }
    }

    public function getBy($customer_code)
    {
        $data = User::leftjoin('user_roles', 'user_roles.users_id', '=', 'users.id')
            ->leftjoin('profiles', 'profiles.users_id', '=', 'users.id')
            ->leftjoin('placement', 'placement.users_id', '=', 'users.id')
            ->leftjoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
            ->leftjoin('placement_departemen AS pd', 'pd.users_id', '=', 'users.id')
            ->leftjoin('mst_departemen', 'mst_departemen.departemen_code', '=', 'pd.departemen_code')
            ->leftjoin('mst_roles', 'mst_roles.id', '=', 'user_roles.mst_roles_id')

            // LEFT JOIN rekening aktif saja
            ->leftJoin('data_rekening', function ($join) {
                $join->on('data_rekening.users_id', '=', 'users.id')
                    ->where('data_rekening.rek_status', '=', 1); // hanya rekening aktif
            })
            ->leftjoin('mst_bank', 'mst_bank.bi_code', '=', 'data_rekening.bi_code')

            ->select(
                'users.id',
                'mst_roles.role_name',
                'users.email',
                'users.status',
                'users.username',
                'mst_customer.customer_name',
                'mst_customer.customer_code',
                'profiles.profile_name',
                'profiles.profile_gender',
                'profiles.nik',
                'profiles.profile_address',
                'profiles.profile_phone',
                'mst_departemen.departemen_name',
                'mst_departemen.departemen_code',
                'user_roles.mst_roles_id',
                'profiles.birthplace',
                'profiles.birthdate',
                'profiles.identity_number',
                'profiles.remaining_leave',
                'data_rekening.bi_code',
                'data_rekening.account_name',
                'data_rekening.no_rekening',
                'data_rekening.rek_status',
                'mst_bank.bank_name'
            )
            ->where('mst_customer.customer_code', $customer_code)
            ->whereNull('users.deleted_at')
            ->groupBy(
                'users.id',
                'mst_roles.role_name',
                'users.email',
                'users.status',
                'users.username',
                'mst_customer.customer_name',
                'mst_customer.customer_code',
                'profiles.profile_name',
                'profiles.profile_gender',
                'profiles.nik',
                'profiles.profile_address',
                'profiles.profile_phone',
                'mst_departemen.departemen_name',
                'mst_departemen.departemen_code',
                'user_roles.mst_roles_id',
                'profiles.birthplace',
                'profiles.birthdate',
                'profiles.identity_number',
                'profiles.remaining_leave',
                'data_rekening.bi_code',
                'data_rekening.account_name',
                'data_rekening.no_rekening',
                'data_rekening.rek_status',
                'mst_bank.bank_name'
            )
            ->orderBy('profiles.profile_name', 'asc')
            ->get();

        return $data;
    }


    public function getActiveUserByCustomer($customer_code)
    {
        $data = User::leftjoin('user_roles', 'user_roles.users_id', '=', 'users.id')
            ->leftjoin('mst_roles', 'mst_roles.id', '=', 'user_roles.mst_roles_id')
            ->leftjoin('placement', 'placement.users_id', '=', 'users.id')
            ->leftjoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
            ->leftjoin('profiles', 'profiles.users_id', '=', 'users.id')
            ->leftjoin('placement_departemen AS pd', 'pd.users_id', '=', 'users.id')
            ->leftjoin('mst_departemen', 'mst_departemen.departemen_code', '=', 'pd.departemen_code')
            ->select('users.id', 'mst_roles.role_name', 'users.email', 'users.status', 'users.username', 'mst_customer.customer_name', 'mst_customer.customer_code', 'profiles.profile_name', 'profiles.profile_gender', 'profiles.nik', 'profiles.profile_address', 'profiles.profile_phone', 'mst_departemen.departemen_name', 'mst_departemen.departemen_code', 'user_roles.mst_roles_id', 'profiles.birthplace', 'profiles.birthdate', 'profiles.identity_number', 'profiles.remaining_leave')
            ->where('mst_customer.customer_code', $customer_code)
            ->where('users.status', 1)
            ->where('users.deleted_at', null)
            ->orderBy('profiles.profile_name', 'asc')
            ->count();
        return $data;
    }

    public function getNonActiveUserByCustomer($customer_code)
    {
        $data = User::leftjoin('user_roles', 'user_roles.users_id', '=', 'users.id')
            ->leftjoin('mst_roles', 'mst_roles.id', '=', 'user_roles.mst_roles_id')
            ->leftjoin('placement', 'placement.users_id', '=', 'users.id')
            ->leftjoin('mst_customer', 'mst_customer.customer_code', '=', 'placement.customer_code')
            ->leftjoin('profiles', 'profiles.users_id', '=', 'users.id')
            ->leftjoin('placement_departemen AS pd', 'pd.users_id', '=', 'users.id')
            ->leftjoin('mst_departemen', 'mst_departemen.departemen_code', '=', 'pd.departemen_code')
            ->select('users.id', 'mst_roles.role_name', 'users.email', 'users.status', 'users.username', 'mst_customer.customer_name', 'mst_customer.customer_code', 'profiles.profile_name', 'profiles.profile_gender', 'profiles.nik', 'profiles.profile_address', 'profiles.profile_phone', 'mst_departemen.departemen_name', 'mst_departemen.departemen_code', 'user_roles.mst_roles_id', 'profiles.birthplace', 'profiles.birthdate', 'profiles.identity_number', 'profiles.remaining_leave')
            ->where('mst_customer.customer_code', $customer_code)
            ->where('users.status', 0)
            ->where('users.deleted_at', null)
            ->orderBy('profiles.profile_name', 'asc')
            ->count();
        return $data;
    }
}
