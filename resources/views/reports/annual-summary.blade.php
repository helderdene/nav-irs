<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Annual Summary Report - {{ $year }}</title>
    <style>
        @page {
            size: landscape;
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
            text-align: center;
            font-size: 8px;
        }
        table.data-table td {
            padding: 5px 8px;
            border-bottom: 1px solid #e0e0e0;
            font-size: 9px;
            text-align: center;
        }
        table.data-table td:first-child {
            text-align: left;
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
        'title' => 'Annual Summary Report - ' . $year,
        'subtitle' => 'January - December ' . $year,
    ])

    <table class="data-table">
        <thead>
            <tr>
                <th>Month</th>
                <th>CCTV Requests</th>
                <th>Violations</th>
                <th>Apprehensions</th>
                <th>Accidents</th>
                <th>Waste Disposal</th>
                <th>Electrical</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($annualData as $row)
                <tr>
                    <td>{{ $row['month'] }}</td>
                    <td>{{ $row['cctvRequests'] }}</td>
                    <td>{{ $row['violations'] }}</td>
                    <td>{{ $row['apprehensions'] }}</td>
                    <td>{{ $row['accidents'] }}</td>
                    <td>{{ $row['wasteDisposals'] }}</td>
                    <td>{{ $row['electricalIncidents'] }}</td>
                    <td>{{ $row['total'] }}</td>
                </tr>
            @endforeach
            <tr class="totals-row-table">
                <td>TOTAL</td>
                <td>{{ $annualTotals['cctvRequests'] }}</td>
                <td>{{ $annualTotals['violations'] }}</td>
                <td>{{ $annualTotals['apprehensions'] }}</td>
                <td>{{ $annualTotals['accidents'] }}</td>
                <td>{{ $annualTotals['wasteDisposals'] }}</td>
                <td>{{ $annualTotals['electricalIncidents'] }}</td>
                <td>{{ $annualTotals['total'] }}</td>
            </tr>
        </tbody>
    </table>

    <div class="totals-row">
        Grand Total: {{ $annualTotals['total'] }} records for {{ $year }}
    </div>

    @include('reports._footer', [
        'generatedBy' => $generatedBy,
        'generatedAt' => $generatedAt,
    ])
</body>
</html>
