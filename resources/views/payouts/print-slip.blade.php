<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Slip Upah Mingguan — {{ $summary['period_label'] }}</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px;
            background: #f4f4f3;
            color: #111111;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
        }

        .toolbar {
            max-width: 900px;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 16px;
            background: #ffffff;
            border: 1px solid #e5e5e4;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .toolbar-title {
            font-weight: 700;
            font-size: 14px;
            color: #1c1917;
        }

        .toolbar-subtitle {
            font-size: 12px;
            color: #57534e;
            margin-top: 2px;
        }

        .toolbar-actions {
            display: flex;
            gap: 8px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid #d6d3d1;
            background: #ffffff;
            color: #1c1917;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-primary {
            background: #7f1d1d;
            border-color: #7f1d1d;
            color: #ffffff;
        }

        .slips-container {
            max-width: 900px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .slip-card {
            background: #ffffff;
            padding: 16px;
            border-radius: 6px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.06);
            break-inside: avoid;
            page-break-inside: avoid;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        table.slip-table {
            width: 100%;
            min-width: 680px;
            border-collapse: collapse;
            table-layout: fixed;
        }

        @media (max-width: 640px) {
            body {
                padding: 12px;
            }

            .toolbar {
                flex-direction: column;
                align-items: stretch;
            }

            .toolbar-actions {
                justify-content: stretch;
            }

            .toolbar-actions .btn {
                flex: 1;
                justify-content: center;
            }
        }

        table.slip-table th,
        table.slip-table td {
            border: 1.5px solid #111111;
            padding: 6px 8px;
            vertical-align: middle;
        }

        .slip-header-row th {
            text-align: center;
            font-weight: 700;
            font-size: 14px;
            letter-spacing: 0.02em;
            text-transform: uppercase;
            padding: 7px 10px;
        }

        .meta-label {
            text-align: right;
            font-weight: 700;
            text-transform: uppercase;
            padding-right: 10px;
        }

        .meta-value {
            text-align: left;
            font-weight: 700;
            text-transform: uppercase;
            padding-left: 10px;
        }

        .day-header th {
            text-align: center;
            font-weight: 700;
            font-size: 12px;
            text-transform: uppercase;
            padding: 6px 4px;
        }

        .num-cell {
            text-align: right;
            font-variant-numeric: tabular-nums;
            font-size: 13px;
        }

        .total-cell {
            text-align: right;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            font-size: 13px;
        }

        .rp-cell {
            text-align: right;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            font-size: 13px;
            white-space: nowrap;
        }

        .product-sublabel {
            font-size: 11px;
            font-weight: 700;
            text-align: left;
            background: #fafaf9;
        }

        .grand-total-row td {
            font-weight: 700;
            background: #f5f5f4;
        }

        .empty-state {
            max-width: 900px;
            margin: 40px auto;
            padding: 36px;
            text-align: center;
            background: #ffffff;
            border: 1px solid #e5e5e4;
            border-radius: 12px;
            color: #57534e;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }

            .toolbar {
                display: none !important;
            }

            .slips-container {
                max-width: 100%;
                gap: 14px;
            }

            .slip-card {
                padding: 0;
                box-shadow: none;
                border-radius: 0;
                overflow: visible;
            }

            table.slip-table {
                min-width: 0;
            }

            @page {
                size: A4 portrait;
                margin: 10mm;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <div class="toolbar-title">Slip Upah Mingguan ({{ count($summary['employees']) }} Karyawan)</div>
            <div class="toolbar-subtitle">Periode Sabtu–Jumat: {{ $summary['period_label'] }}</div>
        </div>
        <div class="toolbar-actions">
            <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
            <button type="button" class="btn" onclick="window.close()">Tutup</button>
        </div>
    </div>

    @if ($summary['employees'] === [])
        <div class="empty-state">
            Tidak ada data slip upah untuk periode <strong>{{ $summary['period_label'] }}</strong> dengan filter yang dipilih.
        </div>
    @else
        <div class="slips-container">
            @foreach ($summary['employees'] as $employee)
                @php
                    $lines = $employee['lines'];
                    $hasMultipleProducts = count($lines) > 1;
                    $unitHeader = $employee['unit_header'];
                @endphp

                <div class="slip-card">
                    <table class="slip-table">
                        <colgroup>
                            <col style="width: 9.5%;">
                            <col style="width: 9.5%;">
                            <col style="width: 9.5%;">
                            <col style="width: 9.5%;">
                            <col style="width: 9.5%;">
                            <col style="width: 9.5%;">
                            <col style="width: 9.5%;">
                            <col style="width: 13.5%;">
                            <col style="width: 20%;">
                        </colgroup>
                        <thead>
                            <tr class="slip-header-row">
                                <th colspan="9">
                                    START TANGGAL BULAN TAHUN ({{ $summary['period_label'] }})
                                </th>
                            </tr>
                            <tr>
                                <td colspan="2" class="meta-label">NAMA</td>
                                <td colspan="7" class="meta-value">: {{ strtoupper($employee['employee_name']) }}</td>
                            </tr>
                            <tr>
                                <td colspan="2" class="meta-label">NO MEJA</td>
                                <td colspan="7" class="meta-value">: {{ strtoupper($employee['station_name']) }}</td>
                            </tr>
                            <tr class="day-header">
                                @foreach ($summary['days'] as $day)
                                    <th>{{ $day['label'] }}</th>
                                @endforeach
                                <th>{{ $unitHeader }}</th>
                                <th>RP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (! $hasMultipleProducts)
                                @php($line = $lines[0])
                                <tr>
                                    @foreach ($line['daily'] as $dayOffset => $qty)
                                        <td class="num-cell">
                                            @if ($dayOffset === 1 && $qty === 0)
                                                &nbsp;
                                            @else
                                                {{ number_format($qty, 0, ',', '.') }}
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="total-cell">{{ number_format($line['total_qty'], 0, ',', '.') }}</td>
                                    <td class="rp-cell">{{ $payoutService->formatRupiah($line['total_amount'], true) }}</td>
                                </tr>
                            @else
                                @foreach ($lines as $line)
                                    <tr>
                                        <td colspan="9" class="product-sublabel">
                                            {{ strtoupper($line['source_type']) }} — {{ strtoupper($line['product_name']) }}
                                            ({{ $payoutService->formatRupiah($line['rate']) }} / {{ $line['unit'] }})
                                        </td>
                                    </tr>
                                    <tr>
                                        @foreach ($line['daily'] as $dayOffset => $qty)
                                            <td class="num-cell">
                                                @if ($dayOffset === 1 && $qty === 0)
                                                    &nbsp;
                                                @else
                                                    {{ number_format($qty, 0, ',', '.') }}
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="total-cell">
                                            {{ number_format($line['total_qty'], 0, ',', '.') }} {{ $line['unit'] }}
                                        </td>
                                        <td class="rp-cell">{{ $payoutService->formatRupiah($line['total_amount'], true) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="grand-total-row">
                                    <td colspan="8" style="text-align: right;">TOTAL RP</td>
                                    <td class="rp-cell">{{ $payoutService->formatRupiah($employee['total_amount'], true) }}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
    @endif
</body>
</html>
