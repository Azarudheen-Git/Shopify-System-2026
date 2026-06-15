@forelse($imports as $import)
    <tr id="batch-row-{{ $import->id }}">
        <td class="ps-4 fw-bold text-secondary">#{{ $import->id }}</td>
        <td class="fw-bold text-dark"><i class="fa-regular fa-file-excel text-success me-2"></i>{{ $import->file_name }}</td>
        <td class="fw-semibold">{{ $import->total_records }} rows</td>
        <td class="text-success fw-bold"><i class="fa-solid fa-square-plus me-1 small"></i>{{ $import->success_count }}</td>
        <td class="text-danger fw-bold"><i class="fa-solid fa-square-minus me-1 small"></i>{{ $import->failed_count }}</td>
        <td>
            @if($import->status === 'completed')
                <span class="badge status-badge bg-success-subtle text-success rounded-pill"><i class="fa-solid fa-check-double me-1"></i>SUCCESSFUL</span>
            @elseif($import->status === 'processing')
                <span class="badge status-badge bg-primary-subtle text-primary rounded-pill"><i class="fa-solid fa-spinner fa-spin me-1"></i>PROCESSING</span>
            @elseif($import->status === 'failed')
                <span class="badge status-badge bg-danger-subtle text-danger rounded-pill"><i class="fa-solid fa-circle-exclamation me-1"></i>FAILED</span>
            @else
                <span class="badge status-badge bg-warning-subtle text-warning rounded-pill"><i class="fa-solid fa-hourglass-start me-1"></i>PENDING</span>
            @endif
        </td>
        <td class="text-muted">{{ \Carbon\Carbon::parse($import->created_at)->format('d M Y, h:i A') }}</td>
        <td class="pe-4 text-end">
            <button class="btn btn-light btn-sm border rounded-3 px-3 fw-semibold shadow-sm" onclick="openLogModal({{ $import->id }}, '{{ $import->file_name }}')">
                <i class="fa-solid fa-magnifying-glass-chart text-primary me-1"></i> View Activity Log
            </button>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="8" class="text-center py-5 text-muted">
            <i class="fa-solid fa-receipt display-5 mb-3 d-block text-secondary opacity-50"></i> No historical file streaming registries found.
        </td>
    </tr>
@endforelse
