<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manifest Peserta — {{ $trip->title }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            color: #1c1917;
            margin: 20px;
            font-size: 12px;
            line-height: 1.4;
        }
        .header {
            border-bottom: 2px solid #000;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .header h1 {
            font-size: 18px;
            margin: 0 0 4px 0;
            text-transform: uppercase;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 16px;
            font-size: 12px;
        }
        .meta-table td {
            padding: 3px 0;
            vertical-align: top;
        }
        .meta-label {
            width: 140px;
            font-weight: bold;
            color: #57534e;
        }
        table.manifest {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        table.manifest th, table.manifest td {
            border: 1px solid #78716c;
            padding: 8px 6px;
            text-align: left;
        }
        table.manifest th {
            background-color: #f5f5f4;
            font-size: 11px;
            text-transform: uppercase;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-mono { font-family: monospace; }
        .no-print {
            margin-bottom: 16px;
            padding: 10px;
            background: #e7e5e4;
            border-radius: 6px;
        }
        @media print {
            .no-print { display: none; }
            body { margin: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding: 6px 14px; font-weight: bold; background: #0d9488; color: white; border: none; border-radius: 4px; cursor: pointer;">
            🖨️ Cetak Dokumen Ini (Ctrl + P)
        </button>
        <span style="margin-left: 10px; font-size: 12px; color: #44403c;">Pastikan orientasi halaman Landscape atau Portrait sesuai kebutuhan.</span>
    </div>

    <div class="header">
        <h1>Manifest Peserta Perjalanan Open Trip</h1>
        <div style="font-size: 12px; color: #57534e;">Dokumen Resmi Penyelenggara &bull; Dicetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB</div>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Paket Trip</td>
            <td>: <strong>{{ $trip->title }}</strong></td>
            <td class="meta-label">Titik Kumpul</td>
            <td>: {{ $trip->meeting_point ?? '-' }} ({{ $trip->meeting_time ?? '-' }} WIB)</td>
        </tr>
        <tr>
            <td class="meta-label">Destinasi</td>
            <td>: {{ $trip->destination }}</td>
            <td class="meta-label">Tour Guide Resmi</td>
            <td>: <strong>{{ $trip->tourGuide->name ?? $trip->pic_name ?? '-' }}</strong> 
                @if($trip->tourGuide && $trip->tourGuide->license_number)
                    <br><span style="font-size: 10px; color: #57534e;">(Lisensi HPI: {{ $trip->tourGuide->license_number }})</span>
                @endif
                <span class="font-mono" style="font-size: 11px;">&bull; {{ $trip->tourGuide->phone ?? $trip->pic_phone ?? '-' }}</span>
            </td>
        </tr>
        <tr>
            <td class="meta-label">Jadwal Trip</td>
            <td>: {{ $trip->departure_date->format('d M Y') }} s/d {{ $trip->return_date->format('d M Y') }}</td>
            <td class="meta-label">Total Peserta Lunas</td>
            <td>: <strong>{{ $participants->sum('pax_count') }} orang</strong> (Kuota: {{ $trip->quota }})</td>
        </tr>
    </table>

    <table class="manifest">
        @if($trip->status === 'dibatalkan')
            <tr>
                <td colspan="7" style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 10px 14px; font-weight: bold; font-size: 12px;">
                    TRIP INI SUDAH DIBATALKAN — daftar peserta lunas tidak lagi dicetak. Peserta yang sudah membayar ditandai perlu refund di halaman pendaftaran trip.
                </td>
            </tr>
        @endif
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">No</th>
                <th style="width: 130px;">Kode Booking</th>
                <th>Nama Lengkap Peserta</th>
                <th style="width: 140px;">NIK (Manifest KTP)</th>
                <th style="width: 100px;">No. WhatsApp</th>
                <th>Kontak Darurat</th>
                <th class="text-center" style="width: 60px;">Paraf</th>
            </tr>
        </thead>
        <tbody>
            @php $rowNumber = 0; @endphp
            @forelse($participants as $registration)
                @foreach($registration->passengerList() as $passenger)
                    @php $rowNumber++; @endphp
                    <tr>
                        <td class="text-center">{{ $rowNumber }}</td>
                        <td class="font-mono">{{ $registration->registration_code }}</td>
                        <td><strong>{{ $passenger['name'] }}</strong>@if($passenger['is_lead']) <span style="font-size: 10px; color: #57534e;">(utama)</span>@endif</td>
                        <td class="font-mono">{{ $passenger['nik'] }}</td>
                        <td class="font-mono">{{ $passenger['phone'] }}</td>
                        <td>
                            @if($passenger['is_lead'])
                                {{ $registration->emergency_name }}<br>
                                <span class="font-mono" style="font-size: 10px; color: #57534e;">{{ $registration->emergency_phone }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td></td>
                    </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 20px;">Belum ada peserta berstatus lunas terdaftar untuk trip ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 40px; display: flex; justify-content: flex-end;">
        <div style="text-align: center; width: 200px;">
            <p>Penyelenggara / Tour Leader,</p>
            <div style="height: 60px;"></div>
            <p><strong>( {{ $trip->tourGuide->name ?? $trip->pic_name ?? '................................' }} )</strong></p>
            @if($trip->tourGuide && $trip->tourGuide->license_number)
                <p style="font-size: 10px; color: #57534e; margin: 2px 0 0 0;">No. {{ $trip->tourGuide->license_number }}</p>
            @endif
        </div>
    </div>
</body>
</html>
