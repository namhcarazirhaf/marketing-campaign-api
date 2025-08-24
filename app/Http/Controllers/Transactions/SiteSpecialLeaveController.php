<?php

namespace App\Http\Controllers\Transactions;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterSpeacialLeave};
use App\Models\Transaction\{SiteSpecialLeave};

// get library of process
use Illuminate\Http\Request;;
use Exception;

use Illuminate\Support\Carbon;

class SiteSpecialLeaveController extends Controller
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
            // get data cuti by id user
            $data = SiteSpecialLeave::where('deleted_at', null)
                ->get();

            if (count($data) > 0) {
                $this->return = array_merge((array)$this->return, [
                    'status'    => true,
                    'data'      => $data,
                    'code'      => 200
                ]);
            } else {
                throw new Exception("Data Kosong");
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'    => true,
                'message'   => $err->getMessage(),
                'code'      => 200
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function getByCustomerCode($customer_code)
    {
        try {
            // get data cuti by id user
            $data = SiteSpecialLeave::selectRaw('site_special_leave.id, msl.leave_code, msl.leave_name, site_special_leave.duration')
                ->leftJoin('mst_special_leave as msl', 'msl.leave_code', '=', 'site_special_leave.leave_code')
                ->leftJoin('mst_customer as msc', 'msc.customer_code', '=', 'site_special_leave.customer_code')
                ->where('site_special_leave.customer_code', $customer_code)
                ->where('site_special_leave.deleted_at', null)
                ->orderBy('msl.leave_name', 'asc')
                ->get();

            if (count($data) > 0) {
                $this->return = array_merge((array)$this->return, [
                    'status'    => true,
                    'data'      => $data,
                    'code'      => 200
                ]);
            } else {
                throw new Exception("Data Kosong");
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'    => false,
                'message'   => $err->getMessage(),
                'code'      => 400
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function getDurationByCode(Request $r)
    {
        try {
            // get data cuti by id user
            $data = SiteSpecialLeave::selectRaw('site_special_leave.id, msl.leave_code, msl.leave_name, site_special_leave.duration')
                ->leftJoin('mst_special_leave as msl', 'msl.leave_code', '=', 'site_special_leave.leave_code')
                ->leftJoin('mst_customer as msc', 'msc.customer_code', '=', 'site_special_leave.customer_code')
                ->where('site_special_leave.customer_code', $r->customer_code)
                ->where('site_special_leave.leave_code', $r->leave_code)
                ->where('site_special_leave.deleted_at', null)
                ->orderBy('msl.leave_name', 'asc')
                ->get();

            if (count($data) > 0) {
                $this->return = array_merge((array)$this->return, [
                    'status'    => true,
                    'data'      => $data,
                    'code'      => 200
                ]);
            } else {
                throw new Exception("Data Kosong");
            }
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'    => false,
                'message'   => $err->getMessage(),
                'code'      => 400
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function add(Request $r)
    {
        foreach ($r->leave_form as $key => $value) {
            $data[] = [
                'customer_code' => $r->customer_code,
                'leave_code'    => $value['leave_code']['code'],
                'duration'      => $value['duration'],
                'created_by'    => $r->created_by,
                'created_at'    => Carbon::now()
            ];
        }

        if (!($id = (new SiteSpecialLeave)->insert($data))) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Gagal menambahkan data',
                'code' => 401
            ]);
        } else {
            $this->return = array_merge((array)$this->return, [
                'data'  => $id
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function edit(Request $r)
    {
        if (!($id = (new SiteSpecialLeave)->edit($r->all(), $r->id))) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'Gagal mengubah data',
                'code' => 401
            ]);
        } else {
            $this->return = array_merge((array)$this->return, [
                'data'  => $id
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }
}
