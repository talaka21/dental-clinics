<table class="w-full text-sm">
    <thead>
        <tr>
            <th class="text-left p-2">Code</th>
            <th class="text-left p-2">Unit</th>
            <th class="text-left p-2">Limit</th>
            <th class="text-left p-2">Valid until</th>
            <th class="text-left p-2">Enabled</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $row)
            <tr>
                <td class="p-2">{{ $row->code }}</td>
                <td class="p-2">{{ $row->limit_unit }}</td>
                <td class="p-2">{{ $row->limit_value ?? 'Unlimited' }}</td>
                <td class="p-2">{{ $row->valid_until ?? '—' }}</td>
                <td class="p-2">{{ $row->enabled ? 'Yes' : 'No' }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="p-2">No features assigned.</td></tr>
        @endforelse
    </tbody>
</table>
