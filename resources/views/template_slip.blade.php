
<!DOCTYPE html>
  <html xmlns="http://www.w3.org/1999/xhtml">
      <head>
          <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
          <title>{{ strtoupper($data->first()->nik) }} {{ strtoupper($data->first()->slip_tahun) }}-{{ strtoupper($data->first()->slip_bulan) }}</title>
          <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
            <style>
                .table-striped > tbody > tr:nth-of-type(2n+1) {
                    background-color: #DDD !important;
                }

                .deals-info {
                    padding: 8px;
                    border-radius: 4px;
                    border: solid 1px #ecdb77;
                    background-color: #fffbcd;
                }

                .deals-info > span {
                    font-size: 10px;
                    color: rgba(0, 0, 0, .54);
                }

                @media print {
                    .hidden-print {
                        display: none !important;
                    }
                }

                .tab-icon {
                    width: 38px !important;
                    height: 35px !important;
                }

                body {
                    font-family: 'Open Sans', Tahoma, sans-serif;
                    margin: 0 auto;
                    -webkit-print-color-adjust: exact;
                    display: block;
                    width: 100vw;
                    text-align: center;
                }

            </style>
      </head>
      <body style="font-family: 'Open Sans', Tahoma, sans-serif; margin: 0; -webkit-print-color-adjust: exact; display: flex; justify-content: center; align-items: center; height: 100vh; text-align: center;">
            <table width="100%s">
                <tbody>
                    <tr style="margin-top: 8px; margin-bottom: 8px;">
                        <td style="padding:5px; padding-left: 10px; text-align: left; width: 240px;">
                            <img height="45" src="data:image/png;base64,{{ base64_encode(file_get_contents(base_path('public/image/logo-kbp.png'))) }}" alt="KreasiBoga Primatama">
                        <td style="padding:5px; padding-left: 5px; text-align: left; width: 120px;">
                        </td>
                        <td style="padding: 5px; padding-left: 10px; width: 270px;">
                            <strong>
                                <div style="text-align: center;">PRIVATE & CONFIDENTIAL</div>
                                <div style="text-align: center;">SLIP GAJI</div>
                            </strong>
                        </td>
                    </tr>                  
                </tbody>
            </table>
            <table width="100%" style="margin-top: 8px; font-size: 8px; border-bottom: 1px solid #F1F1F2; border-collapse: collapse;" class="table-striped">
                <tbody>
                    <tr>
                        <td style="padding:5px; padding-left: 10px; text-align: left; width: 50px;">NAMA</td>
                        <td style="padding:5px; padding-left: 10px; text-align: left; width: 20px;">:</td>
                        <td style="padding:5px; padding-left: 10px; text-align: left; width: 180px;">{{ strtoupper($data->first()->profile_name) }}</td>
                        <td style="padding:5px; padding-left: 10px; text-align: left; width: 50px;">UNIT</td>
                        <td style="padding:5px; padding-left: 10px; text-align: left; width: 20px;">:</td>
                        <td style="padding:5px; padding-left: 10px; text-align: left; width: 260px;">{{ strtoupper($data->first()->customer_name) }}</td>
                    </tr>
                </tbody>
                    <tbody>
                    <tr>
                        <td style="padding:5px; padding-left: 10px; text-align: left; width: 50px;">BAGIAN</td>
                        <td style="padding:5px; padding-left: 10px; text-align: left; width: 20px;">:</td>
                        <td style="padding:5px; padding-left: 10px; text-align: left; width: 180px;">{{ strtoupper($data->first()->departemen_name) }}</td>
                        <td style="padding:5px; padding-left: 10px; text-align: left; width: 50px;">LOKASI</td>
                        <td style="padding:5px; padding-left: 10px; text-align: left; width: 20px;">:</td>
                        <td style="padding:5px; padding-left: 10px; text-align: left; width: 260px;">{{ strtoupper($data->first()->customer_placement) }}</td>
                    </tr>
                </tbody>
                <tbody>
                    <tr>
                        <td style="padding:5px; padding-left: 10px; text-align: left; width: 50px;">NIK</td>
                        <td style="padding:5px; padding-left: 10px; text-align: left; width: 20px;">:</td>
                        <td style="padding:5px; padding-left: 10px; text-align: left; width: 180px;">{{ strtoupper($data->first()->nik) }}</td>
                        <td style="padding:5px; padding-left: 10px; text-align: left; width: 50px;">BULAN</td>
                        <td style="padding:5px; padding-left: 10px; text-align: left; width: 20px;">:</td>
                        <td style="padding:5px; padding-left: 10px; text-align: left; width: 260px;">{{ strtoupper($data->first()->slip_bulan) }} {{ strtoupper($data->first()->slip_tahun) }}</td>
                    </tr>
                </tbody>
            </table>
            <table width="100%" style="margin-top: 8px; font-size: 8px; border: 1px solid #000; border-collapse: collapse;">
                <tbody>
                    <tr>
                        <td colspan="6">
                            <div style="width: 100%;">
                                <!-- Tabel Kiri (Pendapatan) -->
                                    <table style="width: 48%; float: left; border-collapse: collapse;">
                                        <tr>
                                            <td style="padding:5px; padding-left: 10px; text-align: left;"><b>PERINCIAN GAJI</b></td>
                                            <td style="padding:5px; text-align: left;"></td>
                                            <td style="padding:5px; text-align: right;">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding:5px; padding-left: 10px; text-align: left;"><b>PENDAPATAN</b></td>
                                            <td style="padding:5px; text-align: left;"></td>
                                            <td style="padding:5px; text-align: right;">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding:5px; padding-left: 10px; text-align: left;">GAJI POKOK</td>
                                            <td style="padding:5px; text-align: left;">: RP</td>
                                            <td style="padding:5px; text-align: right;">
                                                {{ strtoupper($data->where('componen_tipe', 'gaji')->first()->slip_nilai) }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding:5px; padding-left: 10px; text-align: left;">LEMBUR</td>
                                            <td style="padding:5px; text-align: left;">: RP</td>
                                            <td style="padding:5px; text-align: right;">
                                                {{ strtoupper($data->where('componen_tipe', 'lembur')->first()->slip_nilai) }}
                                            </td>
                                            <td style="padding:5px; text-align: right;">
                                                ({{ strtoupper($data->where('componen_tipe', 'jam_lembur')->first()->slip_nilai) }} jam)
                                            </td>
                                        </tr>
                                        @foreach($data->where('componen_tipe', 'pendapatan')->sortByDesc('slip_nilai') as $item)
                                        <tr>
                                            <td style="padding:5px; padding-left: 10px; text-align: left;">
                                                {{ strtoupper($item->componen_name) }}
                                            </td>
                                            <td style="padding:5px; text-align: left;">: RP</td>
                                            <td style="padding:5px; text-align: right;">
                                                {{ strtoupper($item->slip_nilai) }}
                                            </td>
                                        </tr>
                                        
                                        @endforeach
                                        <tr>
                                            <td style="padding:5px; padding-left: 10px; text-align: left;">BPJS TK PERUSAHAAN {{ $data->first()->bpjsTKP }}%</td>
                                            <td style="padding:5px; text-align: left;">: RP</td>
                                            <td style="padding:5px; text-align: right;">
                                                {{ strtoupper($data->where('componen_tipe', 'bpjstk_perusahaan')->first()->slip_nilai) }}
                                            </td>
                                            
                                        </tr>
                                        <tr>
                                            <td style="padding:5px; padding-left: 10px; text-align: left;">BPJS KESEHATAN PERUSAHAAN {{ $data->first()->bpjsk_persen }}%</td>
                                            <td style="padding:5px; text-align: left;">: RP</td>
                                            <td style="padding:5px; text-align: right;">
                                                {{ strtoupper($data->where('componen_tipe', 'bpjskes_perusahaan')->first()->slip_nilai) }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding:5px; padding-left: 10px; text-align: left;">BPJS PENSIUN PERUSAHAAN {{ $data->first()->bpjsp_persen }}%</td>
                                            <td style="padding:5px; text-align: left;">: RP</td>
                                            <td style="padding:5px; text-align: right;">
                                                {{ strtoupper($data->where('componen_tipe', 'bpjspen_perusahaan')->first()->slip_nilai) }}
                                            </td>
                                            
                                        </tr>
                                    </table>

                                <!-- Tabel Kanan (Potongan) -->
                                    <table style="width: 48%; float: right; border-collapse: collapse;">
                                        <tr>
                                            <td style="padding:5px; padding-left: 10px; text-align: left; visibility: hidden;"><b>PERINCIAN GAJI</b></td>
                                            <td style="padding:5px; text-align: left;"></td>
                                            <td style="padding:5px; text-align: right;">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding:5px; padding-left: 10px; text-align: left;"><b>POTONGAN</b></td>
                                            <td style="padding:5px; text-align: left;"></td>
                                            <td style="padding:5px; text-align: right;">
                                            </td>
                                        </tr>
                                        @foreach($data->where('componen_tipe', 'potongan') as $item)
                                        <tr>
                                            <td style="padding:5px; padding-left: 10px; text-align: left;">
                                                {{ strtoupper($item->componen_name) }}
                                            </td>
                                            <td style="padding:5px; text-align: left;">: RP</td>
                                            <td style="padding:5px; text-align: right;">
                                                {{ strtoupper($item->slip_nilai) }}
                                            </td>
                                        </tr>
                                        @endforeach
                                        <tr>
                                            <td style="padding:5px; padding-left: 10px; text-align: left;">POTONGAN PPH 21</td>
                                            <td style="padding:5px; text-align: left;">: RP</td>
                                            <td style="padding:5px; text-align: right;">
                                                {{ strtoupper($data->where('componen_tipe', 'potongan_pph')->first()->slip_nilai) }}
                                            </td>
                                            
                                        </tr>
                                        <tr>
                                            <td style="padding:5px; padding-left: 10px; text-align: left;">BPJS TK KARYAWAN {{ $data->first()->bpjst_persen_karyawan }}%</td>
                                            <td style="padding:5px; text-align: left;">: RP</td>
                                            <td style="padding:5px; text-align: right;">
                                                {{ strtoupper($data->where('componen_tipe', 'bpjstk_karyawan')->first()->slip_nilai) }}
                                            </td>
                                            
                                        </tr>
                                        <tr>
                                            <td style="padding:5px; padding-left: 10px; text-align: left;">BPJS KESEHATAN KARYAWAN {{ $data->first()->bpjsk_persen_karyawan }}%</td>
                                            <td style="padding:5px; text-align: left;">: RP</td>
                                            <td style="padding:5px; text-align: right;">
                                                {{ strtoupper($data->where('componen_tipe', 'bpjskes_karyawan')->first()->slip_nilai) }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding:5px; padding-left: 10px; text-align: left;">BPJS PENSIUN KARYAWAN {{ $data->first()->bpjsp_persen_karyawan }}%</td>
                                            <td style="padding:5px; text-align: left;">: RP</td>
                                            <td style="padding:5px; text-align: right;">
                                                {{ strtoupper($data->where('componen_tipe', 'bpjspen_karyawan')->first()->slip_nilai) }}
                                            </td>
                                            
                                        </tr><tr>
                                            <td style="padding:5px; padding-left: 10px; text-align: left;">BPJS TK PERUSAHAAN {{ $data->first()->bpjsTKP }}%</td>
                                            <td style="padding:5px; text-align: left;">: RP</td>
                                            <td style="padding:5px; text-align: right;">
                                                {{ strtoupper($data->where('componen_tipe', 'bpjstk_perusahaan')->first()->slip_nilai) }}
                                            </td>
                                            
                                        </tr>
                                        <tr>
                                            <td style="padding:5px; padding-left: 10px; text-align: left;">BPJS KESEHATAN PERUSAHAAN {{ $data->first()->bpjsk_persen }}%</td>
                                            <td style="padding:5px; text-align: left;">: RP</td>
                                            <td style="padding:5px; text-align: right;">
                                                {{ strtoupper($data->where('componen_tipe', 'bpjskes_perusahaan')->first()->slip_nilai) }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding:5px; padding-left: 10px; text-align: left;">BPJS PENSIUN PERUSAHAAN {{ $data->first()->bpjsp_persen }}%</td>
                                            <td style="padding:5px; text-align: left;">: RP</td>
                                            <td style="padding:5px; text-align: right;">
                                                {{ strtoupper($data->where('componen_tipe', 'bpjspen_perusahaan')->first()->slip_nilai) }}
                                            </td>
                                            
                                        </tr>
                                    </table>
                            <!-- Clear float agar total tidak naik ke atas -->
                                <div style="clear: both;"></div>
                            </div>
                        </td>
                    </tr>
                    <!-- Total -->
                    <tr>
                        <td colspan="6">
                            <div style="width: 100%;">
                                <!-- Tabel Total Pendapatan -->
                                <table style="width: 48%; float: left; border-collapse: collapse;">
                                    <tr>
                                        <td style="padding:5px; text-align: right;"><b>TOTAL PENDAPATAN</b></td>
                                        <td style="padding:5px; text-align: right;"><b>RP</b></td>
                                        <td style="padding:5px; text-align: right;">
                                            <b>{{ strtoupper($data->where('componen_tipe', 'total_pendapatan')->first()->slip_nilai) }}</b>
                                        </td>
                                    </tr>
                                </table>
                                <!-- Tabel Total Potongan -->
                                <table style="width: 48%; float: right; border-collapse: collapse;">
                                    <tr>
                                        <td style="padding:5px; text-align: right;"><b>TOTAL POTONGAN</b></td>
                                        <td style="padding:5px; text-align: right;"><b>RP</b></td>
                                        <td style="padding:5px; text-align: right;">
                                            <b>{{ strtoupper($data->where('componen_tipe', 'total_potongan')->first()->slip_nilai) }}</b>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding:5px; text-align: right;"><b>TOTAL GAJI</b></td>
                                        <td style="padding:5px; text-align: right;"><b>RP</b></td>
                                        <td style="padding:5px; text-align: right;">
                                            <b>{{ strtoupper($data->where('componen_tipe', 'total_gaji')->first()->slip_nilai) }}</b>
                                        </td>
                                    </tr>
                                </table>
                                <!-- Clear float agar tidak ada overlap -->
                                <div style="clear: both;"></div>
                            </div>
                        </td>
                    </tr>

                </tbody>
            </table><table style="margin-top: 10px; margin-bottom: 20px; margin-left: 20px; font-size: 8px; color: #777777;">
        <script type="text/javascript" nonce="IT6kHCsJ0a481Cv/PbaiRw==">
        document.addEventListener('DOMContentLoaded', function () {
          document.getElementById('download-slip').addEventListener('click', function() { window.print() });
        });
        </script>
      <script type="text/javascript" nonce="d65153593c6b2c570009c2fb2802ff06" src="/USw6Xi/AvnY/Ue/Ukn9/poOFifgn/JJfOrkJJNmDmQO/RDU6OHkC/HSJ5VF0M/KR4"></script></body>
  </html>