<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;

// get models
use App\Models\User\{User, AccessToken};
use App\Models\Transaction\{SessionLog};

// get library
use Illuminate\Http\Request;
use Carbon\Carbon;

use Crypt;
use Exception;
use Mail;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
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

    public function authIn(Request $r)
    {
        if (!($r->has('email') || $r->has('username')) || !$r->has('password')) {
            $this->return = array_merge($this->return, [
                'status' => false,
                'message' => 'Perhatikan input data anda',
                'code' => 401
            ]);
        }

        // new verify
        if (!$r->has('login_from')) {
            // verify device id
            // get row user
            $checkUser = (new User)->checkUser($r);
            // if roles android user then verify device id
            if ($checkUser) {
                // if ($checkUser->mst_roles_id == 1) {
                //     // checking device id
                //     if (!($r->has('device_id'))) {
                //         $this->return = array_merge($this->return, [
                //             'status' => false,
                //             'message' => 'Device ID tidak boleh kosong',
                //             'code' => 401
                //         ]);
                //     }

                // update device id jika belum terisi
                if ($checkUser->device_id == '') {
                    if (!($device_id = (new User)->edit(['device_id' => $r->device_id], $checkUser->id))) {
                        // if failed
                        $this->return = array_merge($this->return, [
                            'status' => false,
                            'message' => 'Gagal menyimpan device id',
                            'code' => 401
                        ]);
                    } else {
                        $this->return = array_merge((array)$this->return, [
                            'data' => $device_id->id
                        ]);
                    }
                }

                $verifyDeviceId = (new User)->validDeviceId($r, $checkUser);
                if (empty($verifyDeviceId)) {
                    $this->return = array_merge($this->return, [
                        'status' => false,
                        'message' => 'Terdeteksi perubahan perangkat',
                        'code' => 401
                    ]);
                }
                // }
            }
        }

        // // verify device id
        // // get row user
        // $checkUser = (new User)->checkUser($r);
        // // if roles android user then verify device id
        // if ($checkUser) {
        //     if ($checkUser->mst_roles_id == 1) {
        //         // checking device id
        //         if (!($r->has('device_id'))) {
        //             $this->return = array_merge($this->return, [
        //                 'status' => false,
        //                 'message' => 'Device ID tidak boleh kosong',
        //                 'code' => 401
        //             ]);
        //         }

        //         // update device id jika belum terisi
        //         if ($checkUser->device_id == '') {
        //             if (!($device_id = (new User)->edit(['device_id' => $r->device_id], $checkUser->id))) {
        //                 // if failed
        //                 $this->return = array_merge($this->return, [
        //                     'status' => false,
        //                     'message' => 'Gagal menyimpan device id',
        //                     'code' => 401
        //                 ]);
        //             } else {
        //                 $this->return = array_merge((array)$this->return, [
        //                     'data' => $device_id->id
        //                 ]);
        //             }
        //         }

        //         $verifyDeviceId = (new User)->validDeviceId($r);
        //         if (empty($verifyDeviceId)) {
        //             $this->return = array_merge($this->return, [
        //                 'status' => false,
        //                 'message' => 'Terdeteksi perubahan perangkat',
        //                 'code' => 401
        //             ]);
        //         }
        //     }
        // }

        if ($this->return['status']) {
            // Login user
            $sql = (new User)->login($r);

            if (isset($sql['error'])) {
                $this->return = array_merge($this->return, [
                    'status' => false,
                    'message' => $sql['error'],
                    'code' => 401
                ]);
            } else {
                $this->return['data'] = $sql;

                // Insert log session
                $users_id = $r->input('users_id', $sql['id'] ?? null); // Ambil dari body atau hasil login
                if ($users_id) {
                    SessionLog::insert([
                        'users_id'   => $users_id,
                        'log'        => 'IN',
                        'time'       => Carbon::now('Asia/Jakarta')->toTimeString(),
                        'date'       => Carbon::now('Asia/Jakarta')->toDateString(),
                        'device'     => ($r->has('device') ? $r->device : 'Mobile'),
                        'created_by' => $users_id,
                    ]);
                }
            }
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function checkToken($token)
    {
        try {
            $data = AccessToken::where('access_token', $token)
            ->pluck('access_token');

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

    public function authOut(Request $r)
    {
        $get_users_id = AccessToken::select('users.id')
            ->join('users', 'access_token.email', '=', 'users.email')
            ->where('access_token', $r->token)
            ->first();
        // Melakukan logout pengguna
        $sql = (new User)->logout($r);

        // Pastikan logout berhasil, jika ada error
        if (isset($sql['error'])) {
            $this->return = array_merge($this->return, [
                'status' => false,
                'message' => $sql['error'],
                'code' => 401
            ]);
        } else {
            $this->return['data'] = $sql;

            // Mencatat log sesi logout jika pengguna berhasil logout
            try {
                SessionLog::insert([
                    'users_id'   => $get_users_id->id,
                    'log'        => 'OUT', 
                    'time'       => Carbon::now('Asia/Jakarta')->toTimeString(),
                    'date'       => Carbon::now('Asia/Jakarta')->toDateString(),
                    'device'     => ($r->has('device') ? $r->device : 'Mobile'),
                    'created_by' => $get_users_id->id, 
                ]);
            } catch (\Exception $e) {
                // Jika ada kesalahan saat mencatat log, tangkap dan tampilkan error
                $this->return = array_merge($this->return, [
                    'status' => false,
                    'message' => 'Gagal mencatat log logout: ' . $e->getMessage(),
                    'code' => 500
                ]);
                return response()->json($this->return, $this->return['code']);
            }
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function checkAuth(Request $r)
    {
        if (!($user = (new AccessToken)->validAccess($r))) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Token tidak ditemukan',
                'code' => 401
            ]);
        } else {
            $this->return = array_merge((array)$this->return, [
                'data' => $user->id
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function valid(Request $r)
    {
        // Validation user token
        if (!($user = (new User)->validToken($r))) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Token tidak sesuai, mohon periksa kembali token yang anda kirimkan',
                'code' => 401
            ]);

            return response()->json($this->return, $this->return['code']);
        }


        // Append new request parameter
        $r->request->add([
            'status' => '1',
            'verified_at' => $this->curTimestamp
        ]);

        if (!($sql = (new User)->edit($r->all(), $user->id))) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Gagal merubah pengguna',
                'code' => 401
            ]);
        } else {
            // generate email password
            $mail = (new Mail)->to($sql->email)
                ->from(env('MAIL_USERNAME'), 'INFO Admin (no-reply)')
                ->subject('[KBP] Email Validated')
                ->body('<h1>Email anda telah divalidasi</h1><br />Nama Pengguna : ' . $sql->username . '<br />Kata sandi anda saat ini adalah : ' . Crypt::decrypt($sql->pwd_hash))
                ->send();

            $this->return = array_merge((array)$this->return, [
                'data' => $sql->id
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }
}
