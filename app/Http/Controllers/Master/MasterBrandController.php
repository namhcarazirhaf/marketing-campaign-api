<?php

namespace App\Http\Controllers\Master;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterBrand};

// get library of process
use Illuminate\Http\Request;;

use Exception;
use DB;
use DateTime;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;



class MasterBrandController extends Controller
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

    public function add(Request $r)
    {
        try {
            if ($r->hasFile('image')) {
                $file = $r->file('image');

                // Gunakan nama unik agar tidak tertimpa
                $filename = time() . '_' . $file->getClientOriginalName();

                // Folder tujuan
                $destination = base_path('public/brand');

                // Pindahkan file ke folder tujuan
                $upload = $file->move($destination, $filename);

                if ($upload) {
                    $id = (new MasterBrand)->add([
                        'brand_name' => $r->brand_name,
                        'filename_img' => $filename,
                        'created_by' => 1
                    ]);
                    if (!$id) {
                        throw new Exception("Gagal Mengupload Data Brand");
                    } else {
                        $this->return = array_merge((array)$this->return, [
                            'data' => $id
                        ]);
                    } 
                } else {
                    throw new Exception("Gagal Mengupload Gambar");
                }
            } else {
                throw new Exception("Error Processing Request", 1);
            }
        } catch (\Exception $e) {
            $this->return = array_merge((array)$this->return, [
                'status'    => false,
                'message'   => $err->getMessage(),
                'code'      => 200
            ]);
        }
        return response()->json($this->return, $this->return['code']);
    }

    public function show()
    {
        $data = MasterBrand::whereNull('deleted_at')->selectRaw('id, brand_name, filename_img')->get();

        $baseUrl = env('APP_URL') . ':8080' . '/brand/'; // ex: http://localhost:8080/brand/

        // $data->transform(function ($item) use ($baseUrl) {
        //     $item->image_url = $baseUrl . $item->filename_img;
        //     return $item;
        // });
        $dataAll = [];
        foreach ($data as $key => $value) {
            $dataAll [] = [
                'id' => $value['id'],
                'brand_name' => strtoupper($value['brand_name']),
                'image_url' => $baseUrl . $value->filename_img,
            ];
        }

        return response()->json([
            'status' => true,
            'message' => 'Berhasil',
            'data' => $dataAll,
            'code' => 200
        ]);
    }


    public function postBrand(Request $r)
    {
        try {   
            if (!($id = (new MasterBrand)->add($r->all()))) {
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

    public function deleteBrand(Request $r)
    {
        try {
            $dateTime = new DateTime();
            $now = $dateTime->format('Y-m-d H:i:s');

            $id = $r->id;
            $del = MasterBrand::where('id', $id)->update([
                'deleted_by' => $r->deleted_by,
                'deleted_at' => $now
            ]);

            if (!$del) {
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
    
    
}
