<table width="100%" style="margin-bottom: 20px; border-bottom: 2px solid #1E3A5F; padding-bottom: 10px;">
    <tr>
        <td width="80" style="vertical-align: middle;">
            @if($logoBase64)
                <img src="{{ $logoBase64 }}" style="height: 60px; width: auto;" alt="City Logo">
            @endif
        </td>
        <td style="vertical-align: middle; text-align: center;">
            <div style="font-size: 10px; color: #999; margin-bottom: 2px;">City of Navotas - CCTV Division</div>
            <div style="font-size: 18px; font-weight: bold; color: #1E3A5F;">{{ $title }}</div>
            <div style="font-size: 11px; color: #666; margin-top: 2px;">{{ $subtitle }}</div>
        </td>
        <td width="80"></td>
    </tr>
</table>
