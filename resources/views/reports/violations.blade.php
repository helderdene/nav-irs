<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Violations Report</title>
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
            font-size: 8px;
        }
        table.data-table td {
            padding: 5px 8px;
            border-bottom: 1px solid #e0e0e0;
            font-size: 8px;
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
        'title' => 'Violations Report',
        'subtitle' => $subtitle,
    ])

    <table class="data-table">
        <thead>
            <tr>
                <th>Doc #</th>
                <th>Date</th>
                <th>Type</th>
                <th>Vehicle</th>
                <th>Plate #</th>
                <th>Location</th>
                <th>Barangay</th>
                <th>Enforcer</th>
                <th>OVR Status</th>
                <th>OVR #</th>
                <th>Action/Outcome</th>
                <th>Operator</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $record)
                <tr>
                    <td>{{ $record->doc_number }}</td>
                    <td>{{ $record->violation_date?->format('m/d/Y') }}</td>
                    <td>{{ $record->violation_type }}</td>
                    <td>{{ $record->vehicle_type }}</td>
                    <td>{{ $record->plate_number }}</td>
                    <td>{{ $record->location }}</td>
                    <td>{{ $record->barangay?->name }}</td>
                    <td>{{ $record->enforcer_name }}</td>
                    <td>{{ $record->has_ovr ? 'With OVR' : 'Without OVR' }}</td>
                    <td>{{ $record->has_ovr ? $record->ovr_number : '-' }}</td>
                    <td>{{ $record->action_taken ?? ($record->outcome?->value ?? '-') }}</td>
                    <td>{{ $record->operator?->name }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="12" style="text-align: center; padding: 20px;">No records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @php
        $total = $records->count();
        $withOvr = $records->where('has_ovr', true)->count();
        $withoutOvr = $records->where('has_ovr', false)->count();
    @endphp

    <div class="totals-row">
        Total: {{ $total }} | With OVR: {{ $withOvr }} | Without OVR: {{ $withoutOvr }}
    </div>

    @include('reports._footer', [
        'generatedBy' => $generatedBy,
        'generatedAt' => $generatedAt,
    ])
</body>
</html>
