<?php

namespace App\Http\Controllers\Master;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterPPH21, MasterPTKP};

// get library of process
use Illuminate\Http\Request;;
use Exception;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;



class MasterPph21Controller extends Controller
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
            $data = MasterPPH21::leftjoin('mst_ptkp', 'mst_ptkp.kode_ptkp', '=', 'mst_ter_pph21.kategori')
            ->select('mst_ptkp.mariage_status', 'mst_ptkp.kode_ptkp', 'mst_ter_pph21.kategori', 'mst_ter_pph21.tarif_pajak', 'mst_ter_pph21.tarif_minimal', 'mst_ter_pph21.tarif_maksimal')
            ->where('mst_ter_pph21.deleted_at', null)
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

    public function showPtkp()
    {
        try {
            // get data master customer join users
            $data = MasterPTKP::orderBy('id', 'desc')->where('deleted_at', null)->get();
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

    public function getCategoryPtkp($category)
    {
        try {
            // get data users
            $data = User::leftjoin('profiles', 'profiles.users_id', '=', 'users.id')
                ->leftjoin('mst_ptkp', 'mst_ptkp.mariage_status', '=', 'profiles.mariage_status')                
                ->select('users.id', 'users.status', 'profiles.profile_name', 'profiles.mariage_status', 'mst_ptkp.kode_ptkp')
                ->where('users.id', $category)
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

    public function getById($id)
    {
        try {
            // get data master customer by id
            $data = MasterBank::find($id);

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

    public function ExportExcel()
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');
        try {
            // worksheet 1
            $spreadSheet = new Spreadsheet();
            $spreadSheet->getActiveSheet()->getDefaultColumnDimension()->setWidth(20);
            $spreadSheet->getActiveSheet()->setCellValue('A1', 'kategori');
            $spreadSheet->getActiveSheet()->setCellValue('B1', 'tarif_minimal');
            $spreadSheet->getActiveSheet()->setCellValue('C1', 'tarif_maksimal');
            $spreadSheet->getActiveSheet()->setCellValue('D1', 'tarif_pajak');
            
            

            // check folder is exists
            if (!File::isDirectory(base_path('public/excel'))) {
                // if not exists then create folder
                File::makeDirectory(base_path('public/excel'));
            }

            if (!File::isDirectory(base_path('public/excel/pph21'))) {
                File::makeDirectory(base_path('public/excel/pph21'));
            }

            $Excel_writer = new Xls($spreadSheet);
            $path = base_path('public/excel/pph21/') . 'template_pph21.xls';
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
            'data' => url('excel/pph21/template_pph21.xls')
        ]);

        return response()->json($this->return, $this->return['code']);
    }

    public function add(Request $r)
    {      

        try {
            if (!($id = (new MasterPPH21)->add($r->all()))) {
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
            'id' => '',
            'bpjs_code' => '',
            'departemen_name' => '',
            'updated_by' => 'required',
        ]);

        try {
            if (!($sql = (new MasterBank)->edit($r->all(), $r->id))) {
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

    public function uploadPph21(Request $r)
        {
            unset($r['userAccess']);
            unset($r['appAccess']);
            unset($r['auth']);
            DB::beginTransaction();
            
            foreach ($r->post() as $key => $value) {               
                
                $newPph21 = [     
                    'kategori' => $value['kategori'],
                    'tarif_minimal' => $value['tarif_minimal'],
                    'tarif_maksimal' => $value['tarif_maksimal'],                    
                    'tarif_pajak' => $value['tarif_pajak'],                    
                    'created_by' => $value['created_by'],
                ];

                $id = (new MasterPPH21)->add($newPph21);

                if (!$id) {
                    DB::rollback();
                    $this->return = array_merge((array)$this->return, [
                        'status' => false,
                        'message' => 'Gagal Menambahkan Pelanggan',
                        'code' => 400
                    ]);

                    return response()->json($this->return, $this->return['code']);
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

    public function delete(Request $r)
    {
        // proses soft delete
        if (!($sql = (new MasterBank)->del($r->id))) {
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

        $count = MasterBank::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'BPJS' . $kode;
        } else {
            return 'BPJS' . $kode;
        }
    }
}
