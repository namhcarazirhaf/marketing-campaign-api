<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Template Biaya Tagihan Outsourcing</title>
    <style>
        table, th, td {
            border: 1px solid black;
            border-collapse: collapse;
        }
        table {
            width: 100%;
            margin-top: 20px;
        }
        th, td {
            padding: 8px;
            text-align: right;
        }
        th.description, td.description {
            text-align: left;
        }
    </style>
</head>
<body>
    <div style="text-align: center;">
        <h3>TAGIHAN BIAYA GAJI OUTSOURCING</h3>
        <h4>{{ strtoupper($dataHeader['nama_perusahaan']) }}</h4>
        <h4>PERIODE {{ strtoupper($dataHeader['bulan']) }} {{ $dataHeader['tahun'] }}</h4>
    </div>

    <table>
        <thead>
            <tr>
                <th>NO</th>
                <th class="description">DESCRIPTION</th>
                <th>BIAYA</th>
                <th>M. FEE 8%</th>
                <th>TOTAL</th>
            </tr>
        </thead>
        <tbody>
            @foreach($dataTagihan as $index => $item)
                @if(!in_array($item['componen_name'], ['TOTAL', 'PPN 11%', 'TOTALKWITANSI']))
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td class="description">{{ strtoupper($item['componen_name']) }}</td>
                        <td>{{ number_format($item['nilai'], 0, ',', '.') }}</td>
                        <td>{{ number_format($item['fee_8'], 0, ',', '.') }}</td>
                        <td>{{ number_format($item['total'], 0, ',', '.') }}</td>
                    </tr>
                @endif
            @endforeach
            <!-- TOTAL -->
            @php
                $total = collect($dataTagihan)->firstWhere('componen_name', 'TOTAL');
                $ppn = collect($dataTagihan)->firstWhere('componen_name', 'PPN 11%');
                $totalKwitansi = collect($dataTagihan)->firstWhere('componen_name', 'TOTALKWITANSI');
            @endphp
            <tr>
                <td colspan="2" class="description" style="text-align: center;"><strong>TOTAL</strong></td>
                <td><strong>{{ number_format($total['nilai'], 0, ',', '.') }}</strong></td>
                <td><strong>{{ number_format($total['fee_8'], 0, ',', '.') }}</strong></td>
                <td><strong>{{ number_format($total['total'], 0, ',', '.') }}</strong></td>
            </tr>
            <tr>
                <td colspan="2"class="description" style="text-align: center;"><strong>PPN 11%</strong></td>
                <td></td>
                <td><strong>{{ number_format($ppn['fee_8'], 0, ',', '.') }}</strong></td>
                <td><strong>{{ number_format($ppn['total'], 0, ',', '.') }}</strong></td>
            </tr>
            <tr>
                <td colspan="2"class="description" style="text-align: center;"><strong>TOTAL KWITANSI</strong></td>
                <td><strong>{{ number_format($totalKwitansi['nilai'], 0, ',', '.') }}</strong></td>
                <td><strong>{{ number_format($totalKwitansi['fee_8'], 0, ',', '.') }}</strong></td>
                <td><strong>{{ number_format($totalKwitansi['total'], 0, ',', '.') }}</strong></td>
            </tr>
        </tbody>
    </table>

    <br><br>
    <p><i>Note: U/ Biaya Gaji Outsourcing tidak dikenakan PPN 11% sesuai dengan Peraturan Menteri Keuangan Republik Indonesia No. 83/PMK.03/2012</i></p>

    <br><br>
    <p style="text-align:left;">Jakarta, {{ strtoupper($dataHeader['tanggal']) }} {{ $dataHeader['bulan'] }} {{ $dataHeader['tahun'] }}</p>
        <table style="width:100%; border: none;">
            <tr style="border: none;">
                <td style="text-align:left; border: none;">
                    <strong>PT KREASIBOGA PRIMATAMA</strong><br><br><br><br>
                    <u>Alb. Eko Prihandoko</u><br>
                    HRGA & Operation Manager
                </td>
                <td style="text-align:right; vertical-align: top; border: none;">
                    <strong>{{ strtoupper($dataHeader['nama_perusahaan']) }}</strong><br><br><br><br>
                </td>
            </tr>
        </table>
</body>
</html>
