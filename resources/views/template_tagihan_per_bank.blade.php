<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Tagihan Per Bank</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 10pt;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid black;
            padding: 4px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        .center {
            text-align: center;
        }
        .right {
            text-align: right;
        }
        .no-border {
            border: none;
        }
    </style>
</head>
<body>
    <table style="width: 100%; border: none; border-collapse: collapse;">
        <tr>
            <td style="padding: 5px 10px; text-align: left; width: 240px; border: none;">
                <img 
                    style="border: none;" 
                    height="45" 
                    src="data:image/png;base64,{{ base64_encode(file_get_contents(base_path('public/image/logo-kbp.png'))) }}" 
                    alt="KreasiBoga Primatama" 
                />
            </td>
            <td style="padding: 5px 10px; text-align: left; vertical-align: middle; height: 45px; border: none;"></td>
            <td style="padding: 5px 10px; text-align: left; vertical-align: middle; height: 45px; border: none;"></td>
            <td style="padding: 5px 10px; text-align: left; vertical-align: middle; height: 45px; border: none;"></td>
            <td style="padding: 5px 10px; text-align: left; vertical-align: middle; height: 45px; border: none;"></td>
            <td style="padding: 5px 10px; text-align: left; vertical-align: middle; height: 45px; border: none;"></td>
            <td style="padding: 5px 10px; text-align: left; height: 45px; border: none;">
                <div style="height: 45px; display: flex; align-items: center;">
                    <strong style="font-size: 33px;">{{ $dataHeader['kode_unit'] }}</strong>
                </div>
            </td>
        </tr>
    </table>
    <h3 class="left">GAJI {{ strtoupper($dataHeader['bulan']) }} {{ $dataHeader['tahun'] }}</h3>
    <p class="left"><strong>VIA {{ $gajiVia }}</strong></p> <br>

    <strong style="text-align: center;">PT. {{ strtoupper($dataHeader['nama_perusahaan']) }}</strong>

    @php $no = 1; @endphp

    <!-- Header Tabel -->
    <table style="width: 100%; table-layout: fixed; font-size: 10px; text-align: center; border: none;">
        <tr>
            <th style="width: 5%;">No</th>
            <th style="width: 20%;">NAMA KARYAWAN</th>
            <th style="width: 15%;">NIK</th>
            <th style="width: 10%;">BANK</th>
            <th style="width: 15%;">NO. REK</th>
            <th style="width: 12%;">TOTAL PENDAPATAN</th>
            <th style="width: 8%;">BIAYA ADM BANK</th>
            <th style="width: 15%;">TOTAL TERIMA</th>
        </tr>
    </table>

    @foreach($finalData as $departemen)
        <table style="width: 100%; table-layout: fixed; font-size: 10px; text-align: center; border: none;">
            <tr>
                <td colspan="8" style="text-align: left; font-weight: bold; padding: 10px 0; border: none;">
                    {{ $departemen['departemen_name'] }}
                </td>
            </tr>
            @foreach($departemen['data'] as $row)
                <tr>
                    @if($row['NAMA KARYAWAN'] === 'SUB TOTAL')
                        <td style="width: 5%;"></td>
                    @else
                        <td style="width: 5%;">{{ $no++ }}</td>
                    @endif
                    <td style="width: 20%;">{{ $row['NAMA KARYAWAN'] }}</td>
                    <td style="width: 15%;">{{ $row['NIK'] }}</td>
                    <td style="width: 10%;">{{ $row['BANK'] }}</td>
                    <td style="width: 15%;">{{ $row['NO. REK'] }}</td>
                    <td style="width: 12%;" class="right">{{ number_format($row['total gaji'], 0, ',', '.') }}</td>
                    <td style="width: 8%;" class="right">{{ number_format($row['biaya adm bank'], 0, ',', '.') }}</td>
                    <td style="width: 15%;" class="right">{{ number_format($row['total terima'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </table>
    @endforeach
    <br><br>
    <table style="width: 80%; font-size: 12px; border-collapse: collapse; border: 0;">
        <tr style="border: 0;">
            <td colspan="4" style="border: 0; padding: 0; line-height: 1;"><strong>PERINCIAN DANA GAJI</strong></td>
        </tr>
        <tr style="border: 0;">
            <td colspan="2" style="border: 0; padding: 0; line-height: 1;"><strong>PT. {{ strtoupper($dataHeader['nama_perusahaan']) }}</strong></td>
            <td class="right" colspan="2" style="border: 0; padding: 0; line-height: 1;">
                <div style="display: inline-block; min-width: 65px; text-align: right;">
                    {{ number_format($grandTotalGaji, 0, ',', '.') }}
                </div>
            </td>
        </tr>
        <tr style="border: 0;">
            <td colspan="2" style="border: 0; padding: 0; line-height: 1;">BIAYA ADM. PAYROLL</td>
            <td colspan="2" style="border: 0; padding: 0; line-height: 1; text-align: right;">
                <div style="display: inline-block; min-width: 65px; text-align: right;">
                    ({{ number_format($grandTotalPotongan, 0, ',', '.') }})
                    <div style="border-top: 1px solid #000; margin-top: 4px;"></div>
                </div>
            </td>
        </tr>
        <tr style="border: 0;">
            <td colspan="2" style="border: 0; padding: 0; line-height: 1;"></td>
            <td colspan="2" style="border: 0; padding: 0; line-height: 1; text-align: right;">
                <div style="display: inline-block; min-width: 65px; text-align: right;">
                    <strong>{{ number_format($grandTotalTerima, 0, ',', '.') }}</strong>
                    <div style="border-top: 1px solid #000; margin-top: 4px;"></div>
                </div>
            </td>
        </tr>
    </table>
    <table style="width: 93%; font-size: 12px; text-align: center; border: none; margin-top: 6px;">
        <tr>
            <td style="border: none; text-align: left;">Dibuat oleh,</td>
            <td style="border: none;"></td>
            <td style="border: none; text-align: center;">Diperiksa oleh,</td>
            <td style="border: none;"></td>
            <td style="border: none; text-align: center;">Disetujui oleh,</td>
        </tr>
        <tr>
            <td style="border: none; text-ali   gn: left; padding-top: 20px;"><strong>Agnes Ariyani</strong></td>
            <td style="border: none;"></td>
            <td style="border: none; text-align: center; padding-top: 20px;"><strong>Alb. Eko P</strong></td>
            <td style="border: none;"></td>
            <td style="border: none; text-align: center; padding-top: 20px;"><strong>Arif Hasan Ma'arif</strong></td>
        </tr>
    </table>



</body>
</html>
