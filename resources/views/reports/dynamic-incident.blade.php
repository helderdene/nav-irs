<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $incidentType->name }} Report</title>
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
        'title' => $incidentType->name . ' Report',
        'subtitle' => $subtitle,
    ])

    <table class="data-table">
        <thead>
            <tr>
                <th>Doc #</th>
                <th>Date</th>
                <th>Time</th>
                <th>Location</th>
                <th>Barangay</th>
                <th>Operator</th>
                <th>Notes</th>
                @foreach ($fields as $field)
                    <th>{{ $field['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $record)
                <tr>
                    <td>{{ $record->doc_number }}</td>
                    <td>{{ $record->date?->format('m/d/Y') }}</td>
                    <td>{{ $record->time }}</td>
                    <td>{{ $record->location }}</td>
                    <td>{{ $record->barangay?->name }}</td>
                    <td>{{ $record->operator?->name }}</td>
                    <td>{{ $record->notes }}</td>
                    @foreach ($fields as $field)
                        @php
                            $value = $record->custom_fields[$field['key']] ?? null;
                            if ($value === null || $value === '') {
                                $display = '';
                            } elseif ($field['type'] === 'checkbox') {
                                $display = $value ? 'Yes' : 'No';
                            } elseif ($field['type'] === 'date' && is_string($value)) {
                                $display = date('m/d/Y', strtotime($value));
                            } else {
                                $display = (string) $value;
                            }
                        @endphp
                        <td>{{ $display }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 7 + count($fields) }}" style="text-align: center; padding: 20px;">No records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="totals-row">
        Total: {{ $records->count() }} records
    </div>

    @include('reports._footer', [
        'generatedBy' => $generatedBy,
        'generatedAt' => $generatedAt,
    ])
</body>
</html>
