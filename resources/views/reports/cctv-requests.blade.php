<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>CCTV Requests Summary Report</title>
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
            text-align: left;
            font-size: 9px;
        }
        table.data-table td {
            padding: 5px 8px;
            border-bottom: 1px solid #e0e0e0;
            font-size: 9px;
        }
        table.data-table tr:nth-child(even) {
            background-color: #F2F6FA;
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
        'title' => 'CCTV Requests Summary Report',
        'subtitle' => $subtitle,
    ])

    <table class="data-table">
        <thead>
            <tr>
                <th>Doc #</th>
                <th>Date</th>
                <th>Case Type</th>
                <th>Requesting Party</th>
                <th>Location</th>
                <th>Barangay</th>
                <th>Operator</th>
                <th>Result</th>
                <th>Status</th>
                <th>CSP #</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $record)
                <tr>
                    <td>{{ $record->doc_number }}</td>
                    <td>{{ $record->request_date?->format('m/d/Y') }}</td>
                    <td>{{ $record->case_type === 'Other' ? $record->case_type_other : $record->case_type }}</td>
                    <td>{{ $record->requesting_party }}</td>
                    <td>{{ $record->location }}</td>
                    <td>{{ $record->barangay?->name }}</td>
                    <td>{{ $record->operator?->name }}</td>
                    <td>{{ $record->result?->value }}</td>
                    <td>{{ $record->status?->value }}</td>
                    <td>{{ $record->csp_number }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" style="text-align: center; padding: 20px;">No records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @php
        $total = $records->count();
        $positive = $records->where('result', \App\Enums\CctvRequestResult::Positive)->count();
        $negative = $records->where('result', \App\Enums\CctvRequestResult::Negative)->count();
        $pending = $records->where('result', \App\Enums\CctvRequestResult::Pending)->count();
    @endphp

    <div class="totals-row">
        Total: {{ $total }} records | POSITIVE: {{ $positive }} | NEGATIVE: {{ $negative }} | PENDING: {{ $pending }}
    </div>

    @include('reports._footer', [
        'generatedBy' => $generatedBy,
        'generatedAt' => $generatedAt,
    ])
</body>
</html>
