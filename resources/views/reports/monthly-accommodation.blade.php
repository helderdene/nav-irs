<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Monthly Accommodation Report</title>
    <style>
        @page {
            size: portrait;
            margin: 15mm;
        }
        body {
            font-family: sans-serif;
            font-size: 10px;
            color: #333;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        table.data-table th {
            background-color: #1E3A5F;
            color: #fff;
            font-weight: bold;
            padding: 6px 8px;
            text-align: left;
            font-size: 10px;
        }
        table.data-table td {
            padding: 6px 8px;
            border-bottom: 1px solid #e0e0e0;
            font-size: 10px;
        }
        table.data-table tr:nth-child(even) {
            background-color: #F2F6FA;
        }
        .totals-row-table {
            background-color: #E8EDF2;
            font-weight: bold;
        }
        .totals-row-table td {
            border-top: 2px solid #1E3A5F;
        }
        .totals-row {
            background-color: #E8EDF2;
            font-weight: bold;
            padding: 8px;
            margin-top: 10px;
            font-size: 10px;
        }
    </style>
</head>
<body>
    @include('reports._header', [
        'logoBase64' => $logoBase64,
        'title' => 'Monthly Accommodation Report',
        'subtitle' => $subtitle,
    ])

    <table class="data-table">
        <thead>
            <tr>
                <th>Module</th>
                <th style="text-align: right;">Total Records</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($moduleCounts as $key => $count)
                @if ($key !== 'total')
                    <tr>
                        <td>{{ $moduleLabels[$key] ?? $key }}</td>
                        <td style="text-align: right;">{{ $count }}</td>
                    </tr>
                @endif
            @endforeach
            <tr class="totals-row-table">
                <td>TOTAL</td>
                <td style="text-align: right;">{{ $moduleCounts['total'] }}</td>
            </tr>
        </tbody>
    </table>

    <div class="totals-row">
        Grand Total: {{ $moduleCounts['total'] }} records across all modules
    </div>

    @include('reports._footer', [
        'generatedBy' => $generatedBy,
        'generatedAt' => $generatedAt,
    ])
</body>
</html>
