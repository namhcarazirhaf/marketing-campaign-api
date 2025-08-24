<?php

namespace App\Http\Controllers\Master;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterCustomer, MasterCutoff, MasterWorkhour, MasterCustomerPlacement};
use App\Models\User\{User, UserRoles};
use App\Models\Transaction\{Profiles, Placement, Pic, PlacementDepartemen, SiteBpjs, Lembur};

// get library of process
use Illuminate\Http\Request;
use Exception;

use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use Illuminate\Support\Facades\{DB, Crypt, Log};
use Carbon\Carbon;

class MasterCustomerController extends Controller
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
            // Ambil data dari master customer + cutoff (relasi satu-ke-satu)
            $data = MasterCustomer::leftJoin('mst_cutoff', 'mst_cutoff.customer_code', '=', 'mst_customer.customer_code')
                ->select(
                    'mst_customer.id',
                    'mst_customer.customer_code',
                    'mst_customer.customer_name',
                    'mst_customer.customer_address',
                    'mst_customer.status',
                    'mst_customer.customer_pos_code',
                    'mst_cutoff.cutoff_start',
                    'mst_customer.customer_tipe_company',
                    'mst_cutoff.cutoff_end',
                    'mst_cutoff.cutoff_gaji',
                    'mst_customer.prefix',
                    'mst_customer.unit_code',
                    'mst_customer.visit_status',
                    'mst_customer.customer_latitude',
                    'mst_customer.customer_longitude'
                )
                ->whereNull('mst_customer.deleted_at')
                ->orderByDesc('mst_customer.id')
                ->get();

            foreach ($data as $value) {
                // Ambil data PIC (bisa banyak)
                $value->pic = Pic::select(
                    'users.id',
                    'profiles.profile_name',
                    'profiles.profile_address',
                    'profiles.profile_phone',
                    'users.email',
                    'users.username'
                )
                    ->leftJoin('users', 'users.id', '=', 'pic_list.users_id')
                    ->leftJoin('profiles', 'profiles.users_id', '=', 'pic_list.users_id')
                    ->where('customer_code', $value->customer_code)
                    ->get();

                // Ambil data placement terakhir (jika ada)
                $value->placement = MasterCustomerPlacement::where('customer_code', $value->customer_code)
                    ->latest('id') // ambil yang terbaru
                    ->first();
            }

            if ($data->isNotEmpty()) {
                $this->return = array_merge((array)$this->return, [
                    'data' => $data
                ]);
            } else {
                throw new Exception("Data Kosong");
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'  => false,
                'message' => $err->getMessage(),
                'code'    => 200
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }
    public function showList()
    {
        try {
            // Ambil data dari master customer + cutoff (relasi satu-ke-satu)
            $data = MasterCustomer::select(
                'customer_code',
                'customer_name', 
                'customer_tipe_company',
                'status'
                )
                ->whereNull('deleted_at')
                ->orderByDesc('id')
                ->get();

            foreach ($data as $value) {
                // Ambil data PIC (bisa banyak)
                $value->pic = Pic::select(
                    'users.id',
                    'profiles.profile_name',
                    'profiles.profile_address',
                    'profiles.profile_phone',
                    'users.email',
                    'users.username'
                )
                    ->leftJoin('users', 'users.id', '=', 'pic_list.users_id')
                    ->leftJoin('profiles', 'profiles.users_id', '=', 'pic_list.users_id')
                    ->where('customer_code', $value->customer_code)
                    ->get();

                // Ambil data placement terakhir
                $value->placement = MasterCustomerPlacement::where('customer_code', $value->customer_code)
                    ->oldest('id') 
                    ->select('placement_code', 'customer_placement')
                    ->first();
            }

            if ($data->isNotEmpty()) {
                $this->return = array_merge((array)$this->return, [
                    'data' => $data
                ]);
            } else {
                throw new Exception("Data Kosong");
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'  => false,
                'message' => $err->getMessage(),
                'code'    => 200
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }
    public function showByGaji(Request $request)
    {
        try {
            // get data master customer join users
            $data = MasterCustomer::leftJoin('mst_cutoff', 'mst_cutoff.customer_code', '=', 'mst_customer.customer_code')
                ->select('mst_customer.id', 'mst_customer.customer_code', 'mst_customer.customer_name', 'mst_customer.customer_address', 'mst_customer.status', 'mst_customer.customer_pos_code', 'mst_cutoff.cutoff_start', 'mst_customer.customer_tipe_company', 'mst_cutoff.cutoff_end', 'mst_cutoff.cutoff_gaji', 'mst_customer.prefix', 'mst_customer.unit_code')
                ->where('mst_customer.deleted_at', null)
                ->where('mst_cutoff.cutoff_gaji', $request->cutoff_gaji)
                ->orderBy('mst_customer.id', 'desc')
                ->get();

            foreach ($data as $key => $value) {
                $value->pic = Pic::select('users.id', 'profiles.profile_name', 'profiles.profile_address', 'users.email')
                    ->leftJoin('users', 'users.id', '=', 'pic_list.users_id')
                    ->leftJoin('profiles', 'profiles.users_id', '=', 'pic_list.users_id')
                    ->where('customer_code', $value->customer_code)
                    ->get();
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
    public function showUMP()
    {
        try {
            // get data master customer join users
            $data = MasterCustomer::leftJoin('site_bpjs', 'site_bpjs.customer_code', '=', 'mst_customer.customer_code')
                ->leftJoin('lembur', 'lembur.customer_code', '=', 'mst_customer.customer_code')
                ->select('mst_customer.id', 'mst_customer.customer_code', 'mst_customer.customer_name')
                ->whereNull('mst_customer.deleted_at')
                ->where(function ($query) {
                    $query->where('site_bpjs.tipe_potongan', "upah minimum")
                        ->orWhere('lembur.jenis_lembur', "ump");
                })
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

    public function getByCustomerCode($customer_code)
    {
        try {
            // get data master customer by id
            $data = MasterCustomer::leftJoin('mst_cutoff', 'mst_cutoff.customer_code', '=', 'mst_customer.customer_code')
                ->select('mst_customer.id', 'mst_customer.customer_code', 'mst_customer.customer_name', 'mst_customer.customer_address', 'mst_customer.status', 'mst_customer.customer_pos_code', 'mst_cutoff.cutoff_start', 'mst_customer.customer_tipe_company', 'mst_cutoff.cutoff_end', 'mst_cutoff.cutoff_gaji', 'mst_customer.prefix', 'mst_customer.unit_code')
                ->where('mst_customer.deleted_at', null)
                ->where('mst_customer.customer_code', $customer_code)
                ->orderBy('mst_customer.id', 'desc')
                ->get();

            foreach ($data as $key => $value) {
                $value->pic = Pic::select('users.id', 'profiles.profile_name', 'profiles.profile_address', 'users.email')
                    ->leftJoin('users', 'users.id', '=', 'pic_list.users_id')
                    ->leftJoin('profiles', 'profiles.users_id', '=', 'pic_list.users_id')
                    ->where('customer_code', $value->customer_code)
                    ->get();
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

    public function getKFTD()
    {
        try {
            // get data master customer join users
            $data = MasterCustomer::leftJoin('mst_cutoff', 'mst_cutoff.customer_code', '=', 'mst_customer.customer_code')
                ->select('mst_customer.id', 'mst_customer.customer_code', 'mst_customer.customer_name', 'mst_customer.customer_address', 'mst_customer.status', 'mst_customer.customer_pos_code', 'mst_cutoff.cutoff_start', 'mst_customer.customer_tipe_company', 'mst_cutoff.cutoff_end', 'mst_cutoff.cutoff_gaji', 'mst_customer.prefix', 'mst_customer.unit_code')
                ->where('mst_customer.deleted_at', null)
                ->where('mst_customer.visit_status', 1)
                ->orderBy('mst_customer.id', 'desc')
                ->get();

            foreach ($data as $key => $value) {
                $value->pic = Pic::select('users.id', 'profiles.profile_name', 'profiles.profile_address', 'users.email')
                    ->leftJoin('users', 'users.id', '=', 'pic_list.users_id')
                    ->leftJoin('profiles', 'profiles.users_id', '=', 'pic_list.users_id')
                    ->where('customer_code', $value->customer_code)
                    ->get();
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

    public function add(Request $r)
    {
        // Validation code exists
        if ((new MasterCustomer)->isExists($r)) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Kode atau nama telah terdaftar',
                'code' => 401
            ]);

            return response()->json($this->return, $this->return['code']);
        }

        $newCustomer = [
            'customer_code' => $r->customer_code,
            'customer_name' => $r->customer_name,
            'customer_address' => $r->customer_address,
            'customer_pos_code' => $r->customer_pos_code,
            'customer_tipe_company' => $r->customer_tipe_company,
            // 'customer_latitude' => $r->customer_latitude,
            // 'customer_longitude' => $r->customer_longitude,
            'unit_code' => $r->unit_code,
            'status' => $r->status,
            'prefix' => $r->prefix,
            'created_by' => $r->created_by,
        ];

        DB::beginTransaction(); // Start a database transaction

        try {
            // Insert the new customer
            if (!($id = (new MasterCustomer)->add($newCustomer))) {
                // if not inserted
                $this->return = array_merge((array)$this->return, [
                    'status' => false,
                    'message' => 'Failed to add new customer',
                    'code' => 400
                ]);
                DB::rollback(); // Rollback transaction if customer insert failed
                return response()->json($this->return, $this->return['code']);
            }

            // Insert MasterCustomerPlacement
            if (!empty($r->customer_placement)) {
                $customerPlacement = [
                    'customer_code' => $r->customer_code,
                    'placement_code' => $this->getCodePlacement(), // Ensure this method returns a valid placement code
                    'customer_placement' => $r->customer_placement,
                    'status' => 1,
                    'created_by' => $r->created_by
                ];

                if (!(new MasterCustomerPlacement)->add($customerPlacement)) {
                    DB::rollback(); // Rollback transaction if placement insertion fails
                    $this->return = array_merge((array)$this->return, [
                        'status' => false,
                        'message' => 'Failed to add placement for customer',
                        'code' => 400
                    ]);
                    return response()->json($this->return, $this->return['code']);
                }
            }

            if ($r->cutoff_start != null && $r->cutoff_end != null) {
                $cutoff = [
                    'customer_code' => $r->customer_code,
                    'cutoff_start' => $r->cutoff_start,
                    'cutoff_end' => $r->cutoff_end,
                    'cutoff_gaji' => $r->cutoff_gaji,
                    'created_by' => $r->created_by
                ];

                $save = (new MasterCutoff)->add($cutoff);
            }

            // Handle other data related to PIC, Profile, and User Roles as needed
            if (count($r->pic) > 0) {
                foreach ($r->pic as $key => $value) {
                    $token = md5($this->curTimestamp);
                    array_push(
                        $value,
                        $value['pwd_hash'] = Crypt::encrypt(substr($token, 0, 8)),
                        $value['verified_token'] = md5($token),
                        $value['created_by'] = $r->created_by,
                        $value['customer_code'] = $r->customer_code
                    );

                    $id = (new User)->add([
                        'email' => $value['email'],
                        'username' => $value['username'],
                        'pwd_hash' => $value['pwd_hash'],
                        'verified_token' => $value['verified_token'],
                        'created_by' => $value['created_by'],
                        'device_id' => '',
                        'status' => 0,
                    ]);

                    if ($id) {
                        $pic = [
                            'users_id' => $id,
                            'customer_code' => $value['customer_code'],
                            'status' => 1,
                            'created_by' => $value['created_by']
                        ];
                        $save = (new Pic)->add($pic);
                    }
                    // check profile post
                    if ($value['nik'] != null) {
                        $profile = array(
                            'users_id' => $id,
                            'nik' => $value['nik'],
                            'profile_name' => $value['profile_name'],
                            'profile_gender' => '',
                            'profile_address' => $value['profile_address'],
                            'profile_phone' => $value['profile_phone'],
                            'profile_phone2' => '',
                            'remaining_leave' => 0,
                            'created_by' => $value['created_by']
                        );
                        $save = (new Profiles)->add($profile);
                    }

                    // check placement customer post
                    if ($value['customer_code'] != null) {
                        $customer = array(
                            'users_id' => $id,
                            'customer_code' => $value['customer_code'],
                            'created_by' => $value['created_by']
                        );
                        $save = (new Placement)->add($customer);
                    }
                    // check role access post
                    if ($value['nik'] != null) {
                        // if not exists
                        $userRole = array(
                            'users_id' => $id,
                            'mst_roles_id' => 4,
                            'created_by' => $value['created_by']
                        );
                        $save = (new UserRoles)->add($userRole);
                    }
                }
            }

            // Commit transaction if all operations are successful
            DB::commit();

            // if success
            $this->return = array_merge((array)$this->return, [
                'data' => $id
            ]);
        } catch (\Exception $e) {
            DB::rollback(); // Ensure rollback on exception
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Error: ' . $e->getMessage(),
                'code' => 500
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function uploadCustomer(Request $r)
    {
        unset($r['userAccess']);
        unset($r['appAccess']);
        unset($r['auth']);
        DB::beginTransaction();

        foreach ($r->post() as $key => $value) {
            // if ((new MasterCustomer)->isExists($value)) {
            //     $this->return = array_merge((array)$this->return, [
            //         'status' => false,
            //         'message' => 'Kode atau nama telah terdaftar',
            //         'code' => 401
            //     ]);

            //     return response()->json($this->return, $this->return['code']);
            // }

            $newCustomer = [
                'customer_code' => $this->getCode(),
                'unit_code' => $value['unit_code'],
                'customer_name' => $value['customer_name'],
                'customer_address' => $value['customer_address'],
                'customer_pos_code' => $value['customer_pos_code'],
                'customer_tipe_company' => $value['customer_tipe_company'],
                'prefix' => $value['prefix'],
                'status' => 1,
                'created_by' => $value['created_by'],
            ];

            $id = (new MasterCustomer)->add($newCustomer);

            if (!$id) {
                DB::rollback();
                $this->return = array_merge((array)$this->return, [
                    'status' => false,
                    'message' => 'Gagal Menambahkan Pelanggan',
                    'code' => 400
                ]);

                return response()->json($this->return, $this->return['code']);
            }

            if (!empty($value['cutoff_start']) && !empty($value['cutoff_end'] && !empty($value['cutoff_gaji']))) {
                $cutoff = [
                    'customer_code' => $newCustomer['customer_code'],
                    'cutoff_start' => $value['cutoff_start'],
                    'cutoff_gaji' => $value['cutoff_gaji'],
                    'cutoff_end' => $value['cutoff_end'],
                    'created_by' => $value['created_by']
                ];

                if (!(new MasterCutoff)->add($cutoff)) {
                    DB::rollback();
                    $this->return = array_merge((array)$this->return, [
                        'status' => false,
                        'message' => 'Gagal Menambahkan Cutoff',
                        'code' => 400
                    ]);

                    return response()->json($this->return, $this->return['code']);
                }
            }

            if (!empty($value['customer_placement'])) {
                $customerPlacement = [
                    'customer_code' => $newCustomer['customer_code'],
                    'placement_code' => $this->getCodePlacement(),
                    'customer_placement' => $value['customer_placement'],
                    'status' => 1,
                    'created_by' => $value['created_by']
                ];

                if (!(new MasterCustomerPlacement)->add($customerPlacement)) {
                    DB::rollback();
                    $this->return = array_merge((array)$this->return, [
                        'status' => false,
                        'message' => 'Gagal Menambahkan Placement',
                        'code' => 400
                    ]);

                    return response()->json($this->return, $this->return['code']);
                }
            }
        }

        DB::commit();
        $this->return = array_merge((array)$this->return, [
            'status' => true,
            'message' => 'Data berhasil diunggah',
            'code' => 200
        ]);

        return response()->json($this->return, $this->return['code']);
    }

    public function editCustomer(Request $r)
    {
        DB::beginTransaction();

        try {
            // 1. Update data customer utama
            $customer = MasterCustomer::where('customer_code', $r->customer_code)->first();

            if (!$customer) {
                return response()->json([
                    'status' => false,
                    'message' => 'Customer not found',
                    'code' => 404
                ]);
            }

            $customer->update([
                'customer_name' => $r->customer_name,
                'customer_address' => $r->customer_address,
                'status' => $r->status,
                'customer_pos_code' => $r->customer_pos_code,
                'cutoff_start' => $r->cutoff_start,
                'cutoff_end' => $r->cutoff_end,
                'cutoff_gaji' => $r->cutoff_gaji,
                'prefix' => $r->prefix,
                'unit_code' => $r->unit_code,
                'customer_placement' => $r->customer_placement,
                'customer_latitude' => $r->customer_latitude,
                'customer_longitude' => $r->customer_longitude,
                'updated_by' => $r->updated_by
            ]);

            // 2. Update PIC dan Profil
            foreach ($r->pic as $picData) {
                // Debugging log untuk mengecek data ID
                if (empty($picData['id'])) {
                    Log::warning('PIC ID kosong: ' . json_encode($picData));
                    continue; // Skip jika PIC ID kosong
                }

                $user = User::find($picData['id']);

                // Log jika user tidak ditemukan
                if (!$user) {
                    Log::warning('User dengan ID ' . $picData['id'] . ' tidak ditemukan');
                    continue; // Skip jika user tidak ada
                }

                // Update email jika ada
                if (!empty($picData['email'])) {
                    $user->email = $picData['email'];
                    $user->save();
                }

                // Cek dan update profil jika ada
                $profile = Profiles::where('users_id', $user->id)->first();

                if ($profile) {
                    // Update profil
                    $profile->update([
                        'profile_name' => $picData['profile_name'] ?? $profile->profile_name,
                        'profile_address' => $picData['profile_address'] ?? $profile->profile_address,
                        'profile_phone' => $picData['profile_phone'] ?? $profile->profile_phone
                    ]);
                } else {
                    // Insert profil baru jika tidak ditemukan
                    Profiles::create([
                        'users_id' => $user->id,
                        'profile_name' => $picData['profile_name'] ?? '',
                        'profile_address' => $picData['profile_address'] ?? '',
                        'profile_phone' => $picData['profile_phone'] ?? '',
                        'profile_gender' => '',
                        'remaining_leave' => 0,
                        'created_by' => $r->updated_by
                    ]);
                }

                // Cek dan update PIC
                $pic = Pic::where('users_id', $user->id)
                    ->where('customer_code', $r->customer_code)
                    ->first();

                if (!$pic) {
                    Pic::create([
                        'users_id' => $user->id,
                        'customer_code' => $r->customer_code,
                        'status' => 1,
                        'created_by' => $r->updated_by
                    ]);
                }
            }

            DB::commit();
            return response()->json([
                'status' => true,
                'message' => 'Customer updated successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            Log::error($e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Error: ' . $e->getMessage(),
                'code' => 500
            ]);
        }
    }

    public function ExportExcel()
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');
        try {
            // worksheet 1
            $spreadSheet = new Spreadsheet();
            $spreadSheet->getActiveSheet()->getDefaultColumnDimension()->setWidth(20);
            $spreadSheet->getActiveSheet()->setCellValue('A1', 'kode_perusahaan');
            $spreadSheet->getActiveSheet()->setCellValue('B1', 'nama_perusahaan');
            $spreadSheet->getActiveSheet()->setCellValue('C1', 'Alamat');
            $spreadSheet->getActiveSheet()->setCellValue('D1', 'Lokasi Kerja');
            $spreadSheet->getActiveSheet()->setCellValue('E1', 'Prefix');
            $spreadSheet->getActiveSheet()->setCellValue('F1', 'tanggal_mulai_cut_off');
            $spreadSheet->getActiveSheet()->setCellValue('G1', 'tanggal_selesai_cut_off');
            $spreadSheet->getActiveSheet()->setCellValue('H1', 'tanggal_gaji');

            // // worksheet 2
            // $sheet_2 = $spreadSheet->createSheet();
            // $sheet_2->setTitle("Master Customer");

            // // master jadwal pada customer tersebut
            // $sheet_2->setCellValue('A1', 'LIST PERUSAHAAN');
            // $sheet_2->setCellValue('A2', 'Nama Perusahaan');
            // $sheet_2->setCellValue('B2', 'Prefix');
            // $sheet_2->setCellValue('D2', 'Kode Departemen');
            // $sheet_2->setCellValue('E2', 'Nama Departemen');
            // $sheet_2->setCellValue('G2', 'Role Akses');



            // check folder is exists
            if (!File::isDirectory(base_path('public/excel'))) {
                // if not exists then create folder
                File::makeDirectory(base_path('public/excel'));
            }

            if (!File::isDirectory(base_path('public/excel/customers'))) {
                File::makeDirectory(base_path('public/excel/customers'));
            }

            $Excel_writer = new Xls($spreadSheet);
            $path = base_path('public/excel/customers/') . 'template_customer.xls';
            $Excel_writer->save($path);
            // exit();
        } catch (Exception $e) {
            return;
        }
    }

    public function exportData(Request $r)
    {

        // export excel
        $this->ExportExcel();
        // setup filename
        $this->return = array_merge((array)$this->return, [
            'data' => url('excel/customers/template_customer.xls')
        ]);

        return response()->json($this->return, $this->return['code']);
    }



    public function edit(Request $r)
    {
        // validation input
        $this->validate($r, [
            'id' => 'required',
            'customer_code' => 'required',
            'customer_name' => 'required',
            'customer_address' => 'required',
            'updated_by' => 'required',
        ]);

        try {
            $update = [
                'customer_code' => $r->customer_code,
                'customer_name' => $r->customer_name,
                'customer_address' => $r->customer_address,
                'customer_pos_code' => $r->customer_pos_code,
                'prefix' => $r->prefix,
                'status' => $r->status,
                'updated_by' => $r->updated_by
            ];
            if (!($sql = (new MasterCustomer)->edit($update, $r->id))) {
                // if failed
                throw new Exception("Gagal Menyimpan Data");
            } else {
                if ($r->has('cutoff_start')) {
                    (new MasterCutoff)->edit([
                        'cutoff_start' => $r->cutoff_start,
                        'cutoff_end' => $r->cutoff_end,
                    ], $r->id);
                }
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
        if (!($sql = (new MasterCustomer)->del($r->id))) {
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

        $count = MasterCustomer::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'MC' . $kode;
        } else {
            return 'MC' . $kode;
        }
    }

    public function getCodePlacement()
    {
        $kode =  '001';

        $count = MasterCustomerPlacement::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'PLC' . $kode;
        } else {
            return 'PLC' . $kode;
        }
    }
}
