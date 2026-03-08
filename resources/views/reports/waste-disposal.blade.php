<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Waste Disposal Log</title>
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
        'title' => 'Waste Disposal Log',
        'subtitle' => $subtitle,
    ])

    <table class="data-table">
        <thead>
            <tr>
                <th>Doc #</th>
                <th>Date</th>
                <th>Location</th>
                <th>Barangay</th>
                <th>Action Taken</th>
                <th>CENRO Notes</th>
                <th>Cleanup Status</th>
                <th>Cleanup At</th>
                <th>Operator</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $record)
                <tr>
                    <td>{{ $record->doc_number }}</td>
                    <td>{{ $record->incident_date?->format('m/d/Y') }}</td>
                    <td>{{ $record->location }}</td>
                    <td>{{ $record->barangay?->name }}</td>
                    <td>{{ $record->action_taken }}</td>
                    <td>{{ $record->cenro_notes ?? '-' }}</td>
                    <td>{{ $record->cleanup_at ? 'Cleaned' : 'Pending' }}</td>
                    <td>{{ $record->cleanup_at?->format('m/d/Y H:i') ?? '-' }}</td>
                    <td>{{ $record->operator?->name }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align: center; padding: 20px;">No records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @php
        $total = $records->count();
        $cleaned = $records->whereNotNull('cleanup_at')->count();
        $pending = $records->whereNull('cleanup_at')->count();
    @endphp

    <div class="totals-row">
        Total: {{ $total }} | Cleaned: {{ $cleaned }} | Pending: {{ $pending }}
    </div>

    @include('reports._footer', [
        'generatedBy' => $generatedBy,
        'generatedAt' => $generatedAt,
    ])
</body>
</html>
