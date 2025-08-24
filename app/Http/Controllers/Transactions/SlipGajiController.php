<?php

namespace App\Http\Controllers\Transactions;

// get master of controller
use App\Http\Controllers\Controller;

// get models
use App\Models\Transaction\{PlacementDepartemen, Placement, Profiles, SlipGaji, SlipGajiFinal, SiteBpjs, SiteComponen, GajiPokok, Attendee, Absence, AbsenceDetail, Lembur, SalaryApproval, AttendeeSummary, Tunjangan, DataRekening};
use App\Models\Master\{MasterCustomer, MasterPTKP, MasterPPH21, MasterBpjs, MasterBpjsUmur, MasterCutoff, MasterAbsence, MasterComponen, MasterUmp, MasterDepartemen, MasterBank};

// get library of process
    use Illuminate\Http\Request;;
    use Exception;
    use DB;
    use Carbon\Carbon;
    use Illuminate\Support\Facades\{Validator, File, Log, Storage, View};
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Writer\Xls;
    use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
    use PhpOffice\PhpSpreadsheet\Style\{Alignment, Border, Borders, Fill};
    use Barryvdh\DomPDF\Facade as Pdf;
    use Illuminate\Support\Arr;
    use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

class SlipGajiController extends Controller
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

    public function getByCustomer(Request $r)
    {
        try {

            $bulan = str_pad($r->bulan, 2, '0', STR_PAD_LEFT);
            // get data cuti by id user
            $dataSlip = SlipGaji::Join('profiles as p', 'p.users_id', '=', 'slip_gaji.users_id')
            ->Join('placement_departemen as pd', 'pd.users_id', '=', 'p.users_id')
            ->Join('mst_departemen as md', 'md.departemen_code', '=', 'pd.departemen_code')
            ->Join('mst_componen as mc', 'mc.componen_code', '=', 'slip_gaji.componen_code')
            ->select('p.nik', 'p.profile_name', 'slip_gaji.slip_bulan', 'slip_gaji.slip_tahun', 'md.departemen_name', 'slip_gaji.componen_code', 'mc.componen_tipe', 'slip_gaji.slip_nilai')
            ->where('slip_gaji.customer_code', $r->customer_code)
            ->where('slip_gaji.slip_bulan', $bulan)
            ->where('slip_gaji.slip_tahun', $r->tahun)
            ->get();
            
            return $dataSlip;
            $gajiPokok = $dataSlip->where('componen_tipe', 'gaji')->value('slip_nilai');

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
    public function showKomponenforLoop($customer)
    {
        try {
            // get data cuti by id user
            $dataKomponenLooping = DB::table('site_componen')
            ->join('mst_componen', 'site_componen.componen_code', '=', 'mst_componen.componen_code')
            ->select(
                'mst_componen.componen_name'
                )
            ->where('site_componen.customer_code', $customer)
            ->where('site_componen.componen_status', 1)
            ->whereIn('mst_componen.componen_tipe', ['potongan', 'pendapatan', 'tunjangan', 'potongan_pph', 'bpjstk_perusahaan', 'bpjskes_perusahaan', 'bpjspen_perusahaan', 'bpjstk_karyawan', 'bpjskes_karyawan', 'bpjspen_karyawan', 'total_pendapatan', 'total_potongan', 'total_gaji'])
            ->orderBy('site_componen.componen_code', 'asc') 
            ->get();

            if (count($dataKomponenLooping) > 0) {
                $this->return = array_merge((array)$this->return, [
                    'status'    => true,
                    'data'      => $dataKomponenLooping,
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

    public function ExportExcelSummary($r, $customer, $finalHeader, $finalData, $headerPendapatanPokok, $headerLembur, $headerPendapatan, $headerPotongan, $headerBPJS, $headerPotonganPPH, $headerTotalPendapatan, $headertotalPotongan, $headerTotalGaji)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');

        try {
            $spreadSheet = new Spreadsheet();
            $sheet = $spreadSheet->getActiveSheet();
            $sheet->getDefaultColumnDimension()->setWidth(16);
        
            // Tambahkan logo
            $logoPath = base_path('public/image/logo-kbp.png');
            if (file_exists($logoPath)) {
                $drawing = new Drawing();
                $drawing->setName('Logo KBP');
                $drawing->setDescription('Logo KBP');
                $drawing->setPath($logoPath);
                $drawing->setHeight(30);
                $drawing->setCoordinates('A1');
                $drawing->setWorksheet($sheet);
            }
        
            $sheet->freezePane('A6');
            $sheet->freezePane('I6');
        
            $sheet->setCellValue('B1', 'UNIT' . ' ' . $customer->customer_tipe_company . ' ' . $customer->customer_name);
            $bulanMap = [
                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
                '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
                '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
            ];
        
            $bulan = str_pad($r->bulan, 2, '0', STR_PAD_LEFT);
            $namaBulan = $bulanMap[$bulan];
            $sheet->setCellValue('B2', $namaBulan . ' ' . $r->tahun);
        
            $sheet->getStyle("B1:C1")->getFont()->setBold(true);
            $sheet->getStyle("B2")->getFont()->setBold(true);
        
            $groupHeaderRow = 4;
            $subHeaderRow = 5;
            $dataStartRow = 6;
            $colNumber = 1;
        
            $mappingHeader = [
                'TETAP' => ['NO', 'NAMA KARYAWAN', 'NIK', 'TANGGAL MASUK', 'STATUS', 'TER', 'HARI HADIR'],
                'PENDAPATAN' => array_merge($headerPendapatanPokok, $headerLembur, $headerPendapatan),
                'POTONGAN' => $headerPotongan,
                'BPJS' => $headerBPJS,
                'POTONGAN PPH21' => $headerPotonganPPH,
                'TOTAL' => array_merge($headerTotalPendapatan, $headertotalPotongan, $headerTotalGaji),
            ];
        
            $verticalMergeGroups = ['TETAP', 'POTONGAN PPH21', 'TOTAL'];
            $centerSubHeaderGroups = ['PENDAPATAN', 'POTONGAN', 'BPJS'];
        
            foreach ($mappingHeader as $groupName => $headers) {
                if (empty($headers)) {
                    Log::warning("Group '$groupName' has empty headers.");
                    continue;
                }
        
                $startCol = $colNumber;
        
                foreach ($headers as $header) {
                    if (in_array($groupName, $verticalMergeGroups)) {
                        $sheet->setCellValueByColumnAndRow($colNumber, $groupHeaderRow, strtoupper($header));
                        $sheet->mergeCellsByColumnAndRow($colNumber, $groupHeaderRow, $colNumber, $subHeaderRow);
        
                        $cellCoordinate = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colNumber) . $groupHeaderRow;
                        $sheet->getStyle($cellCoordinate)->getAlignment()
                            ->setHorizontal('center')
                            ->setVertical('center');
                    } else {
                        $sheet->setCellValueByColumnAndRow($colNumber, $subHeaderRow, strtoupper($header));
        
                        if (in_array($groupName, $centerSubHeaderGroups)) {
                            $cellCoordinate = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colNumber) . $subHeaderRow;
                            $sheet->getStyle($cellCoordinate)->getAlignment()->setHorizontal('center');
                        }
                    }
        
                    $colNumber++;
                }
        
                $endCol = $colNumber - 1;
        
                if (!in_array($groupName, $verticalMergeGroups) && $endCol >= $startCol) {
                    $sheet->mergeCellsByColumnAndRow($startCol, $groupHeaderRow, $endCol, $groupHeaderRow);
                    $sheet->setCellValueByColumnAndRow($startCol, $groupHeaderRow, strtoupper($groupName));
        
                    $startCell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startCol) . $groupHeaderRow;
                    $endCell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($endCol) . $groupHeaderRow;
                    $sheet->getStyle("$startCell:$endCell")->getAlignment()->setHorizontal('center');
                }
            }
        
            $lastCol = $colNumber - 1;
        
            $sheet->getStyleByColumnAndRow(1, $groupHeaderRow, $lastCol, $subHeaderRow)
                ->getBorders()
                ->getAllBorders()
                ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        
            $rowNumber = $dataStartRow;
            $number = 1;
        
            foreach ($finalData as $departemenData) {
                $departemenName = $departemenData['departemen_name'];
                $dataRows = $departemenData['data'];
        
                $sheet->setCellValueByColumnAndRow(1, $rowNumber, strtoupper($departemenName));
                $sheet->mergeCellsByColumnAndRow(1, $rowNumber, $lastCol, $rowNumber);
                $sheet->getStyleByColumnAndRow(1, $rowNumber)->getFont()->setBold(true);
                $rowNumber++;
        
                foreach ($dataRows as $dataRow) {
                    $colNumber = 1;
        
                    $isSubTotal = strtoupper(trim($dataRow['NAMA KARYAWAN'] ?? '')) === 'SUB TOTAL';
        
                    if (!$isSubTotal) {
                        $sheet->setCellValueByColumnAndRow($colNumber++, $rowNumber, $number++);
                    } else {
                        $colNumber++;
                    }
        
                    foreach ($finalHeader as $fieldName) {
                        $value = $dataRow[$fieldName] ?? 0;
                        $sheet->setCellValueByColumnAndRow($colNumber++, $rowNumber, $value);
                    }
        
                    $rowNumber++;
                }
            }
        
            $colStart = array_search($headerPendapatanPokok[0], $finalHeader) + 2;
            $colEnd = count($finalHeader) + 1;
            $rowPointer = $dataStartRow;
        
            foreach ($finalData as $departemenData) {
                $rowPointer++;
                $rowPointer += count($departemenData['data']);
            }
        
            $rowEnd = $rowPointer - 1;
        
            $sheet->getStyleByColumnAndRow($colStart, $dataStartRow, $colEnd, $rowEnd)
                ->getNumberFormat()
                ->setFormatCode('#,##0.00');
        
            $sheet->getStyleByColumnAndRow(1, $subHeaderRow, $colEnd, $rowEnd)
                ->getBorders()
                ->getAllBorders()
                ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        
            $totalStart = array_search($headerTotalPendapatan[0], $finalHeader) + 2;
            $totalEnd = $colEnd;
            $sheet->setCellValueByColumnAndRow($colEnd, 1, $customer->unit_code);
        
            $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colEnd);
            $sheet->mergeCells("{$columnLetter}1:{$columnLetter}2");
        
            $sheet->getStyle("{$columnLetter}1")->applyFromArray([
                'font' => ['size' => 26, 'bold' => true],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
        
            $sheet->getStyleByColumnAndRow($totalStart, $groupHeaderRow, $totalEnd, $rowEnd)
                ->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()
                ->setRGB('FFF2CC');
        
            if (!File::isDirectory(base_path('public/excel'))) {
                File::makeDirectory(base_path('public/excel'));
            }
        
            if (!File::isDirectory(base_path('public/excel/salaryReview'))) {
                File::makeDirectory(base_path('public/excel/salaryReview'));
            }
        
            $customer_name = preg_replace('/[^A-Za-z0-9_\-]/', '_', $customer->customer_name ?? 'default');
            $file_name = "review_penggajian_{$customer_name}.xls";
            $path = base_path("public/excel/salaryReview/{$file_name}");
        
            $writer = new Xls($spreadSheet);
            $writer->save($path);
        
            return $file_name;
        
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }


    public function testQuery(Request $r)
    {
        try {
            $customer = MasterCustomer::select('customer_code', 'customer_name', 'unit_code', 'customer_tipe_company')
                ->where('status', 1)
                ->where('customer_code', $r->customer_code)
                ->first(); // hanya satu customer

            if (!$customer) {
                return response()->json([
                    'code' => 404,
                    'message' => 'Customer tidak ditemukan.'
                ]);
            }
            $komponen = DB::table('site_componen')
                ->join('mst_componen', 'site_componen.componen_code', '=', 'mst_componen.componen_code')
                ->select(
                    'mst_componen.componen_code',
                    'mst_componen.componen_name',
                    'mst_componen.componen_tipe',
                    'site_componen.componen_status',
                    'site_componen.customer_code'
                )
                ->where('site_componen.customer_code', $r->customer_code)
                ->where('site_componen.componen_status', 1)
                ->orderBy('site_componen.componen_code', 'asc')
                ->get();

            // Kelompokkan komponen berdasarkan tipe
            $gajiCode = $komponen->whereIn('componen_tipe', ['gaji', 'tunjangan_jabatan', 'tunjangan_tetap', 'tunjangan_khusus'])->pluck('componen_name');
            $lemburCode = $komponen->where('componen_tipe', 'lembur')->pluck('componen_name');
            $pendapatanCode = $komponen->whereIn('componen_tipe', ['tunjangan', 'pendapatan'])->pluck('componen_name');
            $potonganCode = $komponen->whereIn('componen_tipe', ['potongan_cdt', 'potongan'])->pluck('componen_name');
            $BPJSCode = $komponen->whereIn('componen_tipe', [
                'bpjstk_perusahaan', 'bpjskes_perusahaan', 'bpjspen_perusahaan',
                'bpjstk_karyawan', 'bpjskes_karyawan', 'bpjspen_karyawan'
            ])->pluck('componen_name');
            $potonganPPH21TER = $komponen->where('componen_tipe', 'potongan_pph')->pluck('componen_name');
            $totalPendapatanCode = $komponen->where('componen_tipe', 'total_pendapatan')->pluck('componen_name');
            $totalPotonganCode = $komponen->where('componen_tipe', 'total_potongan')->pluck('componen_name');
            $totalGajiCode = $komponen->where('componen_tipe', 'total_gaji')->pluck('componen_name');

            $bulan = str_pad($r->bulan, 2, '0', STR_PAD_LEFT);

            $nilaiPendapatanPokok = SlipGaji::join('placement', 'placement.users_id', '=', 'slip_gaji.users_id')
                ->join('profiles as p', 'p.users_id', '=', 'slip_gaji.users_id')
                ->join('mst_ptkp as ptkp', 'ptkp.mariage_status', '=', 'p.mariage_status')
                ->join('attendee_summary as asum', 'asum.users_id', '=', 'slip_gaji.users_id')
                ->join('placement_departemen as pd', 'pd.users_id', '=', 'p.users_id')
                ->join('mst_departemen as md', 'md.departemen_code', '=', 'pd.departemen_code')
                ->join('mst_componen as mc', 'mc.componen_code', '=', 'slip_gaji.componen_code')
                ->select(
                    'p.profile_name',
                    'p.nik',
                    'p.joindate',
                    'p.mariage_status',
                    'ptkp.kode_ptkp',
                    'asum.workday',
                    'asum.attendday',
                    'md.departemen_name',
                    'slip_gaji.slip_nilai',
                    'slip_gaji.users_id',
                    'mc.componen_name'
                )
                ->where('placement.customer_code', $r->customer_code)
                ->where('slip_gaji.slip_bulan', $bulan)
                ->where('asum.bulan', $bulan)
                ->where('asum.tahun', $r->tahun)
                ->where('slip_gaji.slip_tahun', $r->tahun)
                ->get();

            // Buat header dinamis
            $headerPendapatanPokok = $nilaiPendapatanPokok->whereIn('componen_name', $gajiCode)->pluck('componen_name')->unique()->values()->all();
            $headerLembur = $nilaiPendapatanPokok->whereIn('componen_name', $lemburCode)->pluck('componen_name')->unique()->values()->all();
            $headerPendapatan = $nilaiPendapatanPokok->whereIn('componen_name', $pendapatanCode)->pluck('componen_name')->unique()->values()->all();
            $headerPotongan = $nilaiPendapatanPokok->whereIn('componen_name', $potonganCode)->pluck('componen_name')->unique()->values()->all();
            $headerBPJS = $nilaiPendapatanPokok->whereIn('componen_name', $BPJSCode)->pluck('componen_name')->unique()->values()->all();
            $headerPotonganPPH = $nilaiPendapatanPokok->whereIn('componen_name', $potonganPPH21TER)->pluck('componen_name')->unique()->values()->all();
            $headerTotalPendapatan = $nilaiPendapatanPokok->whereIn('componen_name', $totalPendapatanCode)->pluck('componen_name')->unique()->values()->all();
            $headertotalPotongan = $nilaiPendapatanPokok->whereIn('componen_name', $totalPotonganCode)->pluck('componen_name')->unique()->values()->all();
            $headerTotalGaji = $nilaiPendapatanPokok->whereIn('componen_name', $totalGajiCode)->pluck('componen_name')->unique()->values()->all();


            // Gabungkan semua header
            $finalHeader = array_merge(
                ['NAMA KARYAWAN', 'NIK', 'TANGGAL MASUK', 'STATUS', 'TER', 'HARI HADIR'],
                $headerPendapatanPokok,
                $headerLembur,
                $headerPendapatan,
                $headerPotongan,
                $headerBPJS,
                $headerPotonganPPH,
                $headerTotalPendapatan,
                $headertotalPotongan,
                $headerTotalGaji
            );

            // Group by users_id
            $groupedPendapatanPokok = $nilaiPendapatanPokok->groupBy('users_id');

            // Hasil akhir
            $dataPendapatanByDepartemen = [];

            foreach ($groupedPendapatanPokok as $userData) {
                $first = $userData->first();

                $row = [
                    'NAMA KARYAWAN' => $first->profile_name,
                    'NIK' => $first->nik,
                    'TANGGAL MASUK' => $first->joindate,
                    'STATUS' => $first->mariage_status,
                    'TER' => $first->kode_ptkp,
                    'HARI HADIR' => $first->workday,
                ];

                // Default 0 untuk semua komponen
                foreach (array_slice($finalHeader, 6) as $compName) {
                    $row[$compName] = 0;
                }

                // Isi nilai slip
                foreach ($userData as $item) {
                    if (isset($row[$item->componen_name])) {
                        $nilai = (float) $item->slip_nilai;
                
                        // Cek apakah bukan komponen lembur → baru dibulatkan
                        if (!in_array($item->componen_name, $headerLembur)) {
                            $desimal = $nilai - floor($nilai);
                            if ($desimal > 0.5) {
                                $nilai = ceil($nilai);
                            } else {
                                $nilai = floor($nilai);
                            }
                        }
                
                        $row[$item->componen_name] = $nilai;
                    }
                }

                $deptName = $first->departemen_name;

                if (!isset($dataPendapatanByDepartemen[$deptName])) {
                    $dataPendapatanByDepartemen[$deptName] = [];
                }

                $dataPendapatanByDepartemen[$deptName][] = $row;
            }

            // Format final dan hitung TOTAL
            $finalData = [];

            foreach ($dataPendapatanByDepartemen as $departemen => $data) {
                $totalRow = [
                    'NAMA KARYAWAN' => 'SUB TOTAL',
                    'NIK' => '',
                    'TANGGAL MASUK' => '',
                    'STATUS' => '',
                    'TER' => '',
                    'HARI HADIR' => 0,
                ];

                foreach (array_slice($finalHeader, 6) as $compName) {
                    $totalRow[$compName] = 0;
                }

                foreach ($data as $row) {
                    $totalRow['HARI HADIR'] += (float) ($row['HARI HADIR'] ?? 0);
                    // $totalRow['TER'] += (float) ($row['TER'] ?? 0);
                    foreach (array_slice($finalHeader, 6) as $compName) {
                        $totalRow[$compName] += (float) ($row[$compName] ?? 0);
                    }
                }

                $data[] = $totalRow;

                $finalData[] = [
                    'departemen_name' => $departemen,
                    'data' => $data,
                ];

                // return $finalData;
            }
            $file_name = $this->ExportExcelSummary($r, $customer, $finalHeader, $finalData, $headerPendapatanPokok, $headerLembur, $headerPendapatan, $headerPotongan, $headerBPJS, $headerPotonganPPH, $headerTotalPendapatan, $headertotalPotongan, $headerTotalGaji);
            if (!$file_name) {
                return response()->json([
                    'code' => 500,
                    'message' => 'Gagal mengekspor data ke Excel.'
                ]);
            }

            return response()->json([
                'code' => 200,
                'message' => 'Export berhasil.',
                'data' => url("excel/salaryReview/{$file_name}")
            ]);
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'    => true,
                'message'   => $err->getMessage(),
                'code'      => 200
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function getByCustomerCode(Request $request, $customer_code)
    {
        try {
            // get data cuti by id user
            $data = SlipGaji::leftjoin('mst_config as mc', 'mc.config_code', '=', 'slip_gaji.config_code')
            ->leftjoin('mst_customer as mcus', 'mcus.customer_code', '=', 'slip_gaji.customer_code')
            ->leftjoin('placement_departemen AS pd', 'pd.users_id', '=', 'slip_gaji.users_id')
            ->leftjoin('mst_departemen', 'mst_departemen.departemen_code', '=', 'pd.departemen_code')
            ->leftjoin('site_bpjs', 'site_bpjs.customer_code', '=', 'slip_gaji.customer_code')
            ->leftjoin('mst_bpjs', 'mst_bpjs.bpjs_code', '=', 'site_bpjs.bpjs_code')
            ->leftjoin('data_rekening' , 'data_rekening.users_id', '=', 'slip_gaji.users_id')
            ->leftjoin('profiles', 'profiles.users_id', '=', 'slip_gaji.users_id')
            ->leftjoin('gaji_pokok', 'gaji_pokok.users_id', '=', 'slip_gaji.users_id')
            ->select('slip_gaji.users_id','mcus.customer_name', 'mst_departemen.departemen_name', 'profiles.nik', 'profiles.profile_name', 'profiles.nik', 'slip_gaji.slip_nilai', 'slip_gaji.slip_bulan', 'slip_gaji.slip_tahun')
            ->where('slip_gaji.config_tipe', 'gaji_pokok')
            ->where('slip_gaji.deleted_at', null)
            ->where('slip_gaji.customer_code', $customer_code)
            ->where('data_rekening.rek_status', 1)
            ->where('slip_gaji.slip_bulan', $request->slip_bulan)
            ->where('gaji_pokok.gapok_status', 1)
            ->whereNull('slip_gaji.deleted_at') 
            ->distinct()
            ->get();

            if ($data->isEmpty()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'SLIP BULAN INI BELUM DIBUAT',
                    'code'    => 404
                ], 404);
            }

            // return $pendapatan;
            

            $nama = $data->pluck('profile_name')->unique()->values()->toArray();
            $nik = $data->pluck('nik')->unique()->values()->toArray();
            $bulan = $data->pluck('slip_bulan')->unique()->values()->toArray();
            $tahun = $data->pluck('slip_tahun')->unique()->values()->toArray();
            $departemen = $data->pluck('departemen_name')->unique()->values()->toArray();
            $customer = $data->pluck('customer_name')->unique()->values()->toArray();
            $gajiPokok = $data->pluck('slip_nilai')->unique()->values()->toArray();
            // $totalPendapatan = $pendapatan->pluck('slip_nilai')->unique()->values()->toArray();
            // $totalPotongan = $potongan->pluck('slip_nilai')->unique()->values()->toArray();
            // $totalGaji = $gaji->pluck('slip_nilai')->unique()->values()->toArray();
            // return $totalGaji;
            $customerTotal = [];

            foreach ($data as $key => $item) {
                $id = $item->users_id;

                $pendapatan = SlipGaji::select('slip_nilai')->where('config_tipe', 'total_pendapatan')->where('users_id', $id)->where('slip_gaji.slip_bulan', $request->slip_bulan)->whereNull('slip_gaji.deleted_at')->first();
                $potongan = SlipGaji::select('slip_nilai')->where('config_tipe', 'total_potongan')->where('users_id', $id)->where('slip_gaji.slip_bulan', $request->slip_bulan)->whereNull('slip_gaji.deleted_at')->first();
                $gaji = SlipGaji::select('slip_nilai')->where('config_tipe', 'total_gaji')->where('users_id', $id)->where('slip_gaji.slip_bulan', $request->slip_bulan)->whereNull('slip_gaji.deleted_at')->first();
                // Cari data pendapatan, potongan, dan total gaji berdasarkan NIK
                // $pendapatanItem = $pendapatan->where('users_id', $id)->first();
                // $potonganItem = $potongan->where('users_id', $id)->first();
                // $gajiItem = $gaji->where('users_id', $id)->first();

                $customerTotal[] = [
                    'id' => $id,
                    'nama' => $item->profile_name,
                    'nik' => $item->nik,
                    'bulan' => $item->slip_bulan,
                    'tahun' => $item->slip_tahun,
                    'departemen' => $item->departemen_name,
                    'customer' => $item->customer_name,
                    'gaji_pokok' => $item->slip_nilai,
                    'pendapatan' => $pendapatan->slip_nilai,
                    'potongan' => $potongan->slip_nilai,
                    'total_gaji' => $gaji->slip_nilai,
                ];
            }
            return response()->json([
                'status'                            => true,
                'data'                              => $customerTotal,                
                'code'                              => 200
            ], 200);


            if (count($data) > 0) {
                $this->return = array_merge((array)$this->return, [
                    'status'    => true,
                    'data'      => $customerTotal,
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

    public function getByUsersId(Request $request, $users_id)
    {
        try {
            // get data cuti by id user
            $data = SlipGaji::leftjoin('mst_config as mc', 'mc.config_code', '=', 'slip_gaji.config_code')
                ->leftjoin('mst_customer as mcus', 'mcus.customer_code', '=', 'slip_gaji.customer_code')
                ->leftjoin('placement_departemen AS pd', 'pd.users_id', '=', 'slip_gaji.users_id')
                ->leftjoin('mst_departemen', 'mst_departemen.departemen_code', '=', 'pd.departemen_code')
                ->leftjoin('site_bpjs', 'site_bpjs.customer_code', '=', 'slip_gaji.customer_code')
                ->leftjoin('mst_bpjs', 'mst_bpjs.bpjs_code', '=', 'site_bpjs.bpjs_code')
                ->leftjoin('data_rekening' , 'data_rekening.users_id', '=', 'slip_gaji.users_id')
                ->leftjoin('profiles', 'profiles.users_id', '=', 'slip_gaji.users_id')
                ->leftjoin('gaji_pokok', 'gaji_pokok.users_id', '=', 'slip_gaji.users_id')
                ->select('mcus.customer_name', 'mc.config_name', 'profiles.profile_name',  'mcus.customer_placement', 'mst_departemen.departemen_name', 'profiles.nik', 'profiles.profile_name', 'slip_gaji.config_code', 'slip_gaji.config_status', 'slip_gaji.config_tipe', 'slip_gaji.slip_bulan', 'slip_gaji.slip_nilai', 'slip_gaji.slip_tahun', 'mst_bpjs.bpjs_jht', 'mst_bpjs.bpjs_jkk', 'mst_bpjs.bpjs_jkm', 'mst_bpjs.bpjsp_persen_karyawan', 'mst_bpjs.bpjst_persen_karyawan', 'mst_bpjs.bpjsk_persen_karyawan' )
                ->where('slip_gaji.deleted_at', null)
                ->where('slip_gaji.users_id', $users_id)
                ->where('data_rekening.rek_status', 1)
                // ->whereIn('slip_gaji.config_tipe', ["pendapatan", "lembur"]) 
                // ->whereNotNull('slip_gaji.slip_nilai') 
                ->where('site_bpjs.bpjs_status', 1)
                ->where('slip_gaji.slip_bulan', $request->slip_bulan)
                ->where('gaji_pokok.gapok_status', 1)
                ->whereNull('slip_gaji.deleted_at')
                ->distInct()
                ->get();

            if (count($data) > 0) {
                $this->return = array_merge((array)$this->return, [
                    'status'    => true,
                    'data'      => $data,
                    'code'      => 200
                ]);
            } else {
                throw new Exception("Slip Gaji Belum Tersedia");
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

    public function approveKehadiran (Request $r){
        $bulan = (int) $r->slip_bulan;
        $cekApprovalExist = SalaryApproval::where('customer_code', $r->customer)
            ->where('bulan', $bulan)
            ->where('tahun', $r->slip_tahun)
            ->select('id', 'attendance_approve')
            ->first();

        if ($cekApprovalExist) {
            $approvalId = $cekApprovalExist->id;
            $attendanceApprove = $cekApprovalExist->attendance_approve;
        } else {
            $approvalId = null;
            $attendanceApprove = null;
        }
        if (!$cekApprovalExist || $cekApprovalExist->attendance_approve === 1 || $cekApprovalExist->attendance_approve === null) {
            return response()->json([
                'status' => false,
                'message' => 'Approval sudah dilakukan atau data tidak ditemukan!',
                'code' => 400
            ], 400);
        }
        
        // Jika nilai attendance_approve adalah 0, lanjutkan update
        $updateApproval = SalaryApproval::where('id', $cekApprovalExist->id)->update([
            'attendance_approve' => 1,
            'updated_by' => $r->updated_by,
            'start_date' => $r->start_date,
            'end_date' => $r->end_date,
            'updated_at' => $this->curTimestamp
        ]);
        
        if (!$updateApproval) {
            return response()->json([
                'status' => false,
                'message' => 'Gagal memperbarui data',
                'code' => 401
            ], 401);
        }
        
        // Jika sukses
        return response()->json([
            'status' => true,
            'message' => 'Berhasil!',
            'data'  => [],
            'code'  => 200
        ], 200);
        return $cekApprovalExist;

        $updateApproval = (new SalaryApproval)->where(['id' => $r->id])->update([
            'attendance_approve' => 1,
            'updated_by' => $r->updated_by,
            'updated_at' => $this->curTimestamp
        ]);
        if (!$updateApproval) {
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

    public function getKehadiran(Request $r)
    {   
        $bulan = (int) $r->slip_bulan;
        $cekApprovalExist = SalaryApproval::select('id')
        ->where('customer_code', $r->customer)
        ->where('bulan', $bulan)
        ->where('tahun', $r->slip_tahun)
        ->first();

        if (!$cekApprovalExist) {
            $newApprovalSalary = [     
                'customer_code' => $r->customer,
                'bulan' => (string) $bulan,
                'tahun' => (string) $r->slip_tahun,
                'attendance_approve' => 0,
                'slip_publish' => 0,
                'created_by' => 1,
            ];
        
            $id = (new SalaryApproval)->add($newApprovalSalary);
        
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

        $tipe_customer = SiteBpjs::leftJoin('mst_bpjs as mb', 'mb.bpjs_code', '=', 'site_bpjs.bpjs_code')
        ->select('mb.bpjs_name')
        ->where('site_bpjs.customer_code', $r->customer)
        ->where('site_bpjs.bpjs_status', 1)
        ->first();
        $customer_tipe = $tipe_customer->bpjs_name;

        $usersId = Placement::leftJoin('users as u', 'u.id', '=', 'placement.users_id')->where('placement.customer_code', $r->customer)->where('u.status', 1)->pluck('placement.users_id')->toArray();
        $periodeAttendance = MasterCutoff::select('cutoff_start', 'cutoff_end', 'cutoff_gaji')
            ->where('customer_code', $r->customer)
            ->first();

        // $periode = $periodeAttendance ? $periodeAttendance->cutoff_start . '-' . $periodeAttendance->cutoff_end : null;
        $periode = $r->from . ' s/d ' . $r->to;
        $gaji = $periodeAttendance ? $periodeAttendance->cutoff_gaji : null;

        $usersData = [];

        if ($r->has('users_id')) {
            $usersId = [$r->users_id];
        }

        foreach ($usersId as $userId) {
            $data = collect((new Attendee)->getDataForExport($r, $userId));
            // return $data;
            
            // Pastikan hanya mengambil data sesuai users_id
            $filteredData = $data->where('users_id', $userId)->values(); 
            $namaKaryawan = Profiles::where('users_id', $userId)->pluck('profile_name')->first();
            $nik = Profiles::where('users_id', $userId)->pluck('nik')->first();

            $absence = Absence::where('absence.users_id', $userId)
            ->leftJoin('absence_detail as ad', 'ad.absence_id', '=', 'absence.id')
            ->leftJoin('mst_absence_type as mat', 'mat.absence_code', '=', 'absence.absence_code')
            ->select('absence.users_id', 'mat.absence_name', 'ad.absence_date')
            ->where(function ($q) {
                $q->where('absence.approval_1', 1)
                ->orWhere('absence.approval_2', 1);
            })
            ->where('absence.absence_date', '>=', $r->from)
            ->where('absence.absence_date', '<=', $r->to)
            ->count();
            $countHadirAlasan = 0;
            $countHariKerja = 0;

            // hitung gaji tunjangan
            $gajiTunjangan = GajiPokok::select('users_id', 'gapok_nilai', 'tunjangan_khusus', 'tunjangan_jabatan', 'tunjangan_tetap')
                ->where('users_id', $userId)
                ->where('gapok_status', 1)
                ->first(); // Ambil satu baris data

            // Pastikan data tidak null sebelum mengakses gapok_nilai
            $gajiPokok = $gajiTunjangan ? $gajiTunjangan->gapok_nilai : 0;
            $tunjanganJabatan = $gajiTunjangan ? $gajiTunjangan->tunjangan_jabatan : 0;
            $tunjanganTetap = $gajiTunjangan ? $gajiTunjangan->tunjangan_tetap : 0;
            $tunjanganKhusus = $gajiTunjangan ? $gajiTunjangan->tunjangan_khusus : 0;


            foreach ($filteredData as $key => $value) {
                $value->day = str_replace(' ', '', $value->day);
                $value->keterangan = strtoupper($value->keterangan);
                $value->alasan = strtoupper($value->alasan);

                if ($value->attendee_time_in > $value->schedule_in) {
                    $value->late_duration = $value->late_duration;
                } else {
                    $value->late_duration = '';
                }

                if (
                    ($value->keterangan == null && $value->alasan == null && $value->attendee_time_in == null && $value->attendee_time_out == null) ||
                    ($value->keterangan == null && $value->alasan == null && $value->attendee_time_in != null && $value->attendee_time_out == null)
                ) {
                    $value->alasan = 'M';
                }

                if (
                    ($value->day == 'Saturday' && $value->schedule_in == '00:00:00' && $value->schedule_out == '00:00:00') ||
                    ($value->day == 'Sunday' && $value->schedule_in == '00:00:00' && $value->schedule_out == '00:00:00')
                ) {
                    $value->keterangan = 'OFF';
                    $value->alasan = 'OFF';
                }

                if (strtoupper($value->schedule_name) == 'OFF') {
                    $value->keterangan = 'OFF';
                    $value->alasan = 'OFF';
                }

                if ($value->schedule_in == '00:00:00') {
                    $value->late_duration = '';
                }

                if (str_contains($value->pulang_cepat, '-')) {
                    $value->pulang_cepat = '00:00:00';
                }
                if (str_contains($value->lembur, '-')) {
                    $value->lembur = '00:00:00';
                }
                if (str_contains($value->multiplikasi, '-')) {
                    $value->multiplikasi = '00:00:00';
                }

                // Hitung jumlah hari hadir dan hari kerja
                if (empty($value->alasan)) {
                    $countHadirAlasan++;
                }
                if (strtoupper($value->alasan) !== "OFF") {
                    $countHariKerja++;
                }

                $totalHariHadir = $countHadirAlasan + $absence;
                $cdt = $countHariKerja - $totalHariHadir;
            }

            $gajiPokok = (float) $gajiPokok; 
            $countHadirAlasan = (int) $countHadirAlasan; 
            $countHariKerja = (int) $countHariKerja; 
            $tunjanganJabatan = (float) $tunjanganJabatan; 
            $tunjanganKhusus = (float) $tunjanganKhusus; 
            $tunjanganTetap = (float) $tunjanganTetap; 
            $cdt = (int) $cdt;
            $nilaiGaji = 0;

            // Periksa tipe customer
            if ($tipe_customer && strtoupper($tipe_customer->bpjs_name) === "HARIAN") {
                // Jika tipe customer adalah "HARIAN", gunakan rumus hari hadir * gaji pokok
                if ($countHariKerja > 0) {
                    $nilaiGaji = ($countHadirAlasan * $gajiPokok);
                } else {
                    $nilaiGaji = 0; // Menghindari division by zero
                }
            } else {
                // Jika bukan "HARIAN", gunakan langsung nilai gaji pokok
                $nilaiGaji = $gajiPokok;
            }
            if ($tipe_customer && strtoupper($tipe_customer->bpjs_name) === "HARIAN") {
                $nilaiCdt = 0;
            } else {
                // Jika bukan "HARIAN", gunakan langsung nilai gaji pokok
                $nilaiCdt = ($cdt * $gajiPokok) / $countHariKerja;
            }
            $nilaiGaji = round($nilaiGaji, 2);


            // Simpan hasil untuk tiap usersId
            $usersData[] = [
                'user' => $userId,
                'nik' => $nik,
                // 'data' => $filteredData,
                'Nama' => $namaKaryawan,
                'jenis_upah' => $customer_tipe,
                'cutoff' => $periode,
                'gaji' => $gaji,
                'hari_hadir' => $countHadirAlasan,
                'cuti_ditanggung' => $absence,
                'jumlah_hari_hadir' => $totalHariHadir,
                'cdt' => $cdt,
                'hari_kerja' => $countHariKerja,
                'gaji_pokok' => $nilaiGaji,
                'tunjangan_jabatan' => $tunjanganJabatan,
                'tunjangan_khusus' => $tunjanganKhusus,
                'tunjangan_tetap' => $tunjanganTetap,
                'cdt_nilai' => $nilaiCdt
            ];
        }

        // Return data dalam format JSON
        return response()->json([
            'status' => 'success',
            'data' => $usersData
        ], 200);
    }

    public function salaryProcees(Request $r)
    {
        try {
            // Ambil semua kode komponen bertipe lembur
            $dataLembur = Lembur::where('customer_code', $r->customer_code)
            ->select('jenis_lembur', 'nilai_lembur', 'componen_code')
            ->get();
        
            $upahMinimum = MasterUmp::where('customer_code', $r->customer_code)->value('ump_nilai') ?? 0;
            // return $upahMinimum;
            
            // Ambil semua componen_code lembur
            $componenCodeLembur = $dataLembur->pluck('componen_code');
            $jenisLembur        = $dataLembur->first()->jenis_lembur ?? null;
            $nilai_lembur       = $dataLembur->sum('nilai_lembur');
            
            // Ambil semua user berdasarkan customer_code
            $userId = Placement::where('placement.customer_code', $r->customer_code)
            ->leftJoin('gaji_pokok as gapok', 'gapok.users_id', '=', 'placement.users_id')
            ->where('gapok.gapok_status', 1)
            ->pluck('placement.users_id')
            ->toArray();

            // return $userId;
            
            $bulan = $r->bulan;
            $tahun = $r->tahun;
            $totalLembur = 0;
        
            $cekBPJS = SiteBpjs::Join('mst_bpjs as mb', 'mb.bpjs_code', '=', 'site_bpjs.bpjs_code')
            ->select(
                    'mb.bpjs_name',
                    // TK Perusahaan
                    'mb.bpjs_jht',
                    'mb.bpjs_jkm',
                    'mb.bpjs_jkk',
                    // kesehatan Perusahaan
                    'mb.bpjsk_persen',
                    'mb.bpjsk_maks',
                    // pensiun perusahaan
                    'mb.bpjsp_persen',
                    'mb.bpjsp_maks',
                    // iuran karyawan
                    'mb.bpjsk_persen_karyawan',
                    'mb.bpjst_persen_karyawan',
                    'mb.bpjsp_persen_karyawan',
                    // data site bpsj
                    'site_bpjs.componen_code',
                    'site_bpjs.tipe_potongan',
                    'site_bpjs.bpjs_tanggungan'
                    )
            ->where('site_bpjs.bpjs_status', 1)
            ->where('site_bpjs.customer_code', $r->customer_code)
            ->where('mb.bpjs_status', 1)
            ->get();
        
            function formatPersen($nilai) {
                return isset($nilai) ? (floatval($nilai) * 100) . '%' : '0%';
            }
            
            $bpjs = $cekBPJS->first();
            
            if ($bpjs) {
                $jenisBPJS = $bpjs->bpjs_name ?? null;
                $persenJHT = formatPersen($bpjs->bpjs_jht ?? 0);
                $persenJKM = formatPersen($bpjs->bpjs_jkm ?? 0);
                $persenJKK = formatPersen($bpjs->bpjs_jkk ?? 0);
                $persenKesehatanPerusahaan = formatPersen($bpjs->bpjsk_persen ?? 0);
                $persenPensiunPerusahaan = formatPersen($bpjs->bpjsp_persen ?? 0);
                $persenKesehatanKaryawan = formatPersen($bpjs->bpjsk_persen_karyawan ?? 0);
                $persenTKKaryawan = formatPersen($bpjs->bpjst_persen_karyawan ?? 0);
                $persenPensiunKaryawan = formatPersen($bpjs->bpjsp_persen_karyawan ?? 0);
                $maksPensiun = $bpjs->bpjsp_maks ?? 0;
                $maksKesehatan = $bpjs->bpjsk_maks ?? 0;
                $tipePotongan = $bpjs->tipe_potongan ?? null;
                $bpjsDitanggung = $bpjs->bpjs_tanggungan ?? null;
            } else {
                // Default/fallback values kalau datanya nggak ada
                $jenisBPJS = null;
                $persenJHT = $persenJKM = $persenJKK = '0%';
                $persenKesehatanPerusahaan = $persenPensiunPerusahaan = '0%';
                $persenKesehatanKaryawan = $persenTKKaryawan = $persenPensiunKaryawan = '0%';
                $maksPensiun = $maksKesehatan = 0;
                $tipePotongan = $bpjsDitanggung = null;
            }
            DB::beginTransaction(); // Mulai transaksi
        
            foreach ($userId as $users_id) {
                if ($jenisBPJS !== 'HARIAN') {
                    $gajiPokok = GajiPokok::where('users_id', $users_id)
                        ->where('gaji_pokok.gapok_status', 1)
                        ->value('gapok_nilai');
                } else {
                    $gajiPokok = SlipGaji::Join('mst_componen as mc', 'mc.componen_code', '=', 'slip_gaji.componen_code')
                    ->where('mc.componen_tipe', 'gaji')
                    ->where('slip_gaji.users_id', $users_id)
                    ->where('slip_gaji.slip_bulan', $bulan)
                    ->where('slip_gaji.slip_tahun', $tahun)
                    ->whereNull('slip_gaji.deleted_at')
                    ->value('slip_nilai');
                }
                $totalLembur = 0; // reset tiap ganti user
                $componenBpjs = $cekBPJS->pluck('componen_code');
                $profile = Profiles::leftJoin('mst_ptkp as mp', 'mp.mariage_status', '=', 'profiles.mariage_status')
                ->where('users_id', $users_id)
                ->select('profiles.birthdate', 'profiles.mariage_status', 'mp.kode_ptkp')
                ->first();
                $umur = $profile->birthdate;
                $mariage_status = $profile->mariage_status;
                $cek_umur = $umur ? Carbon::parse($umur)->age : null;
                $umur_pensiun = MasterBpjsUmur::where('usia_status', 1)->value('usia'); 
        
                $pendapatanLain = SlipGaji::Join('mst_componen as mc', 'mc.componen_code', '=', 'slip_gaji.componen_code')
                ->where('slip_gaji.users_id', $users_id)
                ->where('slip_gaji.slip_bulan', $bulan)
                ->where('slip_gaji.slip_tahun', $tahun)
                ->whereNull('slip_gaji.deleted_at')
                ->whereIn('mc.componen_tipe', ['pendapatan', 'tunjangan', 'tunjangan_jabatan', 'tunjangan_tetap', 'tunjangan_khusus'])
                ->select('slip_gaji.slip_nilai', 'mc.componen_name')
                ->get();
        
                $pendapatanLain = $pendapatanLain->sum('slip_nilai');
                $totalPendapatanLain = $gajiPokok + $pendapatanLain;
                $potonganAll = SlipGaji::Join('mst_componen as mc', 'mc.componen_code', '=', 'slip_gaji.componen_code')
                ->where('slip_gaji.users_id', $users_id)
                ->where('slip_gaji.slip_bulan', $bulan)
                ->where('slip_gaji.slip_tahun', $tahun)
                ->whereIn('mc.componen_tipe', ['potongan', 'potongan_cdt'])
                ->whereNull('slip_gaji.deleted_at')
                ->select('slip_gaji.slip_nilai', 'mc.componen_name')
                ->get();
        
                $potonganAll = $potonganAll->sum('slip_nilai');
                // return $potonganAll;
                $kodePTKP = $profile->kode_ptkp;
                $nilaiTER = MasterPPH21::select('kategori', 'tarif_minimal', 'tarif_maksimal', 'tarif_pajak')
                ->where('kategori', $kodePTKP)
                ->get();
                // return $nilaiTER;
            
                $lemburGajiNominal = SlipGaji::whereIn('componen_code', $componenCodeLembur)
                    ->where('users_id', $users_id)
                    ->where('slip_bulan', $bulan)
                    ->where('slip_tahun', $tahun)
                    ->whereNull('deleted_at')
                    ->pluck('slip_nilai');
            
                // Hitung total lembur untuk user ini
                $totalLembur = $lemburGajiNominal->sum();
                
                $nilaiLembur_regulerFix = $totalLembur / 173;
                if ($jenisLembur === 'paket') {
                    $nominalLembur = $nilai_lembur;
                } else {
                    $nominalLembur = $nilaiLembur_regulerFix;
                }
        
                // cek inputan jam&nominal lembur
                $inputNominalLemburCek = SlipGaji::where('componen_code', 'nominal_lembur')
                ->where('users_id', $users_id)
                ->where('slip_bulan', $bulan)
                ->where('slip_tahun', $tahun)
                ->whereNull('slip_gaji.deleted_at')
                ->select('slip_nilai')
                ->first();

                $inputJamLemburCek = SlipGaji::where('componen_code', 'jam_lembur')
                ->where('users_id', $users_id)
                ->where('slip_bulan', $bulan)
                ->where('slip_tahun', $tahun)
                ->whereNull('slip_gaji.deleted_at')
                ->select('slip_nilai')
                ->first();

               // Ambil nilainya dari objek
                $nominalVal = $inputNominalLemburCek->slip_nilai ?? 0;
                $jamVal = $inputJamLemburCek->slip_nilai ?? 0;
        
                // Jika nominal lembur tidak ada atau 0, hitung ulang
                if (is_null($nominalVal) || $nominalVal == 0) {
                    $nominalLembur = $nominalLembur * floatval($jamVal);
                } else {
                    $nominalLembur = floatval($nominalVal);
                }
                $nominalLembur = round($nominalLembur);
        
                if ($jenisLembur === 'ump') {
                    $nominalLemburIsi = $nominalLembur;
                } else {
                    $nominalLemburIsi = $nominalLembur;
                }
                // return $nominalLemburIsi;
                // masukan data lembur
                $lemburCode = MasterComponen::where('componen_tipe', 'lembur')->value('componen_code');
                $slipCek = SlipGaji::where('users_id', $users_id)
                ->where('componen_code', 'total_gaji')
                ->where('slip_bulan', $r->bulan)
                ->where('slip_tahun', $r->tahun)
                ->whereNull('deleted_at')
                ->selectRaw('id , users_id')
                ->get();

                // return $users_id;

                $exist = $slipCek->isNotEmpty();
                
                // $exist = SlipGaji::whereifExist($users_id, $r->bulan, $r->tahun, $lemburCode);
                $id = null;

                if (!$exist) {
                    $slipExist = SlipGaji::Join('mst_componen as mc', 'mc.componen_code', '=', 'slip_gaji.componen_code')
                    ->where('mc.componen_tipe', 'gaji')
                    ->where('slip_gaji.users_id', $users_id)
                    ->where('slip_gaji.slip_bulan', $r->bulan)
                    ->where('slip_gaji.slip_tahun', $r->tahun)
                    ->first();
                    if ($slipExist) {
                        
                        $insertLembur = [     
                            'users_id' => $users_id,
                            'customer_code' => $r->customer_code,
                            'slip_bulan' => $r->bulan,
                            'slip_tahun' => $r->tahun,
                            'componen_code' => $lemburCode,
                            'slip_nilai' => $nominalLemburIsi,
                            'config_status' => 1,
                            'created_by' => 1,
                        ];

                        $id = (new SlipGaji)->add($insertLembur);

                        if (!$id) {
                            throw new \Exception("Gagal insert lembur untuk user $users_id");
                        }
                    
                        // hitung BPJS
                        $BPJSPlus = SlipGaji::whereIn('componen_code', $componenBpjs)
                        ->where('users_id', $users_id)
                        ->where('slip_bulan', $bulan)
                        ->whereNull('deleted_at')
                        ->where('slip_tahun', $tahun)
                        ->pluck('slip_nilai');
                        $nilaiBPJSPlus = $BPJSPlus->sum();
                        if ($tipePotongan === 'upah minimum') {
                            $templateBPJS = $upahMinimum;
                        } else {
                            $templateBPJS = $gajiPokok + $nilaiBPJSPlus;
                        }
                
                        $templatePensiunBPJS = min($templateBPJS, $maksPensiun);
                        $templateKesehatanBPJS = min($templateBPJS, $maksKesehatan);
                
                        $nilaiJHT = round($templateBPJS * ($bpjs->bpjs_jht ?? 0));
                        $nilaiJKM = round($templateBPJS * ($bpjs->bpjs_jkm ?? 0));
                        $nilaiJKK = round($templateBPJS * ($bpjs->bpjs_jkk ?? 0));
                        $nilaiTKPerusahaan = round($nilaiJHT + $nilaiJKM + $nilaiJKK);
                        $nilaiKesehatanPerusahaan = round($templateKesehatanBPJS * ($bpjs->bpjsk_persen ?? 0));
                        if ($cek_umur !== null && $umur_pensiun !== null && $cek_umur >= $umur_pensiun) {
                            $nilaiPensiunPerusahaan = 0;
                            $nilaiPensiunKaryawan = 0;
                        } else {
                            $nilaiPensiunPerusahaan = round($templatePensiunBPJS * ($bpjs->bpjsp_persen ?? 0));
                            $nilaiPensiunKaryawan = round($templatePensiunBPJS * ($bpjs->bpjsp_persen_karyawan ?? 0));
                        }
                        $nilaiTKKaryawan = round($templateBPJS * ($bpjs->bpjst_persen_karyawan ?? 0));
                        $nilaiKesehatanKaryawan = round($templateKesehatanBPJS * ($bpjs->bpjsk_persen_karyawan ?? 0));
                        
                        $bpjsTKPCode = MasterComponen::where('componen_tipe', 'bpjstk_perusahaan')->value('componen_code');
                        $bpjsKPCode = MasterComponen::where('componen_tipe', 'bpjskes_perusahaan')->value('componen_code');
                        $bpjsPPCode = MasterComponen::where('componen_tipe', 'bpjspen_perusahaan')->value('componen_code');
                        $bpjsTKKCode = MasterComponen::where('componen_tipe', 'bpjstk_karyawan')->value('componen_code');
                        $bpjsKKCode = MasterComponen::where('componen_tipe', 'bpjskes_karyawan')->value('componen_code');
                        $bpjsPKCode = MasterComponen::where('componen_tipe', 'bpjspen_karyawan')->value('componen_code');
                        $insertJHT = [     
                            'users_id' => $users_id,
                            'customer_code' => $r->customer_code,
                            'slip_bulan' => $r->bulan,
                            'slip_tahun' => $r->tahun,
                            'componen_code' => 'jht',
                            'slip_nilai' => $nilaiJHT,
                            'config_status' => 1,
                            'created_by' => 1,
                        ];
                        $id = (new SlipGaji)->add($insertJHT);
                        if (!$id) {
                            throw new \Exception("Gagal insert JHT untuk user $users_id");
                        }
                
                        $insertJKM = [     
                            'users_id' => $users_id,
                            'customer_code' => $r->customer_code,
                            'slip_bulan' => $r->bulan,
                            'slip_tahun' => $r->tahun,
                            'componen_code' => 'jkm',
                            'slip_nilai' => $nilaiJKM,
                            'config_status' => 1,
                            'created_by' => 1,
                        ];
                        $id = (new SlipGaji)->add($insertJKM);
                        if (!$id) {
                            throw new \Exception("Gagal insert JKM untuk user $users_id");
                        }
                
                        $insertJKK = [     
                            'users_id' => $users_id,
                            'customer_code' => $r->customer_code,
                            'slip_bulan' => $r->bulan,
                            'slip_tahun' => $r->tahun,
                            'componen_code' => 'jkk',
                            'slip_nilai' => $nilaiJKK,
                            'config_status' => 1,
                            'created_by' => 1,
                        ];
                        $id = (new SlipGaji)->add($insertJKK);
                        if (!$id) {
                            throw new \Exception("Gagal insert JKK untuk user $users_id"); 
                        }
                        
                        $insertTKPerusahaan = [     
                            'users_id' => $users_id,
                            'customer_code' => $r->customer_code,
                            'slip_bulan' => $r->bulan,
                            'slip_tahun' => $r->tahun,
                            'componen_code' => $bpjsTKPCode,
                            'slip_nilai' => $nilaiTKPerusahaan,
                            'config_status' => 1,
                            'created_by' => 1,
                        ];
                        $id = (new SlipGaji)->add($insertTKPerusahaan);
                        if (!$id) {
                            throw new \Exception("Gagal insert BPJSTK PERUSAHAAN untuk user $users_id");
                        }
                        
                        $insertKesehatanPerusahaan = [     
                            'users_id' => $users_id,
                            'customer_code' => $r->customer_code,
                            'slip_bulan' => $r->bulan,
                            'slip_tahun' => $r->tahun,
                            'componen_code' => $bpjsKPCode,
                            'slip_nilai' => $nilaiKesehatanPerusahaan,
                            'config_status' => 1,
                            'created_by' => 1,
                        ];
                        $id = (new SlipGaji)->add($insertKesehatanPerusahaan);
                        if (!$id) {
                            throw new \Exception("Gagal insert BPJSK PERUSAHAAN untuk user $users_id");
                        }
                
                        $insertPensiunPerusahaan = [     
                            'users_id' => $users_id,
                            'customer_code' => $r->customer_code,
                            'slip_bulan' => $r->bulan,
                            'slip_tahun' => $r->tahun,
                            'componen_code' => $bpjsPPCode,
                            'slip_nilai' => $nilaiPensiunPerusahaan,
                            'config_status' => 1,
                            'created_by' => 1,
                        ];
                        $id = (new SlipGaji)->add($insertPensiunPerusahaan);
                        if (!$id) {
                            throw new \Exception("Gagal insert BPJSP PERUSAHAAN untuk user $users_id");
                        }
                
                        $insertTKKaryawan = [     
                            'users_id' => $users_id,
                            'customer_code' => $r->customer_code,
                            'slip_bulan' => $r->bulan,
                            'slip_tahun' => $r->tahun,
                            'componen_code' => $bpjsTKKCode,
                            'slip_nilai' => $nilaiTKKaryawan,
                            'config_status' => 1,
                            'created_by' => 1,
                        ];
                        $id = (new SlipGaji)->add($insertTKKaryawan);
                        if (!$id) {
                            throw new \Exception("Gagal insert BPJSTK KARYAWAN untuk user $users_id");
                        }
                
                        $insertKesehatanKaryawan = [     
                            'users_id' => $users_id,
                            'customer_code' => $r->customer_code,
                            'slip_bulan' => $r->bulan,
                            'slip_tahun' => $r->tahun,
                            'componen_code' => $bpjsKKCode,
                            'slip_nilai' => $nilaiKesehatanKaryawan,
                            'config_status' => 1,
                            'created_by' => 1,
                        ];
                        $id = (new SlipGaji)->add($insertKesehatanKaryawan);
                        if (!$id) {
                            throw new \Exception("Gagal insert BPJSK KARYAWAN untuk user $users_id");
                        }
                
                        $insertPensiunKaryawan = [     
                            'users_id' => $users_id,
                            'customer_code' => $r->customer_code,
                            'slip_bulan' => $r->bulan,
                            'slip_tahun' => $r->tahun,
                            'componen_code' => $bpjsPKCode,
                            'slip_nilai' => $nilaiPensiunKaryawan,
                            'config_status' => 1,
                            'created_by' => 1,
                        ];
                        $id = (new SlipGaji)->add($insertPensiunKaryawan);
                        if (!$id) {
                            throw new \Exception("Gagal insert BPJSP KARYAWAN untuk user $users_id");
                        }
                
                        // PPH Hitung bulan
                        $nilaiBruto = $totalPendapatanLain + $nominalLemburIsi + $nilaiKesehatanPerusahaan + $nilaiJKM + $nilaiJKK;
                        $tarifPajak = $nilaiTER->first(function ($item) use ($nilaiBruto) {
                            return $nilaiBruto >= floatval($item->tarif_minimal) && $nilaiBruto <= floatval($item->tarif_maksimal);
                        });
                        
                        $nilaiTarifPajak = $tarifPajak->tarif_pajak ?? 0;
                        $nilaiPPH21 = $nilaiBruto * $nilaiTarifPajak;
                        $PPH21Code = MasterComponen::where('componen_tipe', 'potongan_pph')->value('componen_code');
                        $insertPPH21 = [     
                            'users_id' => $users_id,
                            'customer_code' => $r->customer_code,
                            'slip_bulan' => $r->bulan,
                            'slip_tahun' => $r->tahun,
                            'componen_code' => $PPH21Code,
                            'slip_nilai' => $nilaiPPH21,
                            'config_status' => 1,
                            'created_by' => 1,
                        ];
                        $id = (new SlipGaji)->add($insertPPH21); 
                        if (!$id) {
                            throw new \Exception("Gagal insert PPH21 untuk user $users_id");
                        }

                        $totalPendapatan = $totalPendapatanLain + $nominalLemburIsi + $nilaiKesehatanPerusahaan + $nilaiPensiunPerusahaan + $nilaiTKPerusahaan;
                        $insertTotalPendapatan = [     
                            'users_id' => $users_id,
                            'customer_code' => $r->customer_code,
                            'slip_bulan' => $r->bulan,
                            'slip_tahun' => $r->tahun,
                            'componen_code' => 'total_pendapatan',
                            'slip_nilai' => $totalPendapatan,
                            'config_status' => 1,
                            'created_by' => 1,
                        ];
                        $id = (new SlipGaji)->add($insertTotalPendapatan); 
                        if (!$id) {
                            throw new \Exception("Gagal insert PPH21 untuk user $users_id");
                        }
                        
                        $totalPotongan = $potonganAll + $nilaiPPH21 + $nilaiKesehatanPerusahaan + $nilaiPensiunPerusahaan + $nilaiTKPerusahaan + $nilaiKesehatanKaryawan + $nilaiTKKaryawan + $nilaiPensiunKaryawan;
                        // $data = [
                        //     $potonganAll,
                        //     $nilaiPPH21,
                        //     $nilaiKesehatanPerusahaan,
                        //     $nilaiPensiunPerusahaan,
                        //     $nilaiKesehatanKaryawan,
                        //     $nilaiTKPerusahaan,
                        //     $nilaiTKKaryawan,
                        //     $nilaiPensiunKaryawan,
                        //     $totalPotongan
                        // ];
                        // return $data;
                        $insertTotalPotongan = [     
                            'users_id' => $users_id,
                            'customer_code' => $r->customer_code,
                            'slip_bulan' => $r->bulan,
                            'slip_tahun' => $r->tahun,
                            'componen_code' => 'total_potongan',
                            'slip_nilai' => $totalPotongan,
                            'config_status' => 1,
                            'created_by' => 1,
                        ];
                        $id = (new SlipGaji)->add($insertTotalPotongan); 
                        if (!$id) {
                            throw new \Exception("Gagal insert PPH21 untuk user $users_id");
                        }

                        $totalGaji = $totalPendapatan - $totalPotongan;
                        $insertTotalGaji = [     
                            'users_id' => $users_id,
                            'customer_code' => $r->customer_code,
                            'slip_bulan' => $r->bulan,
                            'slip_tahun' => $r->tahun,
                            'componen_code' => 'total_gaji',
                            'slip_nilai' => $totalGaji,
                            'config_status' => 1,
                            'created_by' => 1,
                        ];
                        $id = (new SlipGaji)->add($insertTotalGaji); 
                        if (!$id) {
                            throw new \Exception("Gagal insert PPH21 untuk user $users_id");
                        }
                    }
                }
                // if ($exist) {
                //     throw new \Exception("Data untuk user $users_id bulan $r->bulan tahun $r->tahun sudah ada.");
                // }
                // return $insertTotalGaji;
            }
            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Semua data berhasil disimpan.']);
        } catch (\Exception $e) {
            DB::rollBack(); // Ada error, batalkan semua transaksi
        
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menyimpan data: ' . $e->getMessage(),
            ], 500);
        }
    }


    public function getKehadiranGaji(Request $r)
    {   
        $bulan = (int) $r->slip_bulan;
        $cekApprovalExist = SalaryApproval::where('customer_code', $r->customer)
        ->where('bulan', $bulan)
        ->where('tahun', $r->slip_tahun)
        ->value('attendance_approve');

        if ($cekApprovalExist === 0 || $cekApprovalExist === null) {
            return response()->json([
                'status' => false,
                'message' => 'Kehadiran belum divalidasi HR!',
                'code' => 400
            ], 400);
        }

        $tipe_customer = SiteBpjs::leftJoin('mst_bpjs as mb', 'mb.bpjs_code', '=', 'site_bpjs.bpjs_code')
        ->select('mb.bpjs_name')
        ->where('site_bpjs.customer_code', $r->customer)
        ->where('site_bpjs.bpjs_status', 1)
        ->first();
        $customer_tipe = $tipe_customer->bpjs_name;

        $usersId = Placement::leftJoin('users as u', 'u.id', '=', 'placement.users_id')->where('placement.customer_code', $r->customer)->where('u.status', 1)->pluck('placement.users_id')->toArray();
        $periodeAttendance = MasterCutoff::select('cutoff_start', 'cutoff_end', 'cutoff_gaji')
            ->where('customer_code', $r->customer)
            ->first();

        // $periode = $periodeAttendance ? $periodeAttendance->cutoff_start . '-' . $periodeAttendance->cutoff_end : null;
        $periode = $r->from . ' s/d ' . $r->to;
        $gaji = $periodeAttendance ? $periodeAttendance->cutoff_gaji : null;

        $usersData = [];

        if ($r->has('users_id')) {
            $usersId = [$r->users_id];
        }

        foreach ($usersId as $userId) {
            $data = collect((new Attendee)->getDataForExport($r, $userId));
            // return $data;
            
            // Pastikan hanya mengambil data sesuai users_id
            $filteredData = $data->where('users_id', $userId)->values(); 
            $namaKaryawan = Profiles::where('users_id', $userId)->pluck('profile_name')->first();
            $nik = Profiles::where('users_id', $userId)->pluck('nik')->first();

            $absence = Absence::where('absence.users_id', $userId)
            ->leftJoin('absence_detail as ad', 'ad.absence_id', '=', 'absence.id')
            ->leftJoin('mst_absence_type as mat', 'mat.absence_code', '=', 'absence.absence_code')
            ->select('absence.users_id', 'mat.absence_name', 'ad.absence_date')
            ->whereIn('absence.approval_1', [1, 0])
            ->whereIn('absence.approval_2', [1, 0])
            ->where('absence.absence_date', '>=', $r->from)
            ->where('absence.absence_date', '<=', $r->to)
            ->count();
            
            $countHadirAlasan = 0;
            $countHariKerja = 0;

            // hitung gaji tunjangan
            $gajiTunjangan = GajiPokok::select('users_id', 'gapok_nilai', 'tunjangan_khusus', 'tunjangan_jabatan', 'tunjangan_tetap')
                ->where('users_id', $userId)
                ->where('gapok_status', 1)
                ->first(); // Ambil satu baris data

            // Pastikan data tidak null sebelum mengakses gapok_nilai
            $gajiPokok = $gajiTunjangan ? $gajiTunjangan->gapok_nilai : 0;
            $tunjanganJabatan = $gajiTunjangan ? $gajiTunjangan->tunjangan_jabatan : 0;
            $tunjanganTetap = $gajiTunjangan ? $gajiTunjangan->tunjangan_tetap : 0;
            $tunjanganKhusus = $gajiTunjangan ? $gajiTunjangan->tunjangan_khusus : 0;


            foreach ($filteredData as $key => $value) {
                $value->day = str_replace(' ', '', $value->day);
                $value->keterangan = strtoupper($value->keterangan);
                $value->alasan = strtoupper($value->alasan);

                if ($value->attendee_time_in > $value->schedule_in) {
                    $value->late_duration = $value->late_duration;
                } else {
                    $value->late_duration = '';
                }

                if (
                    ($value->keterangan == null && $value->alasan == null && $value->attendee_time_in == null && $value->attendee_time_out == null) ||
                    ($value->keterangan == null && $value->alasan == null && $value->attendee_time_in != null && $value->attendee_time_out == null)
                ) {
                    $value->alasan = 'M';
                }

                if (
                    ($value->day == 'Saturday' && $value->schedule_in == '00:00:00' && $value->schedule_out == '00:00:00') ||
                    ($value->day == 'Sunday' && $value->schedule_in == '00:00:00' && $value->schedule_out == '00:00:00')
                ) {
                    $value->keterangan = 'OFF';
                    $value->alasan = 'OFF';
                }

                if (strtoupper($value->schedule_name) == 'OFF') {
                    $value->keterangan = 'OFF';
                    $value->alasan = 'OFF';
                }

                if ($value->schedule_in == '00:00:00') {
                    $value->late_duration = '';
                }

                if (str_contains($value->pulang_cepat, '-')) {
                    $value->pulang_cepat = '00:00:00';
                }
                if (str_contains($value->lembur, '-')) {
                    $value->lembur = '00:00:00';
                }
                if (str_contains($value->multiplikasi, '-')) {
                    $value->multiplikasi = '00:00:00';
                }

                // Hitung jumlah hari hadir dan hari kerja
                if (empty($value->alasan)) {
                    $countHadirAlasan++;
                }
                if (strtoupper($value->alasan) !== "OFF") {
                    $countHariKerja++;
                }

                $totalHariHadir = $countHadirAlasan + $absence;
                $cdt = $countHariKerja - $totalHariHadir;
            }

            $gajiPokok = (float) $gajiPokok; 
            $countHadirAlasan = (int) $countHadirAlasan; 
            $countHariKerja = (int) $countHariKerja; 
            $tunjanganJabatan = (float) $tunjanganJabatan; 
            $tunjanganKhusus = (float) $tunjanganKhusus; 
            $tunjanganTetap = (float) $tunjanganTetap; 
            $cdt = (int) $cdt;
            $nilaiGaji = 0;

            // Periksa tipe customer
            if ($tipe_customer && strtoupper($tipe_customer->bpjs_name) === "HARIAN") {
                // Jika tipe customer adalah "HARIAN", gunakan rumus hari hadir * gaji pokok
                if ($countHariKerja > 0) {
                    $nilaiGaji = ($countHadirAlasan * $gajiPokok);
                } else {
                    $nilaiGaji = 0; // Menghindari division by zero
                }
            } else {
                // Jika bukan "HARIAN", gunakan langsung nilai gaji pokok
                $nilaiGaji = $gajiPokok;
            }
            if ($tipe_customer && strtoupper($tipe_customer->bpjs_name) === "HARIAN") {
                $nilaiCdt = 0;
            } else {
                // Jika bukan "HARIAN", gunakan langsung nilai gaji pokok
                $nilaiCdt = ($cdt * $gajiPokok) / $countHariKerja;
            }
            $nilaiGaji = round($nilaiGaji, 2);


            // Simpan hasil untuk tiap usersId
            $usersData[] = [
                'user' => $userId,
                'nik' => $nik,
                // 'data' => $filteredData,
                'Nama' => $namaKaryawan,
                'jenis_upah' => $customer_tipe,
                'cutoff' => $periode,
                'gaji' => $gaji,
                'hari_hadir' => $countHadirAlasan,
                'cuti_ditanggung' => $absence,
                'jumlah_hari_hadir' => $totalHariHadir,
                'cdt' => $cdt,
                'hari_kerja' => $countHariKerja,
                'gaji_pokok' => $nilaiGaji,
                'tunjangan_jabatan' => $tunjanganJabatan,
                'tunjangan_khusus' => $tunjanganKhusus,
                'tunjangan_tetap' => $tunjanganTetap,
                'cdt_nilai' => $nilaiCdt
            ];
        }

        // Return data dalam format JSON
        return response()->json([
            'status' => 'success',
            'data' => $usersData
        ], 200);
    }


    public function getLembur(Request $r)
    { 
        $tipe_customer = SiteBpjs::leftJoin('mst_bpjs as mb', 'mb.bpjs_code', '=', 'site_bpjs.bpjs_code')
        ->select('mb.bpjs_name')
        ->where('site_bpjs.customer_code', $r->customer)
        ->where('site_bpjs.bpjs_status', 1)
        ->first();
        $customer_tipe = $tipe_customer->bpjs_name;

        $jenis_lembur = Lembur::select('jenis_lembur', 'nilai_lembur')->where('customer_code', $r->customer)
        ->first();
        $jenisLembur = $jenis_lembur->jenis_lembur;
        $nilai_lembur = $jenis_lembur->nilai_lembur;

        $komponen_lembur = Lembur::leftJoin('mst_componen as mc', 'mc.componen_code', '=', 'lembur.componen_code' )
        ->where('lembur.customer_code', $r->customer)
        ->pluck('mc.componen_name')
        ->toArray();

        $Ump = MasterUmp::where('ump_status', 1)->where('customer_code', $r->customer)->pluck('ump_nilai');

        $usersId = Placement::leftJoin('users as u', 'u.id', '=', 'placement.users_id')->where('placement.customer_code', $r->customer)->where('u.status', 1)->pluck('placement.users_id')->toArray();
        $periodeAttendance = MasterCutoff::select('cutoff_start', 'cutoff_end', 'cutoff_gaji')
            ->where('customer_code', $r->customer)
            ->first();

        // $periode = $periodeAttendance ? $periodeAttendance->cutoff_start . '-' . $periodeAttendance->cutoff_end : null;
        $periode = $r->from . ' s/d ' . $r->to;
        $gaji = $periodeAttendance ? $periodeAttendance->cutoff_gaji : null;

        $usersData = [];

        $bulan = (int) $r->slip_bulan; 
        $tahun = (int) $r->slip_tahun;

        $bulan++; // Tambah 1 ke bulan

        if ($bulan > 12) {
            $bulan = 1;
            $tahun++;
        }

        $bulan = (string) $bulan;
        $tahun = (string) $tahun;
       
        if ($r->has('users_id')) {
            $usersId = [$r->users_id];
        }

        $cekApprovalExist = SalaryApproval::where('customer_code', $r->customer)
        ->where('bulan', $bulan)
        ->where('tahun', $tahun)
        ->value('attendance_approve');

        if ($cekApprovalExist === 0 || $cekApprovalExist === null) {
            return response()->json([
                'status' => false,
                'message' => 'Kehadiran belum divalidasi HR!',
                'code' => 400
            ], 400);
        }

        foreach ($usersId as $userId) {
            $data = collect((new Attendee)->getDataForExport($r, $userId));
            // return $data;
            
            // Pastikan hanya mengambil data sesuai users_id
            $filteredData = $data->where('users_id', $userId)->values(); 
            $namaKaryawan = Profiles::where('users_id', $userId)->pluck('profile_name')->first();
            $nik = Profiles::where('users_id', $userId)->pluck('nik')->first();

            $absence = Absence::where('absence.users_id', $userId)
            ->leftJoin('absence_detail as ad', 'ad.absence_id', '=', 'absence.id')
            ->leftJoin('mst_absence_type as mat', 'mat.absence_code', '=', 'absence.absence_code')
            ->select('absence.users_id', 'mat.absence_name', 'ad.absence_date')
            ->whereIn('absence.approval_1', [1, 0])
            ->whereIn('absence.approval_2', [1, 0])
            ->where('absence.absence_date', '>=', $r->from)
            ->where('absence.absence_date', '<=', $r->to)
            ->count();
            
            $countHadirAlasan = 0;
            $countHariKerja = 0;

            // hitung gaji tunjangan
            $gajiTunjangan = GajiPokok::select('users_id', 'gapok_nilai', 'tunjangan_khusus', 'tunjangan_jabatan', 'tunjangan_tetap')
                ->where('users_id', $userId)
                ->where('gapok_status', 1)
                ->first(); // Ambil satu baris data

            $dataLembur = SlipGaji::select('slip_gaji.slip_nilai', 'slip_gaji.lembur_efektif', 'slip_gaji.componen_code')
            ->leftJoin('mst_componen as mc', 'mc.componen_code', '=', 'slip_gaji.componen_code')
            ->where('slip_gaji.users_id', $userId)
            ->where('slip_gaji.slip_bulan', $bulan)
            ->where('slip_gaji.slip_tahun', $tahun)
            ->whereNull('slip_gaji.deleted_at')
            ->where('mc.componen_tipe', "lembur")
            ->first();
            $nominal_lembur_fix = $dataLembur ? round($dataLembur->slip_nilai) : 0;
            $jam_lembur_fix = $dataLembur ? round($dataLembur->lembur_efektif) : 0;

            // Pastikan data tidak null sebelum mengakses gapok_nilai
            $gajiPokok = $gajiTunjangan ? $gajiTunjangan->gapok_nilai : 0;
            $tunjanganJabatan = $gajiTunjangan ? $gajiTunjangan->tunjangan_jabatan : 0;
            $tunjanganTetap = $gajiTunjangan ? $gajiTunjangan->tunjangan_tetap : 0;
            $tunjanganKhusus = $gajiTunjangan ? $gajiTunjangan->tunjangan_khusus : 0;

            $jam_lembur = SlipGaji::select('lembur_efektif')
            ->where('slip_bulan', $bulan)
            ->where('slip_tahun', $tahun)
            ->where('users_id', $userId)
            ->whereNull('deleted_at')
            ->value('lembur_efektif') ?? 0;

            foreach ($filteredData as $key => $value) {
                $value->day = str_replace(' ', '', $value->day);
                $value->keterangan = strtoupper($value->keterangan);
                $value->alasan = strtoupper($value->alasan);

                if ($value->attendee_time_in > $value->schedule_in) {
                    $value->late_duration = $value->late_duration;
                } else {
                    $value->late_duration = '';
                }

                if (
                    ($value->keterangan == null && $value->alasan == null && $value->attendee_time_in == null && $value->attendee_time_out == null) ||
                    ($value->keterangan == null && $value->alasan == null && $value->attendee_time_in != null && $value->attendee_time_out == null)
                ) {
                    $value->alasan = 'M';
                }

                if (
                    ($value->day == 'Saturday' && $value->schedule_in == '00:00:00' && $value->schedule_out == '00:00:00') ||
                    ($value->day == 'Sunday' && $value->schedule_in == '00:00:00' && $value->schedule_out == '00:00:00')
                ) {
                    $value->keterangan = 'OFF';
                    $value->alasan = 'OFF';
                }

                if (strtoupper($value->schedule_name) == 'OFF') {
                    $value->keterangan = 'OFF';
                    $value->alasan = 'OFF';
                }

                if ($value->schedule_in == '00:00:00') {
                    $value->late_duration = '';
                }

                if (str_contains($value->pulang_cepat, '-')) {
                    $value->pulang_cepat = '00:00:00';
                }
                if (str_contains($value->lembur, '-')) {
                    $value->lembur = '00:00:00';
                }
                if (str_contains($value->multiplikasi, '-')) {
                    $value->multiplikasi = '00:00:00';
                }

                // Hitung jumlah hari hadir dan hari kerja
                if (empty($value->alasan)) {
                    $countHadirAlasan++;
                }
                if (strtoupper($value->alasan) !== "OFF") {
                    $countHariKerja++;
                }

                $totalHariHadir = $countHadirAlasan + $absence;
                $cdt = $countHariKerja - $totalHariHadir;
            }

            if ($jenisLembur === "ump") {
                $totalPemotonganLembur = $Ump;
            } elseif ($jenisLembur !== "paket") {
                $komponen_nilai = [];
            
                if (in_array("Tunjangan Jabatan", $komponen_lembur)) {
                    $komponen_nilai["Tunjangan Jabatan"] = $tunjanganJabatan;
                }
                if (in_array("Tunjangan Tetap", $komponen_lembur)) {
                    $komponen_nilai["Tunjangan Tetap"] = $tunjanganTetap;
                }
                if (in_array("Gaji Pokok", $komponen_lembur)) {
                    $komponen_nilai["Gaji Pokok"] = $gajiPokok;
                }
                if (in_array("Tunjangan Khusus", $komponen_lembur)) {
                    $komponen_nilai["Tunjangan Khusus"] = $tunjanganKhusus;
                }
            
                $totalPemotonganLembur = array_sum($komponen_nilai);
            } else {
                $totalPemotonganLembur = $nilai_lembur;
            }
            $hitunganLembur = $totalPemotonganLembur[0];
            $gajiPokok = (float) $gajiPokok; 
            $countHadirAlasan = (int) $countHadirAlasan; 
            $countHariKerja = (int) $countHariKerja; 
            $tunjanganJabatan = (float) $tunjanganJabatan; 
            $tunjanganKhusus = (float) $tunjanganKhusus; 
            $tunjanganTetap = (float) $tunjanganTetap; 
            $cdt = (int) $cdt;
            $nilaiGaji = 0;

            $nilai_lembur_efektif = $hitunganLembur / 173;
            
            $pecahan = $nilai_lembur_efektif - floor($nilai_lembur_efektif);
            if ($jenisLembur === 'paket') {
                $nominal_lembur = floor($nilai_lembur);
            } else {
                $nominal_lembur = ($pecahan * 100 >= 50) ? ceil($nilai_lembur_efektif) : floor($nilai_lembur_efektif);
            }
            

            // Periksa tipe customer
            if ($tipe_customer && strtoupper($tipe_customer->bpjs_name) === "HARIAN") {
                // Jika tipe customer adalah "HARIAN", gunakan rumus hari hadir * gaji pokok
                if ($countHariKerja > 0) {
                    $nilaiGaji = ($countHadirAlasan * $gajiPokok);
                } else {
                    $nilaiGaji = 0; // Menghindari division by zero
                }
            } else {
                // Jika bukan "HARIAN", gunakan langsung nilai gaji pokok
                $nilaiGaji = $gajiPokok;
            }
            if ($tipe_customer && strtoupper($tipe_customer->bpjs_name) === "HARIAN") {
                $nilaiCdt = 0;
            } else {
                // Jika bukan "HARIAN", gunakan langsung nilai gaji pokok
                $nilaiCdt = ($cdt * $gajiPokok) / $countHariKerja;
            }
            $nilaiGaji = round($nilaiGaji, 2);


            // Simpan hasil untuk tiap usersId
            $usersData[] = [
                'user' => $userId,
                'customer' => $r->customer,
                'nik' => $nik,
                // 'data' => $filteredData,
                'Nama' => $namaKaryawan,
                'jenis_upah' => $customer_tipe,
                'bulan' => $bulan,
                'tahun' => $tahun,
                'cutoff' => $periode,
                'gaji' => $gaji,
                'hari_hadir' => $countHadirAlasan,
                'nilai_lembur' => $totalPemotonganLembur,
                'gaji_pokok' => $nilaiGaji,
                'jam_efektif_lembur' => $jam_lembur,
                'nominal_lembur' => $nominal_lembur,
                'nominal_lembur_hasil' => $nominal_lembur_fix,
                'tunjangan_jabatan' => $tunjanganJabatan,
                'tunjangan_khusus' => $tunjanganKhusus,
                'tunjangan_tetap' => $tunjanganTetap
            ];
        }

        // Return data dalam format JSON
        return response()->json([
            'status' => 'success',
            'data' => $usersData
        ], 200);
    }

    public function getNilaiGaji($users_id)
    {
        try {
            $nik = Profiles::where('users_id', $users_id)->value('nik');
            $nama = Profiles::where('users_id', $users_id)->value('profile_name');
            $bagian = Profiles::where('users_id', $users_id)->value('profile_name');

            $data = [
                'nik' => $nik,
                'nama' => $nama,    
                'nama' => $nama,
            ];
            return $data;
            // return response()->json([
            //     'status'                            => true,
            //     'data'                              => $datatotal,                
            //     'code'                              => 200
            // ], 200);
        } catch (\Throwable $th) {
            return response()->json([
                'status'  => false,
                'message' => $th->getMessage(), // Perbaikan variabel
                'code'    => 400
            ], 400);
        }
    }
    public function ExportExcel(Request $r, $customer, $karyawan, $komponenTunjangan, $komponenPendapatan, $potonganCdt, $komponenPotongan)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');

        try {
            $spreadSheet = new Spreadsheet();
            $sheet = $spreadSheet->getActiveSheet();
            $sheet->getDefaultColumnDimension()->setWidth(16);

            // Tambahkan logo
            $logoPath = base_path('public/image/logo-kbp.png');
            if (file_exists($logoPath)) {
                $drawing = new Drawing();
                $drawing->setName('Logo KBP');
                $drawing->setDescription('Logo KBP');
                $drawing->setPath($logoPath);
                $drawing->setHeight(35); // Atur tinggi
                $drawing->setCoordinates('A1'); // Posisi logo
                $drawing->setWorksheet($sheet);
            }

            $sheet->freezePane('A6');
            $sheet->freezePane('I6');

            // Header perusahaan
            $sheet->mergeCells('B1:B2');
            $sheet->setCellValue('B1', $customer->unit_code);

            // Styling: font bold, size 22, align right + vertical center
            $sheet->getStyle('B1')->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 22,
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);
            $sheet->setCellValue('C1', 'UNIT' . ' ' . $customer->customer_tipe_company . ' ' . $customer->customer_name);
            $bulanMap = [
                '01' => 'Januari',
                '02' => 'Februari',
                '03' => 'Maret',
                '04' => 'April',
                '05' => 'Mei',
                '06' => 'Juni',
                '07' => 'Juli',
                '08' => 'Agustus',
                '09' => 'September',
                '10' => 'Oktober',
                '11' => 'November',
                '12' => 'Desember',
            ];
            
            $bulan = str_pad($r->bulan, 2, '0', STR_PAD_LEFT);
            $namaBulan = $bulanMap[$bulan];
            
            // Cek apakah startDate lebih besar dari endDate
            if ((int)$r->startDate <= (int)$r->endDate) {
                // format normal
                $sheet->setCellValue('C2', $r->startDate . '-' . $r->endDate . ' ' . $namaBulan . ' ' . $r->tahun);
            } else {
                // Ambil nama bulan sebelumnya
                $bulanSebelumnya = (int)$bulan - 1;
                if ($bulanSebelumnya === 0) {
                    $bulanSebelumnya = 12;
                }
                $bulanSebelumnyaStr = str_pad($bulanSebelumnya, 2, '0', STR_PAD_LEFT);
                $namaBulanAwal = $bulanMap[$bulanSebelumnyaStr];
            
                $sheet->setCellValue('C2', $r->startDate . ' ' . $namaBulanAwal . '-' . $r->endDate . ' ' . $namaBulan . ' ' . $r->tahun);
            }
            
            $sheet->getStyle("C1:D1")->getFont()->setBold(true);
            $sheet->getStyle("C2")->getFont()->setBold(true);
            
            $sheet->mergeCells('A4:A5');
            $sheet->setCellValue('A4', 'NIK');

            $sheet->mergeCells('B4:B5');
            $sheet->setCellValue('B4', 'NAMA KARYAWAN');

            $sheet->mergeCells('E4:E5');
            $sheet->setCellValue('E4', 'GAJI');

            // Set alignment middle & center
            $sheet->getStyle('A4:A5')->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $sheet->getStyle('B4:B5')->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $sheet->getStyle('E4:E5')->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $sheet->mergeCells('C4:D4');
            $sheet->setCellValue('C4', 'JAM');

            // Styling tengah (horizontal & vertical) tanpa bold
            $sheet->getStyle('C4:D4')->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $sheet->mergeCells('F4:H4');
            $sheet->setCellValue('F4', 'TUNJANGAN KARYAWAN');

            // Styling tengah (horizontal & vertical) tanpa bold
            $sheet->getStyle('F4:H4')->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $sheet->mergeCells('I4:J4');
            $sheet->setCellValue('I4', 'LEMBUR');
            

            // Styling tengah (horizontal & vertical) tanpa bold
            $sheet->getStyle('I4:J4')->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $sheet->setCellValue('C5', 'KERJA');
            $sheet->setCellValue('D5', 'HADIR');
            $sheet->setCellValue('F5', 'JABATAN');
            $sheet->setCellValue('G5', 'TETAP');
            $sheet->setCellValue('H5', 'KHUSUS');
            $sheet->setCellValue('I5', 'HARI');
            $sheet->setCellValue('J5', 'NOMINAL');
            

            // 1. TUNJANGAN PENDAPATAN
            $startColumnIndex = 11; // Kolom 'K'
            $ccount = $startColumnIndex;

            $columnIndexes = []; // Menyimpan kolom tertentu (uang makan dan transport)
            $columnIndexTunjanganPendapatan = []; // Menyimpan semua kolom tunjangan

            foreach ($komponenTunjangan as $c) {
                $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccount);
                $componentName = strtoupper($c->componen_name);

                $sheet->setCellValue($columnLetter . '5', $componentName);
                $columnIndexTunjanganPendapatan[] = $columnLetter;

                if ($componentName === 'TUNJANGAN MAKAN') {
                    $columnIndexes['uang_makan'] = $columnLetter;
                } elseif ($componentName === 'TUNJANGAN TRANSPORT') {
                    $columnIndexes['uang_transport'] = $columnLetter;
                }

                $ccount++;
            }

            $startLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColumnIndex);
            $endLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccount - 1);

            $sheet->mergeCells("{$startLetter}4:{$endLetter}4");
            $sheet->setCellValue("{$startLetter}4", "TUNJANGAN PENDAPATAN");

            $sheet->getStyle("{$startLetter}4")->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            // 2. ISI DATA KARYAWAN
            $kcount = 6;
            foreach ($karyawan as $k) {
                $sheet->setCellValue('A' . $kcount, $k->nik);
                $sheet->setCellValue('B' . $kcount, $k->profile_name);
                $sheet->setCellValue('C' . $kcount, $k->attendday);
                $sheet->setCellValue('D' . $kcount, $k->workday);
                $sheet->setCellValue('E' . $kcount, $k->gaji_pokok);
                $sheet->setCellValue('F' . $kcount, $k->tunjangan_jabatan);
                $sheet->setCellValue('G' . $kcount, $k->tunjangan_tetap);
                $sheet->setCellValue('H' . $kcount, $k->tunjangan_khusus);

                // Format angka ribuan
                $sheet->getStyle('I' . $kcount)->getNumberFormat()->setFormatCode('#.##0,0');
                $sheet->getStyle('J' . $kcount)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle('E' . $kcount)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle('F' . $kcount)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle('G' . $kcount)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle('H' . $kcount)->getNumberFormat()->setFormatCode('#,##0');

                // Format untuk uang makan & transport
                if (isset($columnIndexes['uang_makan'])) {
                    $sheet->setCellValue($columnIndexes['uang_makan'] . $kcount, $k->uang_makan);
                    $sheet->getStyle($columnIndexes['uang_makan'] . $kcount)->getNumberFormat()->setFormatCode('#,##0');
                }

                if (isset($columnIndexes['uang_transport'])) {
                    $sheet->setCellValue($columnIndexes['uang_transport'] . $kcount, $k->uang_transport);
                    $sheet->getStyle($columnIndexes['uang_transport'] . $kcount)->getNumberFormat()->setFormatCode('#,##0');
                }

                // Format semua kolom tunjangan lainnya
                foreach ($columnIndexTunjanganPendapatan as $col) {
                    if (!in_array($col, [$columnIndexes['uang_makan'] ?? '', $columnIndexes['uang_transport'] ?? ''])) {
                        $sheet->getStyle($col . $kcount)->getNumberFormat()->setFormatCode('#,##0');
                    }
                }

                // Format semua kolom pendapatan, potongan CDT, dan potongan lainnya akan ditambahkan setelah deklarasi kolom

                $kcount++;
            }

            // 3. PENDAPATAN LAINNYA
            $startColumnIndexPendapatan = $ccount;
            $ccountPendapatan = $startColumnIndexPendapatan;
            $columnIndexPendapatan = [];

            foreach ($komponenPendapatan as $p) {
                $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPendapatan);
                $sheet->setCellValue($columnLetter . '5', strtoupper($p->componen_name));
                $columnIndexPendapatan[] = $columnLetter;
                $ccountPendapatan++;
            }

            $startLetterPendapatan = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColumnIndexPendapatan);
            $endLetterPendapatan = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPendapatan - 1);

            $sheet->mergeCells("{$startLetterPendapatan}4:{$endLetterPendapatan}4");
            $sheet->setCellValue("{$startLetterPendapatan}4", "PENDAPATAN");

            $sheet->getStyle("{$startLetterPendapatan}4")->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $lastColumnIndex = $ccountPendapatan - 1;
            $lastColumnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastColumnIndex);

            $sheet->getStyle("A5:{$lastColumnLetter}5")->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            // 4. POTONGAN CDT
            $startColumnIndexPotonganCDT = $ccountPendapatan;
            $ccountPotongan = $startColumnIndexPotonganCDT;
            $columnIndexPotonganCDT = [];

            foreach ($potonganCdt as $p) {
                $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotongan);
                $sheet->setCellValue($columnLetter . '5', strtoupper($p->componen_name));
                $columnIndexPotonganCDT[] = $columnLetter;
                $ccountPotongan++;
            }

            $startLetterPotongan = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColumnIndexPotonganCDT);
            $endLetterPotongan = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotongan - 1);

            $sheet->mergeCells("{$startLetterPotongan}4:{$endLetterPotongan}4");
            $sheet->setCellValue("{$startLetterPotongan}4", "POTONGAN CDT");

            $sheet->getStyle("{$startLetterPotongan}4")->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $lastColumnIndexPotongan = $ccountPotongan - 1;
            $lastColumnLetterPotongan = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastColumnIndexPotongan);

            $sheet->getStyle("{$startLetterPotongan}5:{$lastColumnLetterPotongan}5")->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            // 5. POTONGAN LAINNYA
            $startColumnIndexPotongan = $ccountPotongan;
            $ccountPotonganLain = $startColumnIndexPotongan;
            $columnIndexPotongan = [];

            foreach ($komponenPotongan as $p) {
                $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotonganLain);
                $sheet->setCellValue($columnLetter . '5', strtoupper($p->componen_name));
                $columnIndexPotongan[] = $columnLetter;
                $ccountPotonganLain++;
            }

            $startLetterPotonganLain = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColumnIndexPotongan);
            $endLetterPotonganLain = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotonganLain - 1);

            $sheet->mergeCells("{$startLetterPotonganLain}4:{$endLetterPotonganLain}4");
            $sheet->setCellValue("{$startLetterPotonganLain}4", "POTONGAN");

            $sheet->getStyle("{$startLetterPotonganLain}4")->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $lastColumnIndexPotonganLain = $ccountPotonganLain - 1;
            $lastColumnLetterPotonganLain = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastColumnIndexPotonganLain);

            $sheet->getStyle("{$startLetterPotonganLain}5:{$lastColumnLetterPotonganLain}5")->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            
            $rowStart = 6;
            $rowEnd = $kcount - 1;

            foreach (array_merge($columnIndexPendapatan, $columnIndexPotonganCDT, $columnIndexPotongan) as $col) {
                $sheet->getStyle("{$col}{$rowStart}:{$col}{$rowEnd}")->getNumberFormat()->setFormatCode('#,##0');
            }

            $kcount = 6;
            foreach ($karyawan as $k) {
                $sheet->setCellValue($startLetterPotongan . $kcount, $k->potongan_cdt);
                $sheet->getStyle($startLetterPotongan . $kcount)->getNumberFormat()->setFormatCode('#,##0');
                $kcount++;
            }
            $kcount = 6;
            foreach ($karyawan as $k) {
                $sheet->setCellValue($startLetterPotongan . $kcount, $k->potongan_cdt);
                $sheet->getStyle($startLetterPotongan . $kcount)->getNumberFormat()->setFormatCode('#,##0');
                $kcount++;
            }

            // Ambil baris dan kolom terakhir yang terisi data
            $highestRow = $sheet->getHighestRow();
            $highestColumn = $sheet->getHighestColumn(); // Contoh: 'G'

            // Tentukan range border mulai dari baris 4 ke bawah
            $range = 'A4:' . $highestColumn . $highestRow;

            // Tambahkan border ke range tersebut
            $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(
                \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN
            )->setColor(
                new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_BLACK)
            );

            foreach (range('A', $highestColumn) as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            if (!File::isDirectory(base_path('public/excel'))) {
                File::makeDirectory(base_path('public/excel'));
            }
            if (!File::isDirectory(base_path('public/excel/slip'))) {
                File::makeDirectory(base_path('public/excel/slip'));
            }


            // Bersihkan nama customer untuk nama file
            $customer_name = preg_replace('/[^A-Za-z0-9_\-]/', '_', $customer->customer_name ?? 'default');
            $tahun = $r->tahun;
            $file_name = "template_slip_{$customer_name}_{$namaBulan}_{$tahun}.xls";
            $path = base_path("public/excel/slip/{$file_name}");

            // Simpan file
            $writer = new Xls($spreadSheet);
            $writer->save($path);

            return $file_name;

        } catch (\Exception $e) {
            \Log::error('ExportExcel error: ' . $e->getMessage());
            return null;
        }
    }

    public function exportData(Request $r)
    {
        $customer = MasterCustomer::select('customer_code', 'customer_name', 'unit_code', 'customer_tipe_company')
            ->where('status', 1)
            ->where('customer_code', $r->customer_code)
            ->first(); // hanya satu customer

        if (!$customer) {
            return response()->json([
                'code' => 404,
                'message' => 'Customer tidak ditemukan.'
            ]);
        }

        $subSiteBpjs = "
        SELECT sb1.*
        FROM site_bpjs sb1
        INNER JOIN (
            SELECT customer_code, MAX(id) as max_id
            FROM site_bpjs
            WHERE bpjs_status = '1'
            GROUP BY customer_code
        ) sb2 ON sb1.customer_code = sb2.customer_code AND sb1.id = sb2.max_id
        ";
        
        $karyawan = DB::table('profiles')
        ->select(
            'profiles.users_id',
            'profiles.profile_name',
            'profiles.nik',
            'gaji_pokok.gapok_nilai',
            'gaji_pokok.tunjangan_tetap',
            'gaji_pokok.tunjangan_khusus',
            'gaji_pokok.tunjangan_jabatan',
            'attendee_summary.workday',
            'attendee_summary.attendday',
            'attendee_summary.cdt',
            'mst_bpjs.bpjs_name',
            'tunjangan.uang_makan',
            'tunjangan.uang_transport',
            'tunjangan.tipe_tunjangan'
        )
        ->leftJoin('placement', 'placement.users_id', '=', 'profiles.users_id')
        ->leftJoin('placement_departemen', 'placement_departemen.users_id', '=', 'profiles.users_id')
        ->leftJoin('tunjangan', 'tunjangan.departemen_code', '=', 'placement_departemen.departemen_code')
        ->leftJoin('gaji_pokok', 'gaji_pokok.users_id', '=', 'profiles.users_id')
        ->leftJoin('attendee_summary', 'attendee_summary.users_id', '=', 'profiles.users_id')
        ->leftJoin(DB::raw("($subSiteBpjs) as site_bpjs"), 'site_bpjs.customer_code', '=', 'placement.customer_code')
        ->leftJoin('mst_bpjs', 'mst_bpjs.bpjs_code', '=', 'site_bpjs.bpjs_code')
        ->where('placement.customer_code', $r->customer_code)
        ->where('attendee_summary.bulan', $r->bulan)
        ->where('attendee_summary.tahun', $r->tahun)
        ->where('gaji_pokok.gapok_status', 1)
        ->where('mst_bpjs.bpjs_status', 1)
        ->get();
    
        // Tambahkan nilai gaji_pokok tergantung status harian atau tidak
        $karyawan->map(function ($item) {
            if (strtoupper($item->bpjs_name) === 'HARIAN') {
                $item->gaji_pokok = $item->gapok_nilai * $item->workday;
                $item->potongan_cdt = 0;
            } else {
                $item->gaji_pokok = $item->gapok_nilai;
        
                if ($item->attendday > 0) {
                    $nilaiPerHari = $item->gapok_nilai / $item->attendday;
                    $item->potongan_cdt = $nilaiPerHari * $item->cdt;
                } else {
                    $item->potongan_cdt = 0;
                }
            }
        
            // Proses tunjangan makan & transport berdasarkan tipe
            if (isset($item->tipe_tunjangan) && strtoupper($item->tipe_tunjangan) === 'BULAN') {
                $item->uang_makan = (float) $item->uang_makan;
                $item->uang_transport = (float) $item->uang_transport;
            } else {
                $item->uang_makan = null;
                $item->uang_transport = null;
            }
        
            $item->gaji_pokok = (float) $item->gaji_pokok;
            $item->tunjangan_tetap = (float) $item->tunjangan_tetap;
            $item->tunjangan_khusus = (float) $item->tunjangan_khusus;
            $item->tunjangan_jabatan = (float) $item->tunjangan_jabatan;
            $item->potongan_cdt = (float) $item->potongan_cdt;
        
            return $item;
        });
        
        $komponenTunjangan = DB::table('site_componen')
            ->join('mst_componen', 'site_componen.componen_code', '=', 'mst_componen.componen_code')
            ->select(
                'mst_componen.componen_code',
                'mst_componen.componen_name',
                'site_componen.componen_status',
                'site_componen.customer_code'
            )
            ->where('site_componen.customer_code', $r->customer_code)
            ->where('site_componen.componen_status', 1)
            ->where('mst_componen.componen_tipe', 'tunjangan')
            ->orderBy('site_componen.componen_code', 'asc') 
            ->get();
        $komponenPendapatan = DB::table('site_componen')
            ->join('mst_componen', 'site_componen.componen_code', '=', 'mst_componen.componen_code')
            ->select(
                'mst_componen.componen_code',
                'mst_componen.componen_name',
                'site_componen.componen_status',
                'site_componen.customer_code'
            )
            ->where('site_componen.customer_code', $r->customer_code)
            ->where('site_componen.componen_status', 1)
            ->where('mst_componen.componen_tipe', 'pendapatan')
            ->orderBy('site_componen.componen_code', 'asc') 
            ->get();
        $potonganCdt = DB::table('site_componen')
            ->join('mst_componen', 'site_componen.componen_code', '=', 'mst_componen.componen_code')
            ->select(
                'mst_componen.componen_code',
                'mst_componen.componen_name',
                'site_componen.componen_status',
                'site_componen.customer_code'
            )
            ->where('site_componen.customer_code', $r->customer_code)
            ->where('site_componen.componen_status', 1)
            ->where('mst_componen.componen_tipe', 'potongan_cdt')
            ->orderBy('site_componen.componen_code', 'asc') 
            ->get();
        $komponenPotongan = DB::table('site_componen')
            ->join('mst_componen', 'site_componen.componen_code', '=', 'mst_componen.componen_code')
            ->select(
                'mst_componen.componen_code',
                'mst_componen.componen_name',
                'site_componen.componen_status',
                'site_componen.customer_code'
            )
            ->where('site_componen.customer_code', $r->customer_code)
            ->where('site_componen.componen_status', 1)
            ->where('mst_componen.componen_tipe', 'potongan')
            ->orderBy('site_componen.componen_code', 'asc') 
            ->get();

        // Export ke Excel
        $file_name = $this->ExportExcel($r, $customer, $karyawan, $komponenTunjangan, $komponenPendapatan, $potonganCdt, $komponenPotongan);

        if (!$file_name) {
            return response()->json([
                'code' => 500,
                'message' => 'Gagal mengekspor data ke Excel.'
            ]);
        }

        return response()->json([
            'code' => 200,
            'message' => 'Export berhasil.',
            'data' => url("excel/slip/{$file_name}")
        ]);
    }

    public function ExportExcelSalary($r, $customer, $karyawan, $komponenTunjangan, $komponenPendapatan, $potonganCdt, $komponenPotongan, $absensiGaji, $headerComponents, $dataPivot, $dataPendapatanPivot, $headerPendapatan, $dataPotonganPivot, $headerPotongan){
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '4000M');

        try {
            $spreadSheet = new Spreadsheet();
            $sheet = $spreadSheet->getActiveSheet();
            $sheet->getDefaultColumnDimension()->setWidth(16);

            // Tambahkan logo
            $logoPath = base_path('public/image/logo-kbp.png');
            if (file_exists($logoPath)) {
                $drawing = new Drawing();
                $drawing->setName('Logo KBP');
                $drawing->setDescription('Logo KBP');
                $drawing->setPath($logoPath);
                $drawing->setHeight(35); // Atur tinggi
                $drawing->setCoordinates('A1'); // Posisi logo
                $drawing->setWorksheet($sheet);
            }

            $sheet->freezePane('A6');
            $sheet->freezePane('I6');

            // Header perusahaan
            $sheet->mergeCells('B1:B2');
            $sheet->setCellValue('B1', $customer->unit_code);

            // Styling: font bold, size 22, align right + vertical center
            $sheet->getStyle('B1')->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 22,
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);
            $sheet->setCellValue('C1', 'UNIT' . ' ' . $customer->customer_tipe_company . ' ' . $customer->customer_name);
            $bulanMap = [
                '01' => 'Januari',
                '02' => 'Februari',
                '03' => 'Maret',
                '04' => 'April',
                '05' => 'Mei',
                '06' => 'Juni',
                '07' => 'Juli',
                '08' => 'Agustus',
                '09' => 'September',
                '10' => 'Oktober',
                '11' => 'November',
                '12' => 'Desember',
            ];
            
            $bulan = str_pad($r->bulan, 2, '0', STR_PAD_LEFT);
            $namaBulan = $bulanMap[$bulan];
            
            // Cek apakah startDate lebih besar dari endDate
            if ((int)$r->startDate <= (int)$r->endDate) {
                // format normal
                $sheet->setCellValue('C2', $r->startDate . '-' . $r->endDate . ' ' . $namaBulan . ' ' . $r->tahun);
            } else {
                // Ambil nama bulan sebelumnya
                $bulanSebelumnya = (int)$bulan - 1;
                if ($bulanSebelumnya === 0) {
                    $bulanSebelumnya = 12;
                }
                $bulanSebelumnyaStr = str_pad($bulanSebelumnya, 2, '0', STR_PAD_LEFT);
                $namaBulanAwal = $bulanMap[$bulanSebelumnyaStr];
            
                $sheet->setCellValue('C2', $r->startDate . ' ' . $namaBulanAwal . '-' . $r->endDate . ' ' . $namaBulan . ' ' . $r->tahun);
            }
            $sheet->getStyle("C1:D1")->getFont()->setBold(true);
            $sheet->getStyle("C2")->getFont()->setBold(true);
            
            $sheet->mergeCells('A4:A5');
            $sheet->setCellValue('A4', 'NIK');

            $sheet->mergeCells('B4:B5');
            $sheet->setCellValue('B4', 'NAMA KARYAWAN');

            $sheet->mergeCells('E4:E5');
            $sheet->setCellValue('E4', 'GAJI');

            // Set alignment middle & center
            $sheet->getStyle('A4:A5')->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $sheet->getStyle('B4:B5')->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $sheet->getStyle('E4:E5')->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $sheet->mergeCells('C4:D4');
            $sheet->setCellValue('C4', 'HARI');

            // Styling tengah (horizontal & vertical) tanpa bold
            $sheet->getStyle('C4:D4')->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $sheet->mergeCells('F4:H4');
            $sheet->setCellValue('F4', 'TUNJANGAN KARYAWAN');

            // Styling tengah (horizontal & vertical) tanpa bold
            $sheet->getStyle('F4:H4')->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $sheet->mergeCells('I4:J4');
            $sheet->setCellValue('I4', 'LEMBUR');
            

            // Styling tengah (horizontal & vertical) tanpa bold
            $sheet->getStyle('I4:J4')->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $sheet->setCellValue('C5', 'KERJA');
            $sheet->setCellValue('D5', 'HADIR');
            $sheet->setCellValue('F5', 'JABATAN');
            $sheet->setCellValue('G5', 'TETAP');
            $sheet->setCellValue('H5', 'KHUSUS');
            $sheet->setCellValue('I5', 'JAM');
            $sheet->setCellValue('J5', 'NOMINAL');
            

            // 1. TUNJANGAN PENDAPATAN
            $startColumnIndex = 11; // Kolom 'K'
            $ccount = $startColumnIndex;

            $columnIndexes = []; // Menyimpan kolom tertentu (uang makan dan transport)
            $columnIndexTunjanganPendapatan = []; // Menyimpan semua kolom tunjangan

            // Pakai data header dari pivot
            foreach ($headerComponents as $componentName) {
                $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccount);
                $upperName = strtoupper($componentName);

                $sheet->setCellValue($columnLetter . '5', $upperName);
                $columnIndexTunjanganPendapatan[] = $columnLetter;

                if ($upperName === 'TUNJANGAN MAKAN') {
                    $columnIndexes['uang_makan'] = $columnLetter;
                } elseif ($upperName === 'TUNJANGAN TRANSPORT') {
                    $columnIndexes['uang_transport'] = $columnLetter;
                }

                $ccount++;
            }

            $startLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColumnIndex);
            $endLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccount - 1);

            // Judul gabungan di baris 4
            $sheet->mergeCells("{$startLetter}4:{$endLetter}4");
            $sheet->setCellValue("{$startLetter}4", "TUNJANGAN PENDAPATAN");

            $sheet->getStyle("{$startLetter}4")->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            // Tulis data baris per baris dari baris 6
            $kcount = 6;
            foreach ($dataPivot as $row) {
                foreach ($headerComponents as $index => $compName) {
                    $columnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColumnIndex + $index);
                    $value = $row[$compName] ?? 0;

                    $sheet->setCellValue($columnIndex . $kcount, $value);
                    $sheet->getStyle($columnIndex . $kcount)->getNumberFormat()->setFormatCode('#,##0');
                }

                $kcount++;
            }

            // 2. ISI DATA KARYAWAN
            $gpcount = 6;
            foreach ($absensiGaji as $g) {
                $sheet->setCellValue('A' . $gpcount, $g['nik']);
                $sheet->setCellValue('B' . $gpcount, $g['profile_name']);
                $sheet->setCellValue('C' . $gpcount, $g['attendday']);
                $sheet->setCellValue('D' . $gpcount, $g['workday']);
                $sheet->setCellValue('E' . $gpcount, $g['gaji_pokok']);
                $sheet->setCellValue('F' . $gpcount, $g['tunjangan_jabatan']);
                $sheet->setCellValue('G' . $gpcount, $g['tunjangan_tetap']);
                $sheet->setCellValue('H' . $gpcount, $g['tunjangan_khusus']);
                $sheet->setCellValue('I' . $gpcount, $g['jam_lembur']);
                $sheet->setCellValue('J' . $gpcount, $g['nilai_lembur']);

                // Format angka ribuan
                $sheet->getStyle('E' . $gpcount)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle('F' . $gpcount)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle('G' . $gpcount)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle('H' . $gpcount)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle('I' . $gpcount)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle('J' . $gpcount)->getNumberFormat()->setFormatCode('#,##0');

                $gpcount++;
            }


            // 3. PENDAPATAN LAINNYA
            $startColumnIndexPendapatan = $ccount;
            $ccountPendapatan = $startColumnIndexPendapatan;
            $columnIndexPendapatan = [];

            foreach ($komponenPendapatan as $p) {
                $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPendapatan);
                $sheet->setCellValue($columnLetter . '5', strtoupper($p->componen_name));
                $columnIndexPendapatan[] = $columnLetter;
                $ccountPendapatan++;
            }

            $startLetterPendapatan = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColumnIndexPendapatan);
            $endLetterPendapatan = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPendapatan - 1);

            $sheet->mergeCells("{$startLetterPendapatan}4:{$endLetterPendapatan}4");
            $sheet->setCellValue("{$startLetterPendapatan}4", "PENDAPATAN");

            $sheet->getStyle("{$startLetterPendapatan}4")->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $lastColumnIndex = $ccountPendapatan - 1;
            $lastColumnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastColumnIndex);

            $sheet->getStyle("A5:{$lastColumnLetter}5")->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $kcount = 6; // baris mulai untuk isi data, sama seperti bagian tunjangan

            foreach ($dataPendapatanPivot as $pendapatan) {
                foreach ($headerPendapatan as $index => $componentName) {
                    $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColumnIndexPendapatan + $index);
                    $value = $pendapatan[$componentName] ?? 0;

                    $sheet->setCellValue($columnLetter . $kcount, $value);
                    $sheet->getStyle($columnLetter . $kcount)->getNumberFormat()->setFormatCode('#,##0');
                }

                $kcount++;
            }

            // 4. POTONGAN CDT
            $startColumnIndexPotonganCDT = $ccountPendapatan;
            $ccountPotongan = $startColumnIndexPotonganCDT;
            $columnIndexPotonganCDT = [];

            foreach ($potonganCdt as $p) {
                $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotongan);
                $sheet->setCellValue($columnLetter . '5', strtoupper($p->componen_name));
                $columnIndexPotonganCDT[] = $columnLetter;
                $ccountPotongan++;
            }

            $startLetterPotongan = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColumnIndexPotonganCDT);
            $endLetterPotongan = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotongan - 1);

            $sheet->mergeCells("{$startLetterPotongan}4:{$endLetterPotongan}4");
            $sheet->setCellValue("{$startLetterPotongan}4", "POTONGAN CDT");

            $sheet->getStyle("{$startLetterPotongan}4")->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $lastColumnIndexPotongan = $ccountPotongan - 1;
            $lastColumnLetterPotongan = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastColumnIndexPotongan);

            $sheet->getStyle("{$startLetterPotongan}5:{$lastColumnLetterPotongan}5")->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            // 5. POTONGAN LAINNYA
            $startColumnIndexPotongan = $ccountPotongan;
            $ccountPotonganLain = $startColumnIndexPotongan;
            $columnIndexPotongan = [];

            foreach ($komponenPotongan as $p) {
                $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotonganLain);
                $sheet->setCellValue($columnLetter . '5', strtoupper($p->componen_name));
                $columnIndexPotongan[] = $columnLetter;
                $ccountPotonganLain++;
            }

            $startLetterPotonganLain = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColumnIndexPotongan);
            $endLetterPotonganLain = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotonganLain - 1);

            $sheet->mergeCells("{$startLetterPotonganLain}4:{$endLetterPotonganLain}4");
            $sheet->setCellValue("{$startLetterPotonganLain}4", "POTONGAN");

            $sheet->getStyle("{$startLetterPotonganLain}4")->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $lastColumnIndexPotonganLain = $ccountPotonganLain - 1;
            $lastColumnLetterPotonganLain = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastColumnIndexPotonganLain);

            $sheet->getStyle("{$startLetterPotonganLain}5:{$lastColumnLetterPotonganLain}5")->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            $startColumnIndexNext = $ccountPotonganLain; // Setelah potongan lain terakhir

            // 5. POTONGAN LAINNYA
            $startColumnIndexPotongan = $ccountPotongan;
            $ccountPotonganLain = $startColumnIndexPotongan;
            $columnIndexPotongan = [];

            // Menulis header untuk kolom-kolom potongan di Excel
            foreach ($headerPotongan as $p) {
                $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotonganLain);
                $sheet->setCellValue($columnLetter . '5', strtoupper($p));
                $columnIndexPotongan[] = $columnLetter;
                $ccountPotonganLain++; // Menambah indeks untuk kolom berikutnya
            }

            // Menyusun rentang untuk bagian "POTONGAN"
            $startLetterPotonganLain = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColumnIndexPotongan);
            $endLetterPotonganLain = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotonganLain - 1);

            $sheet->mergeCells("{$startLetterPotonganLain}4:{$endLetterPotonganLain}4");
            $sheet->setCellValue("{$startLetterPotonganLain}4", "POTONGAN");

            $sheet->getStyle("{$startLetterPotonganLain}4")->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            // Mengatur gaya untuk header kolom potongan
            $lastColumnIndexPotonganLain = $ccountPotonganLain - 1;
            $lastColumnLetterPotonganLain = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastColumnIndexPotonganLain);

            $sheet->getStyle("{$startLetterPotonganLain}5:{$lastColumnLetterPotonganLain}5")->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            // Menulis data potongan ke dalam Excel
            $kcount = 6; // baris mulai untuk isi data
            foreach ($dataPotonganPivot as $potongan) {
                foreach ($headerPotongan as $index => $componentName) {
                    // Menggunakan $startColumnIndexPotongan + $index untuk penulisan data
                    $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColumnIndexPotongan + $index);
                    $value = $potongan[$componentName] ?? 0;

                    $sheet->setCellValue($columnLetter . $kcount, $value);
                    $sheet->getStyle($columnLetter . $kcount)->getNumberFormat()->setFormatCode('#,##0');
                }

                $kcount++; // Menambah baris untuk data berikutnya
            }


            // Setelah potongan lain selesai, tentukan baris dan kolom baru untuk bagian BPJS, PPH, dan Total
            $startColumnIndexNext = $ccountPotonganLain; // Setelah potongan lain terakhir

            // Baris 4 BPJS
            $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColumnIndexNext);
            $sheet->setCellValue($columnLetter . '4', "BPJS");

            // Merge kolom BPJS di baris 4
            $ccountPotonganLain = $startColumnIndexNext; // Reset ke posisi setelah potongan terakhir
            $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotonganLain);
            $sheet->setCellValue($columnLetter . '5', "TK PERUSAHAAN");
            $gpcount = 6; // Mulai dari baris 6
            foreach ($absensiGaji as $g) {
                $sheet->setCellValue($columnLetter . $gpcount, $g['bpjstk_perusahaan']);
                // Menambahkan format angka dengan pemisah ribuan
                $sheet->getStyle($columnLetter . $gpcount)->getNumberFormat()->setFormatCode('#,##0');
                $gpcount++; // Naikkan baris untuk setiap data
            }

            $ccountPotonganLain++; // Naikkan kolom untuk kolom berikutnya
            $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotonganLain);
            $sheet->setCellValue($columnLetter . '5', "KESEHATAN PERUSAHAAN");

            $gpcount = 6; // Mulai dari baris 6 lagi untuk kolom kesehatan perusahaan
            foreach ($absensiGaji as $g) {
                $sheet->setCellValue($columnLetter . $gpcount, $g['bpjskes_perusahaan']);
                // Menambahkan format angka dengan pemisah ribuan
                $sheet->getStyle($columnLetter . $gpcount)->getNumberFormat()->setFormatCode('#,##0');
                $gpcount++; // Naikkan baris untuk setiap data
            }

            $ccountPotonganLain++;
            $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotonganLain);
            $sheet->setCellValue($columnLetter . '5', "PENSIUN PERUSAHAAN");
            $gpcount = 6; // Mulai dari baris 6 lagi untuk kolom kesehatan perusahaan
            foreach ($absensiGaji as $g) {
                $sheet->setCellValue($columnLetter . $gpcount, $g['bpjspen_perusahaan']);
                // Menambahkan format angka dengan pemisah ribuan
                $sheet->getStyle($columnLetter . $gpcount)->getNumberFormat()->setFormatCode('#,##0');
                $gpcount++; // Naikkan baris untuk setiap data
            }
            $ccountPotonganLain++;
            $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotonganLain);
            $sheet->setCellValue($columnLetter . '5', "TK KARYAWAN");
            $gpcount = 6; // Mulai dari baris 6 lagi untuk kolom kesehatan perusahaan
            foreach ($absensiGaji as $g) {
                $sheet->setCellValue($columnLetter . $gpcount, $g['bpjstk_karyawan']);
                // Menambahkan format angka dengan pemisah ribuan
                $sheet->getStyle($columnLetter . $gpcount)->getNumberFormat()->setFormatCode('#,##0');
                $gpcount++; // Naikkan baris untuk setiap data
            }
            $ccountPotonganLain++;
            $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotonganLain);
            $sheet->setCellValue($columnLetter . '5', "KESEHATAN KARYAWAN");
            $gpcount = 6; // Mulai dari baris 6 lagi untuk kolom kesehatan perusahaan
            foreach ($absensiGaji as $g) {
                $sheet->setCellValue($columnLetter . $gpcount, $g['bpjskes_karyawan']);
                // Menambahkan format angka dengan pemisah ribuan
                $sheet->getStyle($columnLetter . $gpcount)->getNumberFormat()->setFormatCode('#,##0');
                $gpcount++; // Naikkan baris untuk setiap data
            }
            $ccountPotonganLain++;
            $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotonganLain);
            $sheet->setCellValue($columnLetter . '5', "PENSIUN KARYAWAN");
            $gpcount = 6; // Mulai dari baris 6 lagi untuk kolom kesehatan perusahaan
            foreach ($absensiGaji as $g) {
                $sheet->setCellValue($columnLetter . $gpcount, $g['bpjspen_karyawan']);
                // Menambahkan format angka dengan pemisah ribuan
                $sheet->getStyle($columnLetter . $gpcount)->getNumberFormat()->setFormatCode('#,##0');
                $gpcount++; // Naikkan baris untuk setiap data
            }

            // Merge BPJS (6 komponen) di baris 4
            $endColumnIndexBPJS = $ccountPotonganLain - 1;
            $startLetterBPJS = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColumnIndexNext);
            $endLetterBPJS = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($endColumnIndexBPJS);
            $sheet->mergeCells("{$startLetterBPJS}4:{$endLetterBPJS}4");
            $sheet->setCellValue("{$startLetterBPJS}4", "BPJS");

            // Baris 4 PPH dan POTONGAN PPH dalam satu kolom yang sama
            $ccountPotonganLain++; // Memajukan untuk PPH dan POTONGAN PPH
            $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotonganLain);

            // PPH di baris 4
            $sheet->setCellValue($columnLetter . '4', "PPH");

            // POTONGAN PPH di baris 5
            $sheet->setCellValue($columnLetter . '5', "POTONGAN PPH");

            $gpcount = 6; // Mulai dari baris 6 untuk memasukkan data potongan PPH
            foreach ($absensiGaji as $g) {
                // Menambahkan nilai potongan PPH di baris 6
                $sheet->setCellValue($columnLetter . $gpcount, $g->potongan_pph);
                // Menambahkan format angka dengan pemisah ribuan
                $sheet->getStyle($columnLetter . $gpcount)->getNumberFormat()->setFormatCode('#,##0');
                $gpcount++; // Naikkan baris untuk setiap data
            }


            // TOTAL PENDAPATAN
            $ccountPotonganLain++;
            $columnPendapatan = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotonganLain);
            $sheet->setCellValue($columnPendapatan . '4', "TOTAL PENDAPATAN");
            $sheet->mergeCells("{$columnPendapatan}4:{$columnPendapatan}5");
            $sheet->getStyle("{$columnPendapatan}4")->getAlignment()->setHorizontal('center');
            $sheet->getStyle("{$columnPendapatan}4")->getAlignment()->setVertical('center');

            $gpcount = 6;
            foreach ($absensiGaji as $g) {
                $sheet->setCellValue($columnPendapatan . $gpcount, $g->total_pendapatan);
                $sheet->getStyle($columnPendapatan . $gpcount)->getNumberFormat()->setFormatCode('#,##0');
                $gpcount++;
            }

            // TOTAL POTONGAN
            $ccountPotonganLain++;
            $columnPotongan = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotonganLain);
            $sheet->setCellValue($columnPotongan . '4', "TOTAL POTONGAN");
            $sheet->mergeCells("{$columnPotongan}4:{$columnPotongan}5");
            $sheet->getStyle("{$columnPotongan}4")->getAlignment()->setHorizontal('center');
            $sheet->getStyle("{$columnPotongan}4")->getAlignment()->setVertical('center');

            $gpcount = 6;
            foreach ($absensiGaji as $g) {
                $sheet->setCellValue($columnPotongan . $gpcount, $g->total_potongan);
                $sheet->getStyle($columnPotongan . $gpcount)->getNumberFormat()->setFormatCode('#,##0');
                $gpcount++;
            }

            // TOTAL GAJI
            $ccountPotonganLain++;
            $columnGaji = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ccountPotonganLain);
            $sheet->setCellValue($columnGaji . '4', "TOTAL GAJI");
            $sheet->mergeCells("{$columnGaji}4:{$columnGaji}5");
            $sheet->getStyle("{$columnGaji}4")->getAlignment()->setHorizontal('center');
            $sheet->getStyle("{$columnGaji}4")->getAlignment()->setVertical('center');

            $gpcount = 6;
            foreach ($absensiGaji as $g) {
                $sheet->setCellValue($columnGaji . $gpcount, $g->total_gaji);
                $sheet->getStyle($columnGaji . $gpcount)->getNumberFormat()->setFormatCode('#,##0');
                $gpcount++;
            }

            // Mengatur gaya alignment untuk total baris
            $sheet->getStyle("{$columnLetter}4:{$columnLetter}5")->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            // Mengatur gaya alignment untuk BPJS
            $sheet->getStyle("{$startLetterBPJS}4:{$endLetterBPJS}4")->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);

            // Mengatur gaya alignment untuk PPH dan POTONGAN PPH
            $sheet->getStyle("{$columnLetter}4:{$columnLetter}5")->applyFromArray([
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);
            
            $rowStart = 6;
            $rowEnd = $kcount - 1;

            foreach (array_merge($columnIndexPendapatan, $columnIndexPotonganCDT, $columnIndexPotongan) as $col) {
                $sheet->getStyle("{$col}{$rowStart}:{$col}{$rowEnd}")->getNumberFormat()->setFormatCode('#,##0');
            }

            // $kcount = 6;
            // foreach ($karyawan as $k) {
            //     $sheet->setCellValue($startLetterPotongan . $kcount, $k->potongan_cdt);
            //     $sheet->getStyle($startLetterPotongan . $kcount)->getNumberFormat()->setFormatCode('#,##0');
            //     $kcount++;
            // }
            $gpcount = 6;
            foreach ($absensiGaji as $g) {
                $sheet->setCellValue($startLetterPotongan . $gpcount, $g->potongan_cdt);
                $sheet->getStyle($startLetterPotongan . $gpcount)->getNumberFormat()->setFormatCode('#,##0');
                $gpcount++;
            }

            // Ambil baris dan kolom terakhir yang terisi data
            $highestRow = $sheet->getHighestRow();
            $highestColumn = $sheet->getHighestColumn(); // Contoh: 'G'

            // Tentukan range border mulai dari baris 4 ke bawah
            $range = 'A4:' . $highestColumn . $highestRow;

            // Tambahkan border ke range tersebut
            $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(
                \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN
            )->setColor(
                new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_BLACK)
            );

            foreach (range('A', $highestColumn) as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            if (!File::isDirectory(base_path('public/excel'))) {
                File::makeDirectory(base_path('public/excel'));
            }
            if (!File::isDirectory(base_path('public/excel/slipReview'))) {
                File::makeDirectory(base_path('public/excel/slipReview'));
            }


            // Bersihkan nama customer untuk nama file
            $customer_name = preg_replace('/[^A-Za-z0-9_\-]/', '_', $customer->customer_name ?? 'default');
            $file_name = "review_salary_{$customer_name}.xls";
            $path = base_path("public/excel/slipReview/{$file_name}");

            // Simpan file
            $writer = new Xls($spreadSheet);
            $writer->save($path);

            return $file_name;

        } catch (\Exception $e) {
            \Log::error('ExportExcel error: ' . $e->getMessage());
            return null;
        }
    }

    public function ExportSalaryReview(Request $r){
        $bulan = str_pad($r->bulan, 2, '0', STR_PAD_LEFT);
        // return $bulan;
        $customer = MasterCustomer::select('customer_code', 'customer_name', 'unit_code', 'customer_tipe_company')
            ->where('status', 1)
            ->where('customer_code', $r->customer_code)
            ->first(); // hanya satu customer

        if (!$customer) {
            return response()->json([
                'code' => 404,
                'message' => 'Customer tidak ditemukan.'
            ]);
        }

        $subSiteBpjs = "
        SELECT sb1.*
        FROM site_bpjs sb1
        INNER JOIN (
            SELECT customer_code, MAX(id) as max_id
            FROM site_bpjs
            WHERE bpjs_status = '1'
            GROUP BY customer_code
        ) sb2 ON sb1.customer_code = sb2.customer_code AND sb1.id = sb2.max_id
        ";
        
        $karyawan = DB::table('profiles')
        ->select(
            'profiles.users_id',
            'profiles.profile_name',
            'profiles.nik',
            'gaji_pokok.gapok_nilai',
            'gaji_pokok.tunjangan_tetap',
            'gaji_pokok.tunjangan_khusus',
            'gaji_pokok.tunjangan_jabatan',
            'attendee_summary.workday',
            'attendee_summary.attendday',
            'attendee_summary.cdt',
            'mst_bpjs.bpjs_name',
            'tunjangan.uang_makan',
            'tunjangan.uang_transport',
            'tunjangan.tipe_tunjangan'
        )
        ->leftJoin('placement', 'placement.users_id', '=', 'profiles.users_id')
        ->leftJoin('placement_departemen', 'placement_departemen.users_id', '=', 'profiles.users_id')
        ->leftJoin('tunjangan', 'tunjangan.departemen_code', '=', 'placement_departemen.departemen_code')
        ->leftJoin('gaji_pokok', 'gaji_pokok.users_id', '=', 'profiles.users_id')
        ->leftJoin('attendee_summary', 'attendee_summary.users_id', '=', 'profiles.users_id')
        ->leftJoin(DB::raw("($subSiteBpjs) as site_bpjs"), 'site_bpjs.customer_code', '=', 'placement.customer_code')
        ->leftJoin('mst_bpjs', 'mst_bpjs.bpjs_code', '=', 'site_bpjs.bpjs_code')
        ->where('placement.customer_code', $r->customer_code)
        ->where('attendee_summary.bulan', $r->bulan)
        ->where('attendee_summary.tahun', $r->tahun)
        ->where('gaji_pokok.gapok_status', 1)
        ->where('mst_bpjs.bpjs_status', 1)
        ->get();

        // return $karyawan;
    
        // Tambahkan nilai gaji_pokok tergantung status harian atau tidak
        $karyawan->map(function ($item) {
            if (strtoupper($item->bpjs_name) === 'HARIAN') {
                $item->gaji_pokok = $item->gapok_nilai * $item->workday;
                $item->potongan_cdt = 0;
            } else {
                $item->gaji_pokok = $item->gapok_nilai;
        
                if ($item->attendday > 0) {
                    $nilaiPerHari = $item->gapok_nilai / $item->attendday;
                    $item->potongan_cdt = $nilaiPerHari * $item->cdt;
                } else {
                    $item->potongan_cdt = 0;
                }
            }
        
            // Proses tunjangan makan & transport berdasarkan tipe
            if (isset($item->tipe_tunjangan) && strtoupper($item->tipe_tunjangan) === 'BULAN') {
                $item->uang_makan = (float) $item->uang_makan;
                $item->uang_transport = (float) $item->uang_transport;
            } else {
                $item->uang_makan = null;
                $item->uang_transport = null;
            }
        
            $item->gaji_pokok = (float) $item->gaji_pokok;
            $item->tunjangan_tetap = (float) $item->tunjangan_tetap;
            $item->tunjangan_khusus = (float) $item->tunjangan_khusus;
            $item->tunjangan_jabatan = (float) $item->tunjangan_jabatan;
            $item->potongan_cdt = (float) $item->potongan_cdt;
        
            return $item;
        });
        // return $karyawan;

        
        $komponenTunjangan = DB::table('site_componen')
        ->join('mst_componen', 'site_componen.componen_code', '=', 'mst_componen.componen_code')
        ->select(
            'mst_componen.componen_code',
            'mst_componen.componen_name',
            'site_componen.componen_status',
            'site_componen.customer_code'
            )
        ->where('site_componen.customer_code', $r->customer_code)
        ->where('site_componen.componen_status', 1)
        ->where('mst_componen.componen_tipe', 'tunjangan')
        ->orderBy('site_componen.componen_code', 'asc') 
        ->get();

        $componenCodeTunjangan = $komponenTunjangan->pluck('componen_code');
        // return $componenCodeTunjangan;
        $komponenPendapatan = DB::table('site_componen')
        ->join('mst_componen', 'site_componen.componen_code', '=', 'mst_componen.componen_code')
        ->select(
            'mst_componen.componen_code',
            'mst_componen.componen_name',
            'site_componen.componen_status',
            'site_componen.customer_code'
            )
        ->where('site_componen.customer_code', $r->customer_code)
        ->where('site_componen.componen_status', 1)
        ->where('mst_componen.componen_tipe', 'pendapatan')
        ->orderBy('site_componen.componen_code', 'asc') 
        ->get();
        $componenCodePendapatan = $komponenPendapatan->pluck('componen_code');
        $potonganCdt = DB::table('site_componen')
        ->join('mst_componen', 'site_componen.componen_code', '=', 'mst_componen.componen_code')
        ->select(
            'mst_componen.componen_code',
            'mst_componen.componen_name',
            'site_componen.componen_status',
            'site_componen.customer_code'
            )
        ->where('site_componen.customer_code', $r->customer_code)
        ->where('site_componen.componen_status', 1)
        ->where('mst_componen.componen_tipe', 'potongan_cdt')
        ->orderBy('site_componen.componen_code', 'asc') 
        ->get();
        $komponenPotongan = DB::table('site_componen')
        ->join('mst_componen', 'site_componen.componen_code', '=', 'mst_componen.componen_code')
        ->select(
                'mst_componen.componen_code',
                'mst_componen.componen_name',
                'site_componen.componen_status',
                'site_componen.customer_code'
                )
        ->where('site_componen.customer_code', $r->customer_code)
        ->where('site_componen.componen_status', 1)
        ->where('mst_componen.componen_tipe', 'potongan')
        ->orderBy('site_componen.componen_code', 'asc') 
        ->get();
        $componenCodePotongan = $komponenPotongan->pluck('componen_code');     
        $absensiGaji = AttendeeSummary::join('placement', 'placement.users_id', '=', 'attendee_summary.users_id')
            ->Join('profiles as p', 'p.users_id', '=', 'attendee_summary.users_id')
            
        // Join untuk Gaji Pokok
        ->leftJoin('slip_gaji as sg_gaji', function($join) use ($r, $bulan) {
            $join->on('sg_gaji.users_id', '=', 'attendee_summary.users_id');
            $join->where('sg_gaji.componen_code', '=', \DB::raw("(SELECT componen_code FROM mst_componen WHERE componen_tipe = 'gaji' LIMIT 1)"));
            $join->where('sg_gaji.slip_bulan', '=', $bulan);
            $join->where('sg_gaji.slip_tahun', '=', $r->tahun);
            $join->where('sg_gaji.deleted_at');
        })
        
        ->leftJoin('slip_gaji as sg_tunjangan_jabatan', function($join) use ($r, $bulan) {
            $join->on('sg_tunjangan_jabatan.users_id', '=', 'attendee_summary.users_id');
            $join->where('sg_tunjangan_jabatan.componen_code', '=', \DB::raw("(SELECT componen_code FROM mst_componen WHERE componen_tipe = 'tunjangan_jabatan' LIMIT 1)"));
            $join->where('sg_tunjangan_jabatan.slip_bulan', '=', $bulan);
            $join->where('sg_tunjangan_jabatan.slip_tahun', '=', $r->tahun);
            $join->whereNull('sg_tunjangan_jabatan.deleted_at');
        })
        
        ->leftJoin('slip_gaji as sg_tunjangan_tetap', function($join) use ($r, $bulan) {
            $join->on('sg_tunjangan_tetap.users_id', '=', 'attendee_summary.users_id');
            $join->where('sg_tunjangan_tetap.componen_code', '=', \DB::raw("(SELECT componen_code FROM mst_componen WHERE componen_tipe = 'tunjangan_tetap' LIMIT 1)"));
            $join->where('sg_tunjangan_tetap.slip_bulan', '=', $bulan);
            $join->where('sg_tunjangan_tetap.slip_tahun', '=', $r->tahun);
            $join->whereNull('sg_tunjangan_tetap.deleted_at');
        })
        
        ->leftJoin('slip_gaji as sg_tunjangan_khusus', function($join) use ($r, $bulan) {
            $join->on('sg_tunjangan_khusus.users_id', '=', 'attendee_summary.users_id');
            $join->where('sg_tunjangan_khusus.componen_code', '=', \DB::raw("(SELECT componen_code FROM mst_componen WHERE componen_tipe = 'tunjangan_khusus' LIMIT 1)"));
            $join->where('sg_tunjangan_khusus.slip_bulan', '=', $bulan);
            $join->where('sg_tunjangan_khusus.slip_tahun', '=', $r->tahun);
            $join->whereNull('sg_tunjangan_khusus.deleted_at');
        })
        
        // lembur jam
        ->leftJoin('slip_gaji as sg_lembur_jam', function($join) use ($r, $bulan) {
            $join->on('sg_lembur_jam.users_id', '=', 'attendee_summary.users_id');
            $join->where('sg_lembur_jam.componen_code', '=', 'jam_lembur');
            $join->where('sg_lembur_jam.slip_bulan', '=', $bulan);
            $join->where('sg_lembur_jam.slip_tahun', '=', $r->tahun);
            $join->whereNull('sg_lembur_jam.deleted_at');
        })
        
        // lembur nilai
        ->leftJoin('slip_gaji as sg_lembur_nilai', function($join) use ($r, $bulan) {
            $join->on('sg_lembur_nilai.users_id', '=', 'attendee_summary.users_id');
            $join->where('sg_lembur_nilai.componen_code', '=', \DB::raw("(SELECT componen_code FROM mst_componen WHERE componen_tipe = 'lembur' LIMIT 1)"));
            $join->where('sg_lembur_nilai.slip_bulan', '=', $bulan);
            $join->where('sg_lembur_nilai.slip_tahun', '=', $r->tahun);
            $join->whereNull('sg_lembur_nilai.deleted_at');
        })
        
        // potongan tidak hadir
        ->leftJoin('slip_gaji as sg_nilai_cdt', function($join) use ($r, $bulan) {
            $join->on('sg_nilai_cdt.users_id', '=', 'attendee_summary.users_id');
            $join->where('sg_nilai_cdt.componen_code', '=', \DB::raw("(SELECT componen_code FROM mst_componen WHERE componen_tipe = 'potongan_cdt' LIMIT 1)"));
            $join->where('sg_nilai_cdt.slip_bulan', '=', $bulan);
            $join->where('sg_nilai_cdt.slip_tahun', '=', $r->tahun);
            $join->whereNull('sg_nilai_cdt.deleted_at');
        })

        ->leftJoin('slip_gaji as sg_bpjstkp', function($join) use ($r, $bulan) {
            $join->on('sg_bpjstkp.users_id', '=', 'attendee_summary.users_id');
            $join->where('sg_bpjstkp.componen_code', '=', \DB::raw("(SELECT componen_code FROM mst_componen WHERE componen_tipe = 'bpjstk_perusahaan' LIMIT 1)"));
            $join->where('sg_bpjstkp.slip_bulan', '=', $bulan);
            $join->where('sg_bpjstkp.slip_tahun', '=', $r->tahun);
            $join->whereNull('sg_bpjstkp.deleted_at');
        })
        ->leftJoin('slip_gaji as sg_bpjskesp', function($join) use ($r, $bulan) {
            $join->on('sg_bpjskesp.users_id', '=', 'attendee_summary.users_id');
            $join->where('sg_bpjskesp.componen_code', '=', \DB::raw("(SELECT componen_code FROM mst_componen WHERE componen_tipe = 'bpjskes_perusahaan' LIMIT 1)"));
            $join->where('sg_bpjskesp.slip_bulan', '=', $bulan);
            $join->where('sg_bpjskesp.slip_tahun', '=', $r->tahun);
            $join->whereNull('sg_bpjskesp.deleted_at');
        })
        ->leftJoin('slip_gaji as sg_bpjspenp', function($join) use ($r, $bulan) {
            $join->on('sg_bpjspenp.users_id', '=', 'attendee_summary.users_id');
            $join->where('sg_bpjspenp.componen_code', '=', \DB::raw("(SELECT componen_code FROM mst_componen WHERE componen_tipe = 'bpjspen_perusahaan' LIMIT 1)"));
            $join->where('sg_bpjspenp.slip_bulan', '=', $bulan);
            $join->where('sg_bpjspenp.slip_tahun', '=', $r->tahun);
            $join->whereNull('sg_bpjspenp.deleted_at');
        })
        ->leftJoin('slip_gaji as sg_bpjstkk', function($join) use ($r, $bulan) {
            $join->on('sg_bpjstkk.users_id', '=', 'attendee_summary.users_id');
            $join->where('sg_bpjstkk.componen_code', '=', \DB::raw("(SELECT componen_code FROM mst_componen WHERE componen_tipe = 'bpjstk_karyawan' LIMIT 1)"));
            $join->where('sg_bpjstkk.slip_bulan', '=', $bulan);
            $join->where('sg_bpjstkk.slip_tahun', '=', $r->tahun);
            $join->whereNull('sg_bpjstkk.deleted_at');
        })
        ->leftJoin('slip_gaji as sg_bpjskesk', function($join) use ($r, $bulan) {
            $join->on('sg_bpjskesk.users_id', '=', 'attendee_summary.users_id');
            $join->where('sg_bpjskesk.componen_code', '=', \DB::raw("(SELECT componen_code FROM mst_componen WHERE componen_tipe = 'bpjskes_karyawan' LIMIT 1)"));
            $join->where('sg_bpjskesk.slip_bulan', '=', $bulan);
            $join->where('sg_bpjskesk.slip_tahun', '=', $r->tahun);
            $join->whereNull('sg_bpjskesk.deleted_at');
        })
        ->leftJoin('slip_gaji as sg_bpjspenk', function($join) use ($r, $bulan) {
            $join->on('sg_bpjspenk.users_id', '=', 'attendee_summary.users_id');
            $join->where('sg_bpjspenk.componen_code', '=', \DB::raw("(SELECT componen_code FROM mst_componen WHERE componen_tipe = 'bpjspen_karyawan' LIMIT 1)"));
            $join->where('sg_bpjspenk.slip_bulan', '=', $bulan);
            $join->where('sg_bpjspenk.slip_tahun', '=', $r->tahun);
            $join->whereNull('sg_bpjspenk.deleted_at');
        })
        ->leftJoin('slip_gaji as sg_potongan_pph', function($join) use ($r, $bulan) {
            $join->on('sg_potongan_pph.users_id', '=', 'attendee_summary.users_id');
            $join->where('sg_potongan_pph.componen_code', '=', \DB::raw("(SELECT componen_code FROM mst_componen WHERE componen_tipe = 'potongan_pph' LIMIT 1)"));
            $join->where('sg_potongan_pph.slip_bulan', '=', $bulan);
            $join->where('sg_potongan_pph.slip_tahun', '=', $r->tahun);
            $join->whereNull('sg_potongan_pph.deleted_at');
        })

        // total pendapatan
        ->leftJoin('slip_gaji as sg_total_pendapatan', function($join) use ($r, $bulan) {
            $join->on('sg_total_pendapatan.users_id', '=', 'attendee_summary.users_id');
            $join->where('sg_total_pendapatan.componen_code', '=', 'total_pendapatan');
            $join->where('sg_total_pendapatan.slip_bulan', '=', $bulan);
            $join->where('sg_total_pendapatan.slip_tahun', '=', $r->tahun);
            $join->whereNull('sg_total_pendapatan.deleted_at');
        })
        // total pendapatan
        ->leftJoin('slip_gaji as sg_total_potongan', function($join) use ($r, $bulan) {
            $join->on('sg_total_potongan.users_id', '=', 'attendee_summary.users_id');
            $join->where('sg_total_potongan.componen_code', '=', 'total_potongan');
            $join->where('sg_total_potongan.slip_bulan', '=', $bulan);
            $join->where('sg_total_potongan.slip_tahun', '=', $r->tahun);
            $join->whereNull('sg_total_potongan.deleted_at');
        })
        // total pendapatan
        ->leftJoin('slip_gaji as sg_total_gaji', function($join) use ($r, $bulan) {
            $join->on('sg_total_gaji.users_id', '=', 'attendee_summary.users_id');
            $join->where('sg_total_gaji.componen_code', '=', 'total_gaji');
            $join->where('sg_total_gaji.slip_bulan', '=', $bulan);
            $join->where('sg_total_gaji.slip_tahun', '=', $r->tahun);
            $join->whereNull('sg_total_gaji.deleted_at');
        })

        ->select(
            'p.nik',
            'p.profile_name',
            'attendee_summary.workday',
            'attendee_summary.attendday',
            \DB::raw('sg_gaji.slip_nilai as gaji_pokok'),
            \DB::raw('sg_tunjangan_jabatan.slip_nilai as tunjangan_jabatan'),
            \DB::raw('sg_tunjangan_tetap.slip_nilai as tunjangan_tetap'),
            \DB::raw('sg_tunjangan_khusus.slip_nilai as tunjangan_khusus'),
            'sg_lembur_jam.slip_nilai as jam_lembur',
            'sg_total_pendapatan.slip_nilai as total_pendapatan',
            'sg_total_potongan.slip_nilai as total_potongan',
            'sg_total_gaji.slip_nilai as total_gaji',
            \DB::raw('sg_lembur_nilai.slip_nilai as nilai_lembur'),
            \DB::raw('sg_nilai_cdt.slip_nilai as potongan_cdt'),
            \DB::raw('sg_bpjstkp.slip_nilai as bpjstk_perusahaan'),
            \DB::raw('sg_bpjskesp.slip_nilai as bpjskes_perusahaan'),
            \DB::raw('sg_bpjspenp.slip_nilai as bpjspen_perusahaan'),
            \DB::raw('sg_bpjstkk.slip_nilai as bpjstk_karyawan'),
            \DB::raw('sg_bpjskesk.slip_nilai as bpjskes_karyawan'),
            \DB::raw('sg_bpjspenk.slip_nilai as bpjspen_karyawan'),
            \DB::raw('sg_potongan_pph.slip_nilai as potongan_pph')
        )
        ->where('placement.customer_code', $r->customer_code)
        ->where('attendee_summary.bulan', $bulan)
        ->where('attendee_summary.tahun', $r->tahun)
        ->get();

        // return $absensiGaji;

        $nilaiPendapatan = SlipGaji::Join('placement', 'placement.users_id', '=', 'slip_gaji.users_id')
        ->Join('profiles as p', 'p.users_id', '=', 'slip_gaji.users_id')
        ->Join('mst_componen as mc',  'mc.componen_code', '=', 'slip_gaji.componen_code')
        ->select('p.profile_name', 'slip_gaji.slip_nilai', 'slip_gaji.users_id', 'mc.componen_name')
        ->whereIn('slip_gaji.componen_code', $componenCodePendapatan)
        ->where('placement.customer_code', $r->customer_code)
        ->where('slip_gaji.slip_bulan', $bulan)
        ->where('slip_gaji.slip_tahun', $r->tahun)
        ->whereNull('slip_gaji.deleted_at')
        ->get();
        // Ambil semua komponen unik untuk dijadikan header
        $headerPendapatan = $nilaiPendapatan->pluck('componen_name')->unique()->values()->all();

        // Kelompokkan data berdasarkan users_id
        $groupedPendapatan = $nilaiPendapatan->groupBy('users_id');

        $dataPendapatanPivot = [];

        // Iterasi setiap user
        foreach ($groupedPendapatan as $userData) {
            $row = [];
            $first = $userData->first();
            $row['profile_name'] = $first->profile_name;

            // Inisialisasi semua komponen_name dengan nilai default 0
            foreach ($headerPendapatan as $compName) {
                $row[$compName] = 0;
            }

            // Isi nilai slip_nilai sesuai componen_name
            foreach ($userData as $item) {
                $row[$item->componen_name] = (float)$item->slip_nilai;
            }

            $dataPendapatanPivot[] = $row;
        }
        // return [
        //     'headers' => array_merge(['profile_name'], $headerPendapatan),
        //     'data' => $dataPendapatanPivot
        // ];

        $tunjanganMakanTransport = SlipGaji::Join('placement', 'placement.users_id', '=', 'slip_gaji.users_id')
        ->Join('profiles as p', 'p.users_id', '=', 'slip_gaji.users_id')
        ->Join('mst_componen as mc',  'mc.componen_code', '=', 'slip_gaji.componen_code')
        ->select('p.profile_name', 'slip_gaji.slip_nilai', 'slip_gaji.users_id', 'mc.componen_name')
        ->whereIn('slip_gaji.componen_code', $componenCodeTunjangan)
        ->where('placement.customer_code', $r->customer_code)
        ->where('slip_gaji.slip_bulan', $bulan)
        ->where('slip_gaji.slip_tahun', $r->tahun)
        ->whereNull('slip_gaji.deleted_at')
        ->get();
        // Ambil semua komponen unik untuk dijadikan header
        $headerComponents = $tunjanganMakanTransport->pluck('componen_name')->unique()->values()->all();

        // Kelompokkan data berdasarkan users_id
        $grouped = $tunjanganMakanTransport->groupBy('users_id');

        $dataPivot = [];

        // Iterasi setiap user
        foreach ($grouped as $userData) {
            $row = [];
            $first = $userData->first();
            $row['profile_name'] = $first->profile_name;

            // Inisialisasi semua komponen_name dengan nilai default 0
            foreach ($headerComponents as $compName) {
                $row[$compName] = 0;
            }

            // Isi nilai slip_nilai sesuai componen_name
            foreach ($userData as $item) {
                $row[$item->componen_name] = (float)$item->slip_nilai;
            }

            $dataPivot[] = $row;
        }

        // return [
        //     'headers' => array_merge(['profile_name'], $headerComponents),
        //     'data' => $dataPivot
        // ];

        $nilaiPotongan = SlipGaji::Join('placement', 'placement.users_id', '=', 'slip_gaji.users_id')
            ->Join('profiles as p', 'p.users_id', '=', 'slip_gaji.users_id')
            ->Join('mst_componen as mc', 'mc.componen_code', '=', 'slip_gaji.componen_code')
            ->select('p.profile_name', 'slip_gaji.slip_nilai', 'slip_gaji.users_id', 'mc.componen_name')
            ->whereIn('slip_gaji.componen_code', $componenCodePotongan)
            ->where('placement.customer_code', $r->customer_code)
            ->where('slip_gaji.slip_bulan', $bulan)
            ->where('slip_gaji.slip_tahun', $r->tahun)
            ->whereNull('slip_gaji.deleted_at')
            ->get();

        // return $nilaiPotongan;

        // Ambil semua komponen unik untuk dijadikan header
        $headerPotongan = $nilaiPotongan->pluck('componen_name')->unique()->values()->all();

        // Kelompokkan data berdasarkan users_id
        $groupedPotongan = $nilaiPotongan->groupBy('users_id');

        $dataPotonganPivot = [];

        // Iterasi setiap user
        foreach ($groupedPotongan as $userData) {
            $row = [];
            $first = $userData->first();
            $row['profile_name'] = $first->profile_name;

            // Inisialisasi semua komponen_name dengan nilai default 0
            foreach ($headerPotongan as $compName) {
                $row[$compName] = 0;
            }

            // Isi nilai slip_nilai sesuai componen_name
            foreach ($userData as $item) {
                $row[$item->componen_name] = (float)$item->slip_nilai;
            }

            $dataPotonganPivot[] = $row;
            // return $dataPotonganPivot;
        }
        // return [
        //     'headers' => array_merge(['profile_name'], $headerPotongan),
        //     'data' => $dataPotonganPivot
        // ];

        // return $tunjanganMakanTransport;
        // Export ke Excel
        $file_name = $this->ExportExcelSalary($r, $customer, $karyawan, $komponenTunjangan, $komponenPendapatan, $potonganCdt, $komponenPotongan, $absensiGaji, $headerComponents, $dataPivot, $dataPendapatanPivot, $headerPendapatan, $dataPotonganPivot, $headerPotongan);

        if (!$file_name) {
            return response()->json([
                'code' => 500,
                'message' => 'Gagal mengekspor data ke Excel.'
            ]);
        }

        return response()->json([
            'code' => 200,
            'message' => 'Export berhasil.',
            'data' => url("excel/slipReview/{$file_name}")
        ]);
    }

    public function UploadSlipGaji(Request $r)
    {
        try {
            unset($r['userAccess']);
            unset($r['appAccess']);
            unset($r['auth']);

            DB::beginTransaction();
            foreach ($r->post() as $key => $value) {
                $getUsersId = Profiles::where('nik', $value['nik'])->value('users_id');
                $getPerusahaanCode = Placement::where('users_id', $getUsersId)->value('customer_code');
                $gajiExist = SlipGaji::leftJoin('mst_componen as mc', 'mc.componen_code', '=', 'slip_gaji.componen_code')
                ->where('slip_gaji.slip_bulan', $value['bulan'])
                ->where('slip_gaji.slip_tahun', $value['tahun'])
                ->where('slip_gaji.customer_code', $getPerusahaanCode)
                ->where('slip_gaji.users_id', $getUsersId)
                ->whereNull('slip_gaji.deleted_at')
                ->where(function($query) {
                    $query->where('slip_gaji.componen_code', 'total_gaji')
                        ->orWhere('mc.componen_tipe', 'gaji');
                })
                ->select(
                    'slip_gaji.users_id',
                    'slip_gaji.componen_code',
                    'slip_gaji.slip_bulan',
                    'slip_gaji.slip_tahun'
                )
                ->get();
                // return $gajiExist;
                
                if ($gajiExist->isNotEmpty()) {
                    $isiGaji = false;
                } else {
                    $isiGaji = true;
                }

                if (!$isiGaji) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Data sudah ada',
                        'code' => 409 // Conflict
                    ], 409);
                } else {
                // Gaji Pokok
                $componenCodeGaji = MasterComponen::where('componen_tipe', 'gaji')->value('componen_code');
                $insertGajiPokok = [     
                    'users_id' => $getUsersId,
                    'customer_code' => $getPerusahaanCode,
                    'slip_bulan' => $value['bulan'],
                    'slip_tahun' => $value['tahun'],
                    'componen_code' => $componenCodeGaji,
                    'slip_nilai' => $value['gaji'],
                    'config_status' => 1,
                    'created_by' => $value['created_by'],
                ];
                $id = (new SlipGaji)->add($insertGajiPokok);

                // Tunjangan Jabatan
                $componenCodeTunjanganJabatan = MasterComponen::where('componen_tipe', 'tunjangan_jabatan')->value('componen_code');
                $insertTunjanganJabatan = [     
                    'users_id' => $getUsersId,
                    'customer_code' => $getPerusahaanCode,
                    'slip_bulan' => $value['bulan'],
                    'slip_tahun' => $value['tahun'],
                    'componen_code' => $componenCodeTunjanganJabatan,
                    'slip_nilai' => $value['tunjangan_jabatan'] ?? 0,
                    'config_status' => 1,
                    'created_by' => $value['created_by'],
                ];
                $id = (new SlipGaji)->add($insertTunjanganJabatan);

                // Tunjangan Tetap
                $componenCodeTunjanganTetap = MasterComponen::where('componen_tipe', 'tunjangan_tetap')->value('componen_code');
                $insertTunjanganTetap = [     
                    'users_id' => $getUsersId,
                    'customer_code' => $getPerusahaanCode,
                    'slip_bulan' => $value['bulan'],
                    'slip_tahun' => $value['tahun'],
                    'componen_code' => $componenCodeTunjanganTetap,
                    'slip_nilai' => $value['tunjangan_tetap'] ?? 0,
                    'config_status' => 1,
                    'created_by' => $value['created_by'],
                ];
                $id = (new SlipGaji)->add($insertTunjanganTetap);

                // Tunjangan Khusus
                $componenCodeTunjanganKhusus = MasterComponen::where('componen_tipe', 'tunjangan_khusus')->value('componen_code');
                $insertTunjanganKhusus = [     
                    'users_id' => $getUsersId,
                    'customer_code' => $getPerusahaanCode,
                    'slip_bulan' => $value['bulan'],
                    'slip_tahun' => $value['tahun'],
                    'componen_code' => $componenCodeTunjanganKhusus,
                    'slip_nilai' => $value['tunjangan_khusus'] ?? 0,
                    'config_status' => 1,
                    'created_by' => $value['created_by'],
                ];
                $id = (new SlipGaji)->add($insertTunjanganKhusus);

                // CDT (potongan)
                $componenCodeCDT = MasterComponen::where('componen_tipe', 'potongan_cdt')->value('componen_code');
                $insertCDT = [     
                    'users_id' => $getUsersId,
                    'customer_code' => $getPerusahaanCode,
                    'slip_bulan' => $value['bulan'],
                    'slip_tahun' => $value['tahun'],
                    'componen_code' => $componenCodeCDT,
                    'slip_nilai' => $value['cdt'] ?? 0,
                    'config_status' => 1,
                    'created_by' => $value['created_by'],
                ];
                $id = (new SlipGaji)->add($insertCDT);
                // Lembur Hitungan
                $insertJamLembur = [     
                    'users_id' => $getUsersId,
                    'customer_code' => $getPerusahaanCode,
                    'slip_bulan' => $value['bulan'],
                    'slip_tahun' => $value['tahun'],
                    'componen_code' => 'jam_lembur',
                    'slip_nilai' => $value['lembur_efektif'] ?? 0,
                    'config_status' => 0,
                    'created_by' => $value['created_by'],
                ];
                $id = (new SlipGaji)->add($insertJamLembur);
                $insertNilai = [     
                    'users_id' => $getUsersId,
                    'customer_code' => $getPerusahaanCode,
                    'slip_bulan' => $value['bulan'],
                    'slip_tahun' => $value['tahun'],
                    'componen_code' => 'nominal_lembur',
                    'slip_nilai' => $value['lembur_nominal'] ?? 0,
                    'config_status' => 0,
                    'created_by' => $value['created_by'],
                ];
                $id = (new SlipGaji)->add($insertNilai);

                // ========== TAMBAHAN: Handle Data Komponen Dinamis ==========
                if (!empty($value['data_komponen']) && is_array($value['data_komponen'])) {
                foreach ($value['data_komponen'] as $komponenName => $komponenNilai) 
                    {
                        $componenData = MasterComponen::where('componen_name', $komponenName)
                            ->select('componen_code', 'tipe_input')
                            ->first();

                        if (!$componenData) {
                            continue;
                        }
                        $componenCode = $componenData->componen_code;
                        $tipeInput = $componenData->tipe_input;
                            
                        $insertKomponen = [
                            'users_id'      => $getUsersId,
                            'customer_code' => $getPerusahaanCode,
                            'slip_bulan'    => $value['bulan'],
                            'slip_tahun'    => $value['tahun'],
                            'componen_code' => $componenCode,
                            'slip_nilai'    => $komponenNilai ?? 0,
                            'config_status' => 1,
                            'created_by'    => intval($value['created_by']),
                        ];
                            
                        //  1. uang_makan
                        if ($tipeInput === 'uang_makan') {
                            $departemen = PlacementDepartemen::where('users_id', $getUsersId)->value('departemen_code');
                            if (!$departemen) {
                                return response()->json([
                                    'code' => 'MD000',
                                    'message' => 'Departemen tidak ditemukan untuk user ini.'
                                ], 404);
                            }
                        
                            $nilai_tunjangan = Tunjangan::leftJoin('placement_departemen as pd', 'pd.departemen_code', '=', 'tunjangan.departemen_code')
                                ->where('tunjangan.departemen_code', $departemen)
                                ->where('tunjangan.tipe_tunjangan', 'Hari')
                                ->select('tunjangan.uang_makan', 'tunjangan.uang_transport')
                                ->first();
                            $uangMakan = $nilai_tunjangan->uang_makan ?? 0;
                            $uangTransport = $nilai_tunjangan->uang_transport ?? 0;
                        
                            if (is_null($komponenNilai)) {
                                $slipNilai = ($value['attendday'] ?? 0) * $uangMakan;
                            } elseif (strlen((string)(int)$komponenNilai) <= 2) {
                                $slipNilai = (int)$komponenNilai * $uangMakan;
                            } else {
                                $slipNilai = (int)$komponenNilai;
                            }
                        
                            $insertKomponenMakan = [
                                'users_id'      => $getUsersId,
                                'customer_code' => $getPerusahaanCode,
                                'slip_bulan'    => $value['bulan'],
                                'slip_tahun'    => $value['tahun'],
                                'componen_code' => $componenCode,
                                'slip_nilai'    => $slipNilai,
                                'config_status' => 1,
                                'created_by'    => intval($value['created_by']),
                            ];
                        
                            $id = (new SlipGaji)->add($insertKomponenMakan);
                        } 
                        elseif ($tipeInput === 'uang_transport') {
                            $departemen = PlacementDepartemen::where('users_id', $getUsersId)->value('departemen_code');
                            if (!$departemen) {
                                return response()->json([
                                    'code' => 'MD000',
                                    'message' => 'Departemen tidak ditemukan untuk user ini.'
                                ], 404);
                            }
                        
                            $nilai_tunjangan = Tunjangan::leftJoin('placement_departemen as pd', 'pd.departemen_code', '=', 'tunjangan.departemen_code')
                                ->where('tunjangan.departemen_code', $departemen)
                                ->where('tunjangan.tipe_tunjangan', 'Hari')
                                ->select('tunjangan.uang_makan', 'tunjangan.uang_transport')
                                ->get();
                        
                            $firstTunjangan = $nilai_tunjangan->first();
                            $uangMakan = $firstTunjangan->uang_makan ?? 0;
                            $uangTransport = $firstTunjangan->uang_transport ?? 0;
                        
                            if (is_null($komponenNilai)) {
                                $slipNilai = ($value['attendday'] ?? 0) * $uangTransport;
                            } elseif (strlen((string)(int)$komponenNilai) <= 2) {
                                $slipNilai = (int)$komponenNilai * $uangTransport;
                            } else {
                                $slipNilai = (int)$komponenNilai;
                            }
                        
                            $insertKomponenTransport = [
                                'users_id'      => $getUsersId,
                                'customer_code' => $getPerusahaanCode,
                                'slip_bulan'    => $value['bulan'],
                                'slip_tahun'    => $value['tahun'],
                                'componen_code' => $componenCode,
                                'slip_nilai'    => $slipNilai,
                                'config_status' => 1,
                                'created_by'    => intval($value['created_by']),
                            ];
                            $id = (new SlipGaji)->add($insertKomponenTransport);
                        }
                        elseif ($tipeInput === 'uang_makan_transport') {
                            $departemen = PlacementDepartemen::where('users_id', $getUsersId)->value('departemen_code');
                            if (!$departemen) {
                                return response()->json([
                                    'code' => 'MD000',
                                    'message' => 'Departemen tidak ditemukan untuk user ini.'
                                ], 404);
                            }
                        
                            $nilai_tunjangan = Tunjangan::leftJoin('placement_departemen as pd', 'pd.departemen_code', '=', 'tunjangan.departemen_code')
                                ->where('tunjangan.departemen_code', $departemen)
                                ->where('tunjangan.tipe_tunjangan', 'Hari')
                                ->select('tunjangan.uang_makan', 'tunjangan.uang_transport')
                                ->get();
                        
                            $firstTunjangan = $nilai_tunjangan->first();
                            $uangMakan = $firstTunjangan->uang_makan ?? 0;
                            $uangTransport = $firstTunjangan->uang_transport ?? 0;
                            $uangMakanTransport = $uangMakan + $uangTransport;
                        
                            if (is_null($komponenNilai)) {
                                $slipNilai = ($value['attendday'] ?? 0) * $uangMakanTransport;
                            } elseif (strlen((string)(int)$komponenNilai) <= 2) {
                                $slipNilai = (int)$komponenNilai * $uangMakanTransport;
                            } else {
                                $slipNilai = (int)$komponenNilai;
                            }

                            $insertKomponenMakanTransport = [
                                'users_id'      => $getUsersId,
                                'customer_code' => $getPerusahaanCode,
                                'slip_bulan'    => $value['bulan'],
                                'slip_tahun'    => $value['tahun'],
                                'componen_code' => $componenCode,
                                'slip_nilai'    => $slipNilai,
                                'config_status' => 1,
                                'created_by'    => intval($value['created_by']),
                            ];
                            $id = (new SlipGaji)->add($insertKomponenMakanTransport);
                        }
                        //  4. lainnya
                        else {
                            $id = (new SlipGaji)->add($insertKomponen);
                        }    
                    }
                }
            }
            }

            DB::commit();
            $this->return = array_merge((array)$this->return, [
                'status' => true,
                'message' => 'Data berhasil diupload',
                'code' => 200
            ]);

            return response()->json($this->return, $this->return['code']);
        } catch (\Exception $e) {
            DB::rollBack(); // Ada error, batalkan semua transaksi
        
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menyimpan data: ' . $e->getMessage(),
            ], 500);
        }

    }

    public function UploadAttendeeSummary(Request $r)
    {
        unset($r['userAccess']);
        unset($r['appAccess']);
        unset($r['auth']);

        DB::beginTransaction();

        try {
            foreach ($r->post() as $key => $value) {
                // Cek duplikat dulu
                $exists = AttendeeSummary::where('users_id', $value['users_id'])
                    ->where('bulan', $value['bulan'])
                    ->where('tahun', $value['tahun'])
                    ->exists();

                if ($exists) {
                    DB::rollBack();
                    return response()->json([
                        'status' => false,
                        'message' => 'Data sudah ada untuk user ID ' . $value['users_id'] . ' pada bulan ' . $value['bulan'] . ' tahun ' . $value['tahun'],
                        'code' => 409 // Conflict
                    ], 409);
                }

                $attendSum = [     
                    'users_id' => $value['users_id'],
                    'bulan' => $value['bulan'],
                    'tahun' => $value['tahun'],
                    'workday' => $value['workday'],
                    'attendday' => $value['attendday'],
                    'cdt' => $value['cdt'],
                    'created_by' => $value['created_by'],
                ];

                $id = (new AttendeeSummary)->add($attendSum);
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Data berhasil diupload',
                'code' => 200
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Gagal upload data: ' . $e->getMessage(),
                'code' => 500
            ], 500);
        }
    }


    public function uploadJamLembur(Request $r)
    {   
        unset($r['userAccess']);
        unset($r['appAccess']);
        unset($r['auth']);
        DB::beginTransaction();
        
        foreach ($r->post() as $key => $value) {
            $getComponenCode = MasterComponen::where('componen_tipe', $value['componen_code'])->first();
                $newSlipGaji = [     
                    'customer_code' => $value['customer_code'],
                    'users_id' => $value['users_id'],
                    'slip_bulan' => $value['slip_bulan'],
                    'slip_tahun' => $value['slip_tahun'],
                    'lembur_efektif' => $value['input_lembur_efektif'],
                    'klaim_hari' => $value['klaim_hari'],
                    'slip_nilai' => $value['nominal_hitung_lembur'],
                    'componen_code' => $getComponenCode->componen_code,
                    'config_status' => 1,
                    'created_by' => $value['created_by'],
                ];
            $id = (new SlipGaji)->add($newSlipGaji);
        }

        DB::commit();
        $this->return = array_merge((array)$this->return, [
            'status' => true,
            'message' => 'Data berhasil diupload',
            'code' => 200
        ]);

        return response()->json($this->return, $this->return['code']);
    }

    // report pendapatan per bank
    public function reportGajiBank(Request $r)
    {
        try {
            $customer = MasterCustomer::select('customer_code', 'customer_name', 'unit_code', 'customer_tipe_company')
                ->where('status', 1)
                ->where('customer_code', $r->customer_code)
                ->first(); // hanya satu customer

            if (!$customer) {
                return response()->json([
                    'code' => 404,
                    'message' => 'Customer tidak ditemukan.'
                ]);
            }
            $customerName = $customer->customer_name;
            $unitCode = $customer->unit_code;
            $tipe = $customer->customer_tipe_company;
            $bulanMapping = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
            ];
            $bulan = str_pad($r->bulan, 2, '0', STR_PAD_LEFT);
            $dataHeader = [
            'nama_perusahaan' => $customerName,
            'bulan' => $bulanMapping[(int)$bulan],
            'tahun' => $r->tahun,
            'tanggal' => $r->endDate,
            'kode_unit' => $unitCode,
            'tipe' => $tipe
             ];
            //  return $dataHeader;
            $komponen = DB::table('site_componen')
                ->join('mst_componen', 'site_componen.componen_code', '=', 'mst_componen.componen_code')
                ->select(
                    'mst_componen.componen_code',
                    'mst_componen.componen_name',
                    'mst_componen.componen_tipe',
                    'site_componen.componen_status',
                    'site_componen.customer_code'
                )
                ->where('site_componen.customer_code', $r->customer_code)
                ->where('site_componen.componen_status', 1)
                ->orderBy('site_componen.componen_code', 'asc')
                ->get();

            // Kelompokkan komponen berdasarkan tipe
            $gajiCode = $komponen->whereIn('componen_tipe', ['gaji', 'tunjangan_jabatan', 'tunjangan_tetap', 'tunjangan_khusus'])->pluck('componen_name');
            $lemburCode = $komponen->where('componen_tipe', 'lembur')->pluck('componen_name');
            $pendapatanCode = $komponen->whereIn('componen_tipe', ['tunjangan', 'pendapatan'])->pluck('componen_name');
            $potonganCode = $komponen->whereIn('componen_tipe', ['potongan_cdt', 'potongan'])->pluck('componen_name');
            $BPJSCode = $komponen->whereIn('componen_tipe', [
                'bpjstk_perusahaan', 'bpjskes_perusahaan', 'bpjspen_perusahaan',
                'bpjstk_karyawan', 'bpjskes_karyawan', 'bpjspen_karyawan'
            ])->pluck('componen_name');
            $potonganPPH21TER = $komponen->where('componen_tipe', 'potongan_pph')->pluck('componen_name');
            $totalPendapatanCode = $komponen->where('componen_tipe', 'total_pendapatan')->pluck('componen_name');
            $totalPotonganCode = $komponen->where('componen_tipe', 'total_potongan')->pluck('componen_name');
            $totalGajiCode = $komponen->where('componen_tipe', 'total_gaji')->pluck('componen_name');

            $bulan = str_pad($r->bulan, 2, '0', STR_PAD_LEFT);

            $nilaiPendapatanPokok = SlipGaji::join('placement', 'placement.users_id', '=', 'slip_gaji.users_id')
                ->join('profiles as p', 'p.users_id', '=', 'slip_gaji.users_id')
                ->join('data_rekening', 'data_rekening.users_id', '=', 'slip_gaji.users_id')
                ->join('mst_bank', 'mst_bank.bi_code', '=', 'data_rekening.bi_code')
                ->join('attendee_summary as asum', 'asum.users_id', '=', 'slip_gaji.users_id')
                ->join('placement_departemen as pd', 'pd.users_id', '=', 'p.users_id')
                ->join('mst_departemen as md', 'md.departemen_code', '=', 'pd.departemen_code')
                ->join('mst_componen as mc', 'mc.componen_code', '=', 'slip_gaji.componen_code')
                ->select(
                    'p.profile_name',
                    'p.nik',
                    'mst_bank.bank_name',
                    'mst_bank.skn_status',
                    'data_rekening.no_rekening',
                    'md.departemen_name',
                    'slip_gaji.slip_nilai',
                    'slip_gaji.users_id',
                    'mc.componen_name'
                )
                ->where('placement.customer_code', $r->customer_code)
                ->whereIn('componen_name', $totalGajiCode)
                ->where('slip_gaji.slip_bulan', $bulan)
                ->where('asum.bulan', $bulan)
                ->where('asum.tahun', $r->tahun)
                ->where('slip_gaji.slip_tahun', $r->tahun)
                ->whereNull('slip_gaji.deleted_at')
                ->where('data_rekening.rek_status', 1);

            if (in_array($r->via, [1, 2, 3])) {
                $nilaiPendapatanPokok->where('mst_bank.skn_status', $r->via);
            }

            $nilaiPendapatanPokok = $nilaiPendapatanPokok->get();

            // return $nilaiPendapatanPokok;

            // Buat header dinamis
            $headerTotalGaji = $nilaiPendapatanPokok->pluck('componen_name')->unique()->values()->all();


            // Gabungkan semua header
            $finalHeader = array_merge(
                ['NAMA KARYAWAN', 'NIK', 'BANK', 'NO. REK', 'TOTAL PENDAPATAN', 'TOTAL TERIMA'],
                $headerTotalGaji
            );
            // Group by users_id
            $groupedPendapatanPokok = $nilaiPendapatanPokok->groupBy('users_id');

            // Hasil akhir
            $dataPendapatanByDepartemen = [];

            foreach ($groupedPendapatanPokok as $userData) {
                $first = $userData->first();
            
                $row = [
                    'NAMA KARYAWAN' => $first->profile_name,
                    'NIK' => $first->nik,
                    'BANK' => $first->bank_name,
                    'NO. REK' => $first->no_rekening
                ];
            
                // Default 0 untuk semua komponen
                foreach (array_slice($finalHeader, 6) as $compName) {
                    $row[$compName] = 0;
                }
            
                // Isi nilai slip
                foreach ($userData as $item) {
                    if (isset($row[$item->componen_name])) {
                        $nilai = (float) $item->slip_nilai;
                        $desimal = $nilai - floor($nilai);
                        $nilai = ($desimal > 0.5) ? ceil($nilai) : floor($nilai);
                        $row[$item->componen_name] = $nilai;
                    }
                }
            
                // Hitung total gaji & total terima setelah semua nilai masuk
                $totalGaji = 0;
                foreach (array_slice($finalHeader, 6) as $compName) {
                    $totalGaji += $row[$compName];
                }
            
                $sknStatus = $first->skn_status ?? 0;
                $admBank = ($sknStatus == 1) ? 2900 : 0;
                $totalTerima = $totalGaji - $admBank;
                $row['total gaji'] = $totalGaji;
                $row['biaya adm bank'] = $admBank;
                $row['total terima'] = $totalTerima;
            
                $deptName = $first->departemen_name;
            
                if (!isset($dataPendapatanByDepartemen[$deptName])) {
                    $dataPendapatanByDepartemen[$deptName] = [];
                }
            
                $dataPendapatanByDepartemen[$deptName][] = $row;
            }
            
            // Format final dan hitung TOTAL
            $finalData = [];
            $grandTotalGaji = 0;
            $grandTotalTerima = 0;
            $grandTotalPotongan = 0;

            foreach ($dataPendapatanByDepartemen as $departemen => $data) {
                // Inisialisasi total row
                $totalRow = [
                    'NAMA KARYAWAN' => 'SUB TOTAL',
                    'NIK' => '',
                    'BANK' => '',
                    'NO. REK' => '',
                    'total gaji' => 0,  // Total gaji per departemen
                    'biaya adm bank' => 0,
                    'total terima' => 0 // Total terima per departemen
                ];

                // Loop data per karyawan untuk menghitung total
                foreach ($data as $row) {
                    // Akumulasi total gaji dan total terima per departemen
                    $totalRow['total gaji'] += (float) $row['total gaji'];
                    $totalRow['total terima'] += (float) $row['total terima'];
                    $totalRow['biaya adm bank'] += (float) $row['biaya adm bank'];
                    
                }

                // Menambahkan total row (sub total) ke dalam data per departemen
                $data[] = $totalRow;

                // Menambahkan data per departemen ke dalam final data
                $finalData[] = [
                    'departemen_name' => $departemen,
                    'data' => $data,
                ];
                
                // Update grand total jika diperlukan
                $grandTotalGaji += $totalRow['total gaji'];
                $grandTotalPotongan += $totalRow['biaya adm bank'];
                $grandTotalTerima += $totalRow['total terima'];
            }
            // return $finalData;
            // $grandTotalBersih = $grandTotalGaji - $totalPotongan;
            if ($r->via == 1) {
                $gajiVia = 'SKN';
            } elseif ($r->via == 2) {
                $gajiVia = 'BANK MANDIRI';
            } elseif ($r->via == 3) {
                $gajiVia = 'BANK NIAGA';
            } else {
                $gajiVia = 'BANK NIAGA/ BANK MANDIRI/ SKN';
            }
            // return $gajiVia;
            // Render ke PDF
            $filename = 'REPORT' . ' ' . 'TAGIHAN' . ' ' . strtoupper($dataHeader['tipe']) . ' ' . strtoupper($dataHeader['nama_perusahaan']) . ' ' . strtoupper($dataHeader['bulan']) . ' ' . strtoupper($dataHeader['tahun']) . '.pdf';
            $pdf = PDF::loadHTML(
                view('template_tagihan_per_bank', [
                    'finalData' => $finalData,
                    'dataHeader' => $dataHeader,
                    'grandTotalGaji' => $grandTotalGaji,
                    'grandTotalPotongan' => $grandTotalPotongan,
                    'grandTotalTerima' => $grandTotalTerima,
                    'gajiVia' => $gajiVia
                ])->render()
            )->setPaper('A4', 'portrait')
            ->setOptions(['isHtml5ParserEnabled' => true, 'isPhpEnabled' => true]);
            
            return $pdf->stream($filename);
            
            
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'    => true,
                'message'   => $err->getMessage(),
                'code'      => 200
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function permintaanGajiPerusahaan(Request $r)
    {
        try {
            
            
        } catch (\Throwable $err) {
            $this->return = array_merge((array)$this->return, [
                'status'    => true,
                'message'   => $err->getMessage(),
                'code'      => 200
            ]);
        }

        return response()->json($this->return, $this->return['code']);
    }

    public function add(Request $r)
    {
        $data = $r->all();
        $data['slip_nilai'] = empty($r->slip_nilai) ? null : (float) $r->slip_nilai;
       

        if (!($id = (new SlipGaji)->add($data))) {
            \Log::error('Gagal menambahkan slip gaji', ['data' => $data]);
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
        // Validation holiday date exists
        if ((new SlipGaji)->isExists($r)) {
            $this->return = array_merge((array)$this->return, [
                'status' => false,
                'message' => 'List konfigurasi telah terdaftar',
                'code' => 401
            ]);

            return response()->json($this->return, $this->return['code']);
        }

        if (!($id = (new SlipGaji)->edit($r->all(), $r->id))) {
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

    public function delete(Request $r)
    {
        // proses soft delete
        $del = (new SlipGaji)->where(['id' => $r->id])->update([
            'deleted_by' => $r->deleted_by,
            'deleted_at' => $this->curTimestamp
        ]);
        if (!$del) {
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
    public function generatePdf(Request $r)
    {
        $users_id = Profiles::where('nik', $r->nik)->value('users_id');
        // return $users_id;
        // $data = SlipGaji::leftjoin('mst_componen as mc', 'mc.componen_code', '=', 'slip_gaji.componen_code')
        //         ->leftjoin('mst_customer as mcus', 'mcus.customer_code', '=', 'slip_gaji.customer_code')
        //         ->leftjoin('mst_customer_placement as customer_placement', 'customer_placement.customer_code', '=', 'mcus.customer_code')
        //         ->leftjoin('placement_departemen AS pd', 'pd.users_id', '=', 'slip_gaji.users_id')
        //         ->leftjoin('mst_departemen', 'mst_departemen.departemen_code', '=', 'pd.departemen_code')
        //         ->leftjoin('site_bpjs', 'site_bpjs.customer_code', '=', 'slip_gaji.customer_code')
        //         ->leftjoin('mst_bpjs', 'mst_bpjs.bpjs_code', '=', 'site_bpjs.bpjs_code')
        //         ->leftjoin('data_rekening' , 'data_rekening.users_id', '=', 'slip_gaji.users_id')
        //         ->leftjoin('profiles', 'profiles.users_id', '=', 'slip_gaji.users_id')
        //         ->leftjoin('gaji_pokok', 'gaji_pokok.users_id', '=', 'slip_gaji.users_id')
        //         ->select(
        //             'mcus.customer_name', 'mc.componen_name', 'profiles.profile_name', 'mst_departemen.departemen_name', 
        //             'profiles.nik', 'profiles.profile_name', 'slip_gaji.componen_code', 
        //             'slip_gaji.config_status', 'mc.componen_tipe', 'slip_gaji.slip_bulan', 
        //             'slip_gaji.slip_nilai', 'slip_gaji.slip_tahun', 'mst_bpjs.bpjs_jht', 
        //             'mst_bpjs.bpjs_jkk', 'mst_bpjs.bpjs_jkm', 'mst_bpjs.bpjsp_persen_karyawan', 
        //             'mst_bpjs.bpjst_persen_karyawan', 'mst_bpjs.bpjsk_persen_karyawan', 'mst_bpjs.bpjsk_persen', 'mst_bpjs.bpjsp_persen'
        //         )
        //         ->where('slip_gaji.users_id', $users_id)
        //         ->where('data_rekening.rek_status', 1)
        //         ->where('site_bpjs.bpjs_status', 1)
        //         ->where('slip_gaji.slip_bulan', $r->bulan)
        //         ->where('slip_gaji.slip_bulan', $r->tahun)
        //         ->where('gaji_pokok.gapok_status', 1)
        //         ->whereNull('slip_gaji.deleted_at')
        //         ->distinct()
        //         ->get();

        $data = SlipGaji::Join('mst_customer as mcus', 'mcus.customer_code', '=', 'slip_gaji.customer_code')
        ->Join('mst_componen as mc', 'mc.componen_code', '=', 'slip_gaji.componen_code')
        ->Join('mst_customer_placement', 'mst_customer_placement.customer_code', '=', 'slip_gaji.customer_code')
        ->Join('site_bpjs', 'site_bpjs.customer_code', '=', 'slip_gaji.customer_code')
        ->Join('mst_bpjs', 'mst_bpjs.bpjs_code', '=', 'site_bpjs.bpjs_code')
        ->Join('placement_departemen as pd', 'pd.users_id', '=', 'slip_gaji.users_id')
        ->Join('mst_departemen as md', 'md.departemen_code', '=', 'pd.departemen_code')
        ->Join('profiles as p', 'p.users_id', '=', 'slip_gaji.users_id')
        ->select(
        'p.profile_name', 
        'p.nik', 
        'mc.componen_name', 
        'mc.componen_tipe', 
        'mcus.customer_name', 
        'mst_customer_placement.customer_placement',
        'slip_gaji.slip_nilai',
        'slip_gaji.slip_bulan',
        'slip_gaji.slip_tahun',
        'mst_bpjs.bpjs_jht',
        'mst_bpjs.bpjs_jkk',
        'mst_bpjs.bpjs_jkm',
        'mst_bpjs.bpjsp_persen',
        'mst_bpjs.bpjsk_persen',
        'mst_bpjs.bpjsp_persen_karyawan',
        'mst_bpjs.bpjst_persen_karyawan',
        'mst_bpjs.bpjsk_persen_karyawan',
        'md.departemen_name'
        )
        ->where('slip_gaji.users_id', $users_id)
        ->where('slip_gaji.slip_bulan', $r->bulan)
        ->where('slip_gaji.slip_tahun', $r->tahun)
        ->where('site_bpjs.bpjs_status', 1)
        ->distinct()
        ->get();
        // return $data;

        // Jika data tidak ditemukan
        if ($data->isEmpty()) {
            return "Data tidak ditemukan";
        }

        // Mapping angka bulan menjadi nama bulan
        $bulanMapping = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        // Format data untuk tampilan
        $data = $data->map(function ($item) use ($bulanMapping) {
            $item->slip_bulan = $bulanMapping[(int)$item->slip_bulan] ?? $item->slip_bulan;
            
            // Jika componen_tipe bukan "jam_lembur", ubah ke format Rupiah
            if ($item->componen_tipe !== "jam_lembur") {
                $item->slip_nilai = number_format($item->slip_nilai, 0, ',', '.');
            } else {
                $item->slip_nilai = round($item->slip_nilai); // Membulatkan angka
            }
        
            // Pastikan nilai tidak null sebelum operasi
            $imageLogo = base_path('/public/image/logo-kbp.png');
            // $item->image = $imageLogo;
            $jht = ($item->bpjs_jht ?? 0) * 100;
            $jkk = ($item->bpjs_jkk ?? 0) * 100;
            $jkm = ($item->bpjs_jkm ?? 0) * 100;
            $item->bpjsTKP = round($jht + $jkk + $jkm, 2);

            // return $bpjsTKP;
        
            // Format setelah perhitungan
            $item->bpjs_jht = number_format($jht, 2, ',', '.');
            $item->bpjs_jkk = number_format($jkk, 2, ',', '.');
            $item->bpjs_jkm = number_format($jkm, 2, ',', '.');
        
            $item->bpjsp_persen = number_format(($item->bpjsp_persen ?? 0) * 100);
            $item->bpjsk_persen = number_format(($item->bpjsk_persen ?? 0) * 100);
            $item->bpjsp_persen_karyawan = number_format(($item->bpjsp_persen_karyawan ?? 0) * 100);
            $item->bpjst_persen_karyawan = number_format(($item->bpjst_persen_karyawan ?? 0) * 100);
            $item->bpjsk_persen_karyawan = number_format(($item->bpjsk_persen_karyawan ?? 0) * 100);
        
            return $item;
        });
        // return $data;


        // if (file_exists($imageLogo)) {
        //     $imageData = file_get_contents($imageLogo);
        //     $base64Image = 'data:image/png;base64,' . base64_encode($imageData);
            
        //     return response()->json(['image_base64' => $base64Image]);
        // } else {
        //     return response()->json(['error' => 'File not found'], 404);
        // }

        
        // return view('template_slip', compact('data'));
        $filename = strtoupper($data->first()->nik) . ' ' . 
                    strtoupper($data->first()->slip_tahun) . '-' . 
                    strtoupper($data->first()->slip_bulan) . '.pdf';

        
        $pdf = app('dompdf.wrapper');
        $pdf = PDF::loadHTML(app('view')->make('template_slip', ['data' => $data])->render())
            ->setPaper('A4', 'potrait')
            ->setOptions(['isHtml5ParserEnabled' => true, 'isPhpEnabled' => true]);

        
        return $pdf->stream($filename);
    }

    public function tagihanBiayaOutsourcing(Request $r){
        $bulanMapping = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $bulan = str_pad($r->bulan, 2, '0', STR_PAD_LEFT);
        $customerName = MasterCustomer::where('customer_code', $r->customer_code)->value('customer_name');
        $dataHeader = [
            'nama_perusahaan' => $customerName,
            'bulan' => $bulanMapping[(int)$bulan],
            'tahun' => $r->tahun,
            'tanggal' => $r->endDate,
        ];
        // return $dataHeader;
        $nilaiSlip = SlipGaji::join('placement', 'placement.users_id', '=', 'slip_gaji.users_id')
        ->join('profiles as p', 'p.users_id', '=', 'slip_gaji.users_id')
        ->join('attendee_summary as asum', 'asum.users_id', '=', 'slip_gaji.users_id')
        ->join('placement_departemen as pd', 'pd.users_id', '=', 'p.users_id')
        ->join('mst_departemen as md', 'md.departemen_code', '=', 'pd.departemen_code')
        ->join('mst_componen as mc', 'mc.componen_code', '=', 'slip_gaji.componen_code')
        ->select(
            'p.profile_name',
            'p.nik',
            'p.joindate',
            'p.mariage_status',
            'asum.workday',
            'asum.attendday',
            'md.departemen_name',
            'slip_gaji.slip_nilai',
            'slip_gaji.users_id',
            'mc.componen_name',
            'mc.componen_tipe',
            'mc.tagihan_potongan',
            'mc.tipe_input'
        )
        ->where('placement.customer_code', $r->customer_code)
        ->where('slip_gaji.slip_bulan', $bulan)
        ->where('asum.bulan', $bulan)
        ->where('asum.tahun', $r->tahun)
        ->where('slip_gaji.slip_tahun', $r->tahun)
        ->whereNull('slip_gaji.deleted_at')
        ->get();
        
        // kategorinya
        $pendapatanPokok = $nilaiSlip->filter(function ($item) {
            return in_array($item->componen_tipe, ['gaji', 'tunjangan_jabatan', 'tunjangan_tetap', 'tunjangan_khusus']);
        });
        $lembur = $nilaiSlip->filter(function ($item) {
            return $item->componen_name === 'Lembur';
        });
        $tunjanganMakanTransport = $nilaiSlip->filter(function ($item) {
            return $item->componen_tipe === 'tunjangan';
        });
        $pendapatan = $nilaiSlip->filter(function ($item) {
            return $item->componen_tipe === 'pendapatan';
        });
        $BPJS = $nilaiSlip->filter(function ($item) {
            return in_array($item->componen_tipe, [
                'bpjstk_perusahaan',
                'bpjskes_perusahaan',
                'bpjspen_perusahaan'
            ]);
        })->map(function ($item) {
            switch ($item->componen_tipe) {
                case 'bpjstk_perusahaan':
                    $item->label = 'BPJS Tenagakerja Perusahaan';
                    break;
                case 'bpjskes_perusahaan':
                    $item->label = 'BPJS Kesehatan Perusahaan';
                    break;
                case 'bpjspen_perusahaan':
                    $item->label = 'BPJS Pensiun Perusahaan';
                    break;
            }
            return $item;
        });
        $potonganCDT = $nilaiSlip->filter(function ($item) {
            return $item->componen_tipe === 'potongan_cdt';
        });
        $potongan = $nilaiSlip->filter(function ($item) {
            return $item->componen_tipe === 'potongan' && $item->tagihan_potongan == 1;
        });

        // nilainya
        $pendapatanPokokNilai = $pendapatanPokok->groupBy('componen_name')->map(function ($items, $key) {
            $sum = $items->sum('slip_nilai');
            $fee = round($sum * 0.08);
            return [
                'componen_name' => $key,
                'nilai' => $sum,
                'fee_8' => $fee,
                'total' => $sum + $fee
            ];
        })->filter(function ($item) {
            return $item['nilai'] > 0;
        })->values();
        
        $lemburNilai = $lembur->groupBy('componen_name')->map(function ($items, $key) {
            $sum = $items->sum('slip_nilai');
            $fee = $sum * 0.08;
            return [
                'componen_name' => $key,
                'nilai' => $sum,
                'fee_8' => $fee,
                'total' => $sum + $fee
            ];
        })->filter(function ($item) {
            return $item['nilai'] > 0;
        })->values();
        
        $tunjanganMakanTransportNilai = $tunjanganMakanTransport->groupBy('componen_name')->map(function ($items, $key) {
            $sum = $items->sum('slip_nilai');
            $fee = $sum * 0.08;
            return [
                'componen_name' => $key,
                'nilai' => $sum,
                'fee_8' => $fee,
                'total' => $sum + $fee
            ];
        })->filter(function ($item) {
            return $item['nilai'] > 0;
        })->values();
        
        $pendapatanNilai = $pendapatan->groupBy('componen_name')->map(function ($items, $key) {
            $sum = $items->sum('slip_nilai');
            $fee = $sum * 0.08;
            return [
                'componen_name' => $key,
                'nilai' => $sum,
                'fee_8' => $fee,
                'total' => $sum + $fee
            ];
        })->filter(function ($item) {
            return $item['nilai'] > 0;
        })->values();
        
        $BPJSNilai = $BPJS->groupBy('componen_name')->map(function ($items, $key) {
            $sum = $items->sum('slip_nilai');
            $fee = $sum * 0.08;
            return [
                'componen_name' => $key,
                'nilai' => $sum,
                'fee_8' => $fee,
                'total' => $sum + $fee
            ];
        })->filter(function ($item) {
            return $item['nilai'] > 0;
        })->values();
        
        $potonganNilai = $potongan->groupBy('componen_name')->map(function ($items, $key) {
            $sum = $items->sum('slip_nilai');
            $fee = $sum * 0.08;
            return [
                'componen_name' => $key,
                'nilai' => $sum,
                'fee_8' => $fee,
                'total' => $sum + $fee
            ];
        })->values();

        $potonganCDTNilai = $potonganCDT->groupBy('componen_name')->map(function ($items, $key) {
            $sum = round($items->sum('slip_nilai'));
            $fee = round($sum * 0.08);
            return [
                'componen_name' => $key,
                'nilai' => $sum,
                'fee_8' => $fee,
                'total' => $sum + $fee
            ];
        })->values();
        
        $dataTagihan = collect()
        ->merge($pendapatanPokokNilai)
        ->merge($lemburNilai)
        ->merge($tunjanganMakanTransportNilai)
        ->merge($pendapatanNilai)
        ->merge($BPJSNilai)
        ->merge($potonganCDTNilai)
        ->merge($potonganNilai)
        ->map(function ($item) {
            $fee = round($item['nilai'] * 0.08); // pembulatan sesuai aturan umum
            return [
                'componen_name' => $item['componen_name'],
                'nilai' => $item['nilai'],
                'fee_8' => $fee,
                'total' => $item['nilai'] + $fee,
            ];
        })
        ->values();
    
        // Hitung subtotal
        $subtotal = [
            'componen_name' => 'TOTAL',
            'nilai' => $dataTagihan->sum('nilai'),
            'fee_8' => $dataTagihan->sum('fee_8'),
            'total' => $dataTagihan->sum('total'),
        ];
        $PPN = [
            'componen_name' => 'PPN 11%',
            'nilai' => null,
            'fee_8' => round($subtotal['fee_8'] * 0.11),
            'total' => round($subtotal['total'] * 0.11),
        ];
        $totalKwitansi = [
            'componen_name' => 'TOTALKWITANSI',
            'nilai' => $dataTagihan->sum('nilai'),
            'fee_8' => round($dataTagihan->sum('fee_8') + ($subtotal['fee_8'] * 0.11)),
            'total' => round($dataTagihan->sum('total') + ($subtotal['total'] * 0.11)),
        ];
        
        // Tambahkan subtotal ke baris paling akhir
        $dataTagihan->push($subtotal);
        $dataTagihan->push($PPN);
        $dataTagihan->push($totalKwitansi);
        
        // return response()->json($dataTagihan);
        $filename = 'LAMPIRAN' . ' ' . 'TAGIHAN' . ' ' . ' ' . strtoupper($dataHeader['nama_perusahaan']) . ' ' . strtoupper($dataHeader['bulan']) . ' ' . strtoupper($dataHeader['tahun']) . '.pdf';
        $pdf = app('dompdf.wrapper');
        $pdf = PDF::loadHTML(
                app('view')->make('template_biaya_tagihan', [
                    'dataTagihan' => $dataTagihan,
                    'dataHeader' => $dataHeader
                ])->render()
            )
            ->setPaper('A4', 'portrait')
            ->setOptions(['isHtml5ParserEnabled' => true, 'isPhpEnabled' => true]);

        return $pdf->download($filename);
    }

    public function deleteSlip(Request $r){

        $deleteSlip = SlipGaji::where('slip_tahun', $r->tahun)
        ->where('slip_bulan', $r->bulan)
        ->where('customer_code', $r->customer)
        ->select('id')
        ->get();

        return $deleteSlip;
        
    }

    public function deleteSlipSelected(Request $r)
    {
        unset($r['userAccess']);
        unset($r['appAccess']);
        unset($r['auth']);
        
        foreach ($r->post() as $key => $value) {
            $usersId = Profiles::where('nik', $value['nik'])->value('users_id'); 

            $tahun = $value['slip_tahun'];
            $slipBulan = strtoupper($value['slip_bulan']); 

            $mapBulan = [
                'JANUARI' => '01',
                'FEBRUARI' => '02',
                'MARET' => '03',
                'APRIL' => '04',
                'MEI' => '05',
                'JUNI' => '06',
                'JULI' => '07',
                'AGUSTUS' => '08',
                'SEPTEMBER' => '09',
                'OKTOBER' => '10',
                'NOVEMBER' => '11',
                'DESEMBER' => '12'
            ];

            $bulan = $mapBulan[$slipBulan] ?? '00';

            $deletedData = SlipGaji::where('users_id', $usersId)
                ->where('slip_bulan', $bulan)
                ->where('slip_tahun', $tahun)
                ->pluck('id');

            // return $deletedData;

            if ($deletedData->isNotEmpty()) {
                $delete = SlipGaji::whereIn('id', $deletedData)->update([
                    'updated_by' => $value['created_by'],
                    'deleted_by' => $value['created_by'],
                    'deleted_at' => Carbon::now(),
                    'updated_at' => Carbon::now()
                ]);

                // return $delete;
            }
        }
        return response()->json([
            'status' => true,
            'message' => 'Data slip gaji berhasil di-update.'
        ]);
    }



    public function showByCustomer(Request $r){

        // get data slip gaji berdasarkan request
        $data = SlipGaji::join('profiles as p', 'p.users_id', '=', 'slip_gaji.users_id')
            ->join('mst_componen', 'mst_componen.componen_code', '=', 'slip_gaji.componen_code')
            ->join('placement_departemen as pd', 'pd.users_id', '=', 'slip_gaji.users_id')
            ->join('mst_departemen as md', 'md.departemen_code', '=', 'pd.departemen_code')
            ->join('mst_customer as mc', 'mc.customer_code', '=', 'slip_gaji.customer_code')
            ->select(
                'p.nik',
                'p.profile_name',
                'slip_gaji.slip_bulan',
                'slip_gaji.slip_tahun',
                'md.departemen_name',
                'mc.customer_name',
                'mc.unit_code',
                'mst_componen.componen_tipe',
                'slip_gaji.slip_nilai'
            )
            ->where('slip_gaji.customer_code', $r->customer)
            ->where('slip_gaji.slip_bulan', $r->bulan)
            ->where('slip_gaji.slip_tahun', $r->tahun)
            ->whereNull('slip_gaji.deleted_by')
            ->whereIn('mst_componen.componen_tipe', ['gaji', 'total_pendapatan', 'total_potongan', 'total_gaji'])
            ->get();

        $result = [];

        foreach ($data as $item) {
            $key = $item->nik . '-' . $item->slip_bulan . '-' . $item->slip_tahun;
            $bulanMap = [
                '01' => 'Januari',
                '02' => 'Februari',
                '03' => 'Maret',
                '04' => 'April',
                '05' => 'Mei',
                '06' => 'Juni',
                '07' => 'Juli',
                '08' => 'Agustus',
                '09' => 'September',
                '10' => 'Oktober',
                '11' => 'November',
                '12' => 'Desember',
            ];
            
            $bulan = str_pad($item->slip_bulan, 2, '0', STR_PAD_LEFT);
            $namaBulan = $bulanMap[$bulan];

            if (!isset($result[$key])) {
                $result[$key] = [
                    'nik' => strtoupper($item->nik),
                    'profile_name' => strtoupper($item->profile_name),
                    'slip_bulan' => strtoupper($namaBulan),
                    'slip_tahun' => strtoupper($item->slip_tahun),
                    'departemen_name' => strtoupper($item->departemen_name),
                    'customer_name' => strtoupper(
                        $item->customer_name . 
                        ($item->unit_code ? " ({$item->unit_code})" : '')
                    ),
                    'gaji' => null,
                    'total_pendapatan' => null,
                    'total_potongan' => null,
                    'total_gaji' => null,
                ];
            }
            $result[$key][$item->componen_tipe] = number_format(round($item->slip_nilai), 0, ',', '.');
        }

        $finalResult = array_values($result);
        if ($finalResult) {
            return response()->json([
                'status' => true,
                'data' => $finalResult,
                'code' => 200  
            ]);
        } else {
            throw new Exception("Data Kosong");
        }         
    }
}
