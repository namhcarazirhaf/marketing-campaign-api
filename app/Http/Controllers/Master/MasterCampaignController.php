<?php

namespace App\Http\Controllers\Master;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Master\{MasterCampaign};
use App\Models\Transaction\{CampaignReport, BroadcastCampaign, AreaSalesManager, AreaSalesSupervisor};

// get library of process
use Illuminate\Http\Request;;

use Exception;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;



class MasterCampaignController extends Controller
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
            unset($r['userAccess']);
            unset($r['appAccess']);
            unset($r['auth']);
            if ($r->hasFile('image')) {
                $file = $r->file('image');

                // Gunakan nama unik agar tidak tertimpa
                $filename = time() . '_' . $file->getClientOriginalName();

                // Folder tujuan
                $destination = base_path('public/campaign');

                // Pindahkan file ke folder tujuan
                $upload = $file->move($destination, $filename);

                if ($upload) {
                    $id = (new MasterCampaign)->add([
                        'campaign_code' => $this->getCampaignCode(),
                        'campaign_tipe' => $r->campaign_tipe,
                        'campaign_name' => $r->campaign_name,
                        'campaign_description' => $r->campaign_description,
                        'campaign_img' => $filename,
                        'campaign_brand' => $r->campaign_brand,
                        'campaign_status' => 1,
                        'campaign_store' => $r->campaign_store,
                        'created_by' => $r->created_by,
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
                'message'   => $e->getMessage(),
                'code'      => 200
            ]);
        }
        return response()->json($this->return, $this->return['code']);
    }

    public function show()
    {
        $data = MasterCampaign::whereNull('deleted_at')->selectRaw('
        id,
        campaign_tipe,
        campaign_code,
        campaign_name,
        campaign_description,
        campaign_img,
        campaign_brand,
        campaign_store,
        campaign_status
        ')
        ->orderBy('campaign_status', 'desc')
        ->get();

        $baseUrl = env('APP_URL') . ':8080' . '/campaign/'; // ex: http://localhost:8080/brand/

        // $data->transform(function ($item) use ($baseUrl) {
        //     $item->image_url = $baseUrl . $item->filename_img;
        //     return $item;
        // });
        $dataAll = [];
        foreach ($data as $key => $value) {
            $dataAll [] = [
                'image_url' => $baseUrl . $value->campaign_img,

                'id' => $value['id'],
                'campaign_tipe' => $value['campaign_tipe'],
                'campaign_code' => $value['campaign_code'],
                'campaign_name' => strtoupper($value['campaign_name']),
                'campaign_description' => $value['campaign_description'],
                'campaign_img' => $value['campaign_img'],
                'campaign_brand' => $value['campaign_brand'],
                'campaign_store' => $value['campaign_store'],
                'campaign_status' => $value['campaign_status']
            ];
        }

        return response()->json([
            'status' => true,
            'message' => 'Berhasil',
            'data' => $dataAll,
            'code' => 200
        ]);
    }

    public function addCampaign(Request $r)
    {
        try {
            $campaign_code = $this->getCampaignCode();
            $post = (new MasterCampaign)->add([
                'campaign_code' => $campaign_code,
                'campaign_name' => $r->campaign_name,
                'campaign_description' => $r->campaign_description,
                'campaign_img' => $r->campaign_img,
                'campaign_brand' => $r->campaign_brand,
                'campaign_status' => 1,
                'created_by' => $r->created_by
            ]);

            if (!$post) {
                throw new Exception("Gagal Menambahkan Data");
            } else {
                $this->return = array_merge((array)$this->return, [
                    'data' => $post
                ]);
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

    public function ubahStatus(Request $r)
    {
        try {
            $status = (int)$r->status;

             if ($status === 1) {
                $campaignStatus = 0;
            } else {
                $campaignStatus = 1;
            }

            $update = MasterCampaign::where('id', $r->id)->update([
                'campaign_status' => $campaignStatus,
                'updated_by' => $r->updated_by
            ]);

            // return $update;

            if (!$update) {
                throw new Exception("Gagal Mengubah Data");
            } else {
                $this->return = array_merge((array)$this->return, [
                    'data' => $update
                ]);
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
    public function getCampaignCode()
    {
        $kode =  '001';

        $count = MasterCampaign::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'CPG' . $kode;
        } else {
            return 'CPG' . $kode;
        }
    }

    // broadcast campaign
    public function getBroadcastCode()
    {
        $kode =  '001';

        $count = BroadcastCampaign::count();

        if ($count > 0) {
            $kode = str_pad($kode + $count, 3, '0', STR_PAD_LEFT);
            return 'BRC' . $kode;
        } else {
            return 'BRC' . $kode;
        }
    }

    public function broadcastCampaign(Request $r)
    {
        unset($r['userAccess']);
        unset($r['appAccess']);
        unset($r['auth']);

        try {
            $data = $r->post();
            foreach ($data as $key => $value) {
                $exits = BroadcastCampaign::whereNull('deleted_at')
                ->where('campaign_code', $value['campaign_code'])
                ->where('start_periode', $value['start_date'])
                ->where('end_periode', $value['end_date'])
                ->where('cabang_code', $value['cabang_code'])
                ->where('channel_code', $value['channel_code'])
                ->first();

                if (!$exits) {
                    $broadcast = [
                        'broadcast_code' => $this->getBroadcastCode(),
                        'campaign_code' => $value['campaign_code'],
                        'start_periode' => $value['start_date'],
                        'end_periode' => $value['end_date'],
                        'cabang_code' => $value['cabang_code'],
                        'channel_code' => $value['channel_code'],
                        'created_by' => $value['created_by']
                    ];
                    // insert data ke broadcast campaign
                    $id = (new BroadcastCampaign)->add($broadcast);

                    if (!$id) {
                        throw new Exception("Gagal Menambahkan Data Broadcast!");
                    } else {
                        $this->return = array_merge((array)$this->return, [
                            'data' => $id
                        ]);
                        $now = Carbon::now()->format('Y-m-d H:i:s');
                        $start = $value['start_date'];
                        $end = $value['end_date'];

                        // Konversi semua ke objek Carbon untuk perbandingan
                        $nowTime = Carbon::createFromFormat('Y-m-d H:i:s', $now);
                        $startTime = Carbon::createFromFormat('Y-m-d H:i:s', $start);
                        $endTime = Carbon::createFromFormat('Y-m-d H:i:s', $end);
                        $periode_status = ($nowTime->between($startTime, $endTime)) ? 1 : 0;

                    
                        $report = (new CampaignReport)->add([
                            'broadcast_code' => $broadcast['broadcast_code'],
                            'periode_status' => $periode_status,
                            'sales_response' => 0,
                            'created_by' => $value['created_by'],
                        ]);

                        if (!$report) {
                            throw new Exception("Gagal Menambahkan Data Report");
                        }
                    }
                }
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

    // get data campaign mobile
    public function getCampaignByAss(Request $r)
    {   
        $isASM = AreaSalesManager::where('users_id', $r->users_id)->where('asm_status', 1)->first();
        if (!$isASM) {
            $manager = 0;
            $salesman = AreaSalesSupervisor::where('users_id', $r->users_id)
            ->selectRaw('cabang_code, channel_code')
            ->get();
        } else {
            $manager = 1;
            $salesman = AreaSalesSupervisor::join('mst_cabang as mc', 'mc.cabang_code', '=', 'area_sales_supervisor.cabang_code')
            ->join('mst_area as ma', 'ma.area_code', '=', 'mc.area_code')
            ->join('area_sales_manager as asm', 'asm.area_code', '=', 'ma.area_code')
            ->selectRaw('
                area_sales_supervisor.cabang_code,
                area_sales_supervisor.channel_code
            ')
            ->where('asm.users_id', $isASM->users_id)
            ->get();
        }

        $allCampaign = [];
        $belumDibaca = 0;


        foreach ($salesman as $value) {
            $campaigns = BroadcastCampaign::join('mst_campaign as campaign', 'campaign.campaign_code', '=', 'campaign_broadcast.campaign_code')
            ->Join('campaign_report as report', 'report.broadcast_code', '=', 'campaign_broadcast.broadcast_code')
            ->Join('mst_channel as channel', 'channel.channel_code', '=', 'campaign_broadcast.channel_code')
            ->join('mst_cabang as cabang', 'cabang.cabang_code', '=', 'campaign_broadcast.cabang_code')
            ->where('campaign_broadcast.cabang_code', $value['cabang_code'])
            ->where('campaign_broadcast.channel_code', $value['channel_code'])
            ->whereNull('campaign_broadcast.deleted_at')
            ->whereNull('campaign.deleted_at')
            ->selectRaw('
                campaign_broadcast.broadcast_code,
                campaign_broadcast.cabang_code,
                channel.channel_code,
                campaign_broadcast.start_periode,
                campaign_broadcast.end_periode,
                cabang.cabang_name,
                campaign.campaign_tipe,
                campaign.campaign_name,
                campaign.campaign_description,
                campaign.campaign_img,
                campaign.campaign_brand,
                campaign.campaign_store,
                campaign.campaign_status,
                report.periode_status,
                report.sales_response
            ')
            ->get();
            foreach ($campaigns as $c) {
                $bulanMulai = Carbon::parse($c->end_periode)->format('Y-m');
                $bulanSelesai = Carbon::parse($c->end_periode)->format('Y-m');
                $bulan = $r->periode;

                if ($bulanMulai === $bulan || $bulanSelesai === $bulan) {
                    $start_periode = Carbon::parse($c->start_periode);
                    $end_periode = Carbon::parse($c->end_periode);
                    $now = Carbon::now();

                    if ($now->lt($start_periode)) {
                        $periode_status = 'akan datang';
                        $bolehBaca = 0;
                        $tampilPeriode = $start_periode->format('Y-m-d');
                    } elseif ($now->between($start_periode, $end_periode)) {
                        $periode_status = 'sedang berjalan';
                        $bolehBaca = 1;
                        $tampilPeriode = $end_periode->format('Y-m-d');
                    } elseif ($now->gt($end_periode)) {
                        $periode_status = 'SELESAI';
                        $bolehBaca = 0;
                        $tampilPeriode = $start_periode->format('Y-m-d') . $end_periode->format('Y-m-d');
                    }

                    $baseUrl = env('APP_URL') . ':8080' . '/campaign/';
                    $allCampaign[] = [
                        'manager'              => $manager,
                        'broadcast_code'       => $c->broadcast_code,
                        'cabang_code'          => $c->cabang_code,
                        'cabang_name'          => $c->cabang_name,
                        'channel_name'         => $c->channel_code,
                        'start_periode'        => $c->start_periode,
                        'end_periode'          => $c->end_periode,
                        'campaign_tipe'        => $c->campaign_tipe,
                        'campaign_name'        => $c->campaign_name,
                        'campaign_description' => $c->campaign_description,
                        'campaign_img'         => $baseUrl . $c->campaign_img,
                        'campaign_brand'       => $c->campaign_brand,
                        'campaign_store'       => $c->campaign_store,
                        'campaign_status'      => $c->campaign_status,
                        'periode_status'       => $periode_status,
                        'sales_response'       => $c->sales_response,
                        'periode'              => $tampilPeriode,
                        'baca_status'          => $bolehBaca
                    ];
                } 
                if ($c->sales_response === 0) {
                    $belumDibaca++;
                }
            }
        }
        return response()->json([
            'status' => true,
            'message' => 'Berhasil',
            'data' => $allCampaign,
            'response' => $belumDibaca,
            'code' => 200
        ]);
        // return $allCampaign;
    }


    public function showDataReport() 
    {
        $broadcast = BroadcastCampaign::selectRaw('
            campaign_broadcast.broadcast_code,
            cpg.campaign_name,
            campaign_broadcast.campaign_code,
            campaign_broadcast.cabang_code,
            mc.cabang_name,
            campaign_broadcast.channel_code,
            campaign_broadcast.start_periode,
            campaign_broadcast.end_periode,
            report.sales_response
        ')
        ->join('mst_cabang as mc', 'mc.cabang_code', '=', 'campaign_broadcast.cabang_code')
        ->Join('mst_campaign as cpg', 'cpg.campaign_code', '=', 'campaign_broadcast.campaign_code')
        ->Join('campaign_report as report', 'report.broadcast_code', '=', 'campaign_broadcast.broadcast_code')
        ->whereNull('campaign_broadcast.deleted_at')
        ->orderBy('campaign_broadcast.broadcast_code', 'asc')
        ->get();

        $data = [];
        $today = Carbon::now();

        foreach ($broadcast as $value) {
            $start = Carbon::parse($value['start_periode']);
            $end = Carbon::parse($value['end_periode']);
            $profile = AreaSalesSupervisor::Join('profiles as p', 'p.users_id', '=', 'area_sales_supervisor.users_id')
            ->where('area_sales_supervisor.cabang_code', $value['cabang_code'])
            ->where('area_sales_supervisor.channel_code', $value['channel_code'])
            ->where('area_sales_supervisor.ass_status', 1)
            ->first();

            if ($today->lt($start)) {
                $periode = 0;
                $periode_description = 'akan datang';
            } elseif ($today->between($start, $end)) {
                $periode = 1;
                $periode_description = 'sedang berjalan';
            } else {
                $periode = 0;
                $periode_description = 'SELESAI';
            }
            

            if ($profile) {
                $data [] = [
                    'broadcast_code' => $value['broadcast_code'],
                    'campaign_name' => $value['campaign_name'],
                    'campaign_code' => $value['campaign_code'],
                    'cabang_code' => $value['cabang_code'],
                    'cabang_name' => $value['cabang_name'] . '-' . $value['channel_code'],
                    'nama_ass' => $profile->profile_name,
                    'channel_code' => $value['channel_code'],
                    'start_periode' => Carbon::parse($value['start_periode'])->format('Y-m-d'),
                    'end_periode' => Carbon::parse($value['end_periode'])->format('Y-m-d'),
                    'periode' => $periode,
                    'periode_description' => $periode_description,
                    'sales_respons' => $value['sales_response']
                ];
            }
        }

       if ($data > 0) {
            return response()->json([
                'status' => true,
                'message' => 'Berhasil',
                'data' => $data,
                'code' => 200
            ]);
       }
    }

    public function ExportExcel($data)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');

        try {
            $spreadSheet = new Spreadsheet();
            $sheet = $spreadSheet->getActiveSheet();
            $sheet->getDefaultColumnDimension()->setWidth(20);

            // Merge Cells & Set Header Title
            $sheet->mergeCells('A1:E1');
            $sheet->setCellValue('A1', 'DATA CAMPAIGN');

            $sheet->mergeCells('F1:H1');
            $sheet->setCellValue('F1', 'DATA SALESMAN');

            $sheet->mergeCells('I1:I2');
            $sheet->setCellValue('I1', 'DIBACA PADA');

            // Sub-header
            $sheet->setCellValue('A2', 'NAMA');
            $sheet->setCellValue('B2', 'PERIODE MULAI');
            $sheet->setCellValue('C2', 'PERIODE SELESAI');
            $sheet->setCellValue('D2', 'STATUS');
            $sheet->setCellValue('E2', 'DIKIRIM PADA');
            $sheet->setCellValue('F2', 'CABANG');
            $sheet->setCellValue('G2', 'CHANNEL');
            $sheet->setCellValue('H2', 'ASS');

            // Alignment agar "DIBACA PADA" muncul di tengah merge
            $sheet->getStyle('I1')->getAlignment()->setHorizontal('center');
            $sheet->getStyle('I1')->getAlignment()->setVertical('center');

            // Bold & Center all headers
            $sheet->getStyle('A1:I2')->getFont()->setBold(true);
            $sheet->getStyle('A1:I2')->getAlignment()->setHorizontal('center');
            $sheet->getStyle('A1:I2')->getAlignment()->setVertical('center');

            // Data Rows
            $row = 4;
            foreach ($data as $d) {
                $sheet->setCellValue('A' . $row, $d['campaign_name']);
                $sheet->setCellValue('B' . $row, $d['start_periode']);
                $sheet->setCellValue('C' . $row, $d['end_periode']);
                $sheet->setCellValue('D' . $row, $d['periode_description']);
                $sheet->setCellValue('E' . $row, $d['dikirim_pada']);
                $sheet->setCellValue('F' . $row, $d['cabang_name']);
                $sheet->setCellValue('G' . $row, $d['channel_code']);
                $sheet->setCellValue('H' . $row, $d['nama_ass']);
                $sheet->setCellValue('I' . $row, $d['dibaca_pada'] ?? '-');

                $row++;
            }

            // Buat folder jika belum ada
            if (!File::isDirectory(base_path('public/excel/report'))) {
                File::makeDirectory(base_path('public/excel/report'), 0777, true, true);
            }

            $fileName = 'report_campaign.xls';
            $Excel_writer = new Xls($spreadSheet);
            $path = base_path('public/excel/report/') . $fileName;
            $Excel_writer->save($path);
        } catch (Exception $e) {
            \Log::error('Export Excel Error: ' . $e->getMessage());
            return;
        }
    }


    public function exportData(Request $r)
    {
        unset($r['userAccess']);
        unset($r['appAccess']);
        unset($r['auth']);

        $data = [];
        $reports = $r->input('report', []); // ambil langsung report array

        foreach ($reports as $value) {
            // Ambil waktu dikirim
            $dikirimData = BroadcastCampaign::where('broadcast_code', $value['broadcast_code'])->value('created_at');
            $dikirim = $dikirimData ? Carbon::parse($dikirimData)->format('Y-m-d H:i:s') : '-';

            // Ambil waktu dibaca
            $dibaca = null;
            if ($value['sales_respons'] == 1) {
                $dibacaData = CampaignReport::where('broadcast_code', $value['broadcast_code'])->value('updated_at');
                $dibaca = $dibacaData ? Carbon::parse($dibacaData)->format('Y-m-d H:i:s') : '-';
            }

            $data[] = [
                'campaign_name'       => $value['campaign_name'],
                'cabang_name'         => $value['cabang_name'],
                'channel_code'        => $value['channel_code'],
                'nama_ass'            => $value['nama_ass'],
                'start_periode'       => $value['start_periode'],
                'end_periode'         => $value['end_periode'],
                'periode_description' => strtoupper($value['periode_description']),
                'sales_respons'       => $value['sales_respons'],
                'dikirim_pada'        => $dikirim,
                'dibaca_pada'         => $dibaca
            ];
        }

        // Export ke Excel
        $this->ExportExcel($data);

        $fileName = 'report_campaign.xls';
        return response()->json([
            'data' => url('excel/report/' . $fileName)
        ]);
    }



    public function salesReadCampaign(Request $r)
    {
        unset($r['userAccess']);
        unset($r['appAccess']);
        unset($r['auth']);
        try {
            $read = CampaignReport::where('broadcast_code', $r->broadcast_code)->update([
                'sales_response' => 1,
                'updated_by' => $r->updated_by
            ]);
            if ($read) {
                $this->return = array_merge((array)$this->return, [
                    'data' => $read
                ]);
            } else {
                throw new Exception("Gagal Mengupdate Data");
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

}
