@extends('layouts.main')

@section('content')
<style>
    .premium-card { 
        background: #ffffff; 
        border: 1px solid rgba(0, 0, 0, 0.05); 
        border-radius: 1.25rem; 
        box-shadow: 0 10px 30px -5px rgba(0, 0, 0, 0.04); 
    }
    .status-badge { 
        font-size: 0.75rem; 
        font-weight: 700; 
        padding: 0.4em 0.8em; 
        letter-spacing: 0.03em; 
    }
    .metric-title { 
        font-size: 0.8rem; 
        text-transform: uppercase; 
        letter-spacing: 0.05em; 
        font-weight: 700; 
        color: #64748b; 
    }
    .metric-value { 
        font-size: 1.75rem; 
        font-weight: 800; 
        color: #1e293b; 
        line-height: 1; 
    }
    .table-premium th { 
        font-size: 0.75rem; 
        text-transform: uppercase; 
        letter-spacing: 0.05em; 
        color: #64748b; 
        padding: 1rem; 
    }
    .table-premium td { 
        padding: 1rem; 
        vertical-align: middle; 
        color: #334155; 
    }
</style>

<div class="container py-5">
    
    @php
        $recentFailures = DB::table('import_logs')->where('status', 'failed')->orderBy('created_at', 'desc')->take(3)->get();
    @endphp
    @if($recentFailures->isNotEmpty())
    <div class="alert alert-warning border-warning-subtle rounded-4 p-3 mb-4 shadow-sm" role="alert">
        <div class="d-flex align-items-start">
            <i class="fa-solid fa-triangle-exclamation text-warning fs-4 me-3 mt-1"></i>
            <div class="w-100">
                <h6 class="fw-bold text-dark mb-1">System Error Notification Center</h6>
                <p class="small text-muted mb-2">The background queue worker flagged critical API rejection errors during recent operations:</p>
                <ul class="mb-0 ps-3 small font-monospace text-danger">
                    @foreach($recentFailures as $fail)
                        <li class="mb-1">
                            <strong>SKU [{{ $fail->sku }}]:</strong> {{ Str::limit($fail->message, 120) }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
    @endif

    <div class="row g-4 mb-5">
        <div class="col-6 col-lg-3">
            <div class="card premium-card p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="metric-title d-block mb-2">Total Batches</span>
                        <span id="stat-batches" class="metric-value">{{ $imports->count() }}</span>
                    </div>
                    <div class="bg-primary-subtle text-primary rounded-3 p-3"><i class="fa-solid fa-folder-tree fs-4"></i></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card premium-card p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="metric-title d-block mb-2">Processed Rows</span>
                        <span id="stat-rows" class="metric-value">{{ $imports->sum('total_records') }}</span>
                    </div>
                    <div class="bg-info-subtle text-info rounded-3 p-3"><i class="fa-solid fa-database fs-4"></i></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card premium-card p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="metric-title d-block mb-2">Synced Products</span>
                        <span id="stat-success" class="metric-value text-success">{{ $imports->sum('success_count') }}</span>
                    </div>
                    <div class="bg-success-subtle text-success rounded-3 p-3"><i class="fa-solid fa-circle-check fs-4"></i></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card premium-card p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="metric-title d-block mb-2">Failed Operations</span>
                        <span id="stat-failed" class="metric-value text-danger">{{ $imports->sum('failed_count') }}</span>
                    </div>
                    <div class="bg-danger-subtle text-danger rounded-3 p-3"><i class="fa-solid fa-circle-xmark fs-4"></i></div>
                </div>
            </div>
        </div>
    </div>

    <h5 class="fw-bold text-dark mb-3" style="letter-spacing: -0.02em;">Historical Import Registries</h5>
    <div class="card premium-card border-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover table-premium align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Batch ID</th>
                        <th>File Identity Reference</th>
                        <th>Total Records</th>
                        <th>Successful Syncs</th>
                        <th>Failed Records</th>
                        <th>Status</th>
                        <th>Date Uploaded</th>
                        <th class="pe-4 text-end">Sync History Logs</th>
                    </tr>
                </thead>
                <tbody id="liveTableContainer" class="small">
                    @include('dashboard._table_rows', ['imports' => $imports])
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="logModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content rounded-4 shadow-lg border-0">
            <div class="modal-header border-bottom bg-light py-3">
                <h6 class="modal-title fw-bold text-dark" id="logModalLabel"><i class="fa-solid fa-terminal me-2 text-primary"></i>Row Telemetry Viewer</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped align-middle mb-0 small">
                        <thead class="table-dark text-white extra-small">
                            <tr>
                                <th class="ps-4">Product Variant SKU</th>
                                <th>Synchronization Status</th>
                                <th class="pe-4">Shopify API Feedback / Processing Log Trace</th>
                            </tr>
                        </thead>
                        <tbody id="modalLogRows">
                            <!-- Dynamic rows appended via JavaScript -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>


<script>

	const logModal = new bootstrap.Modal(document.getElementById('logModal'));
	const modalTitle = document.getElementById('logModalLabel');
	const modalLogRows = document.getElementById('modalLogRows');
	let pollInterval = null;

	function openLogModal(uploadId, fileName) {
		modalTitle.innerHTML = `<i class="fa-solid fa-code-merge me-2 text-primary"></i>Sync Logs: <span class="text-secondary font-monospace fw-normal">${fileName}</span>`;
		modalLogRows.innerHTML = `<tr><td colspan="3" class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2 text-primary"></i>Extracting log trail indices...</td></tr>`;
		
		logModal.show();

		 fetch("{{ url('/dashboard/logs') }}/" + uploadId)
			.then(res => {
				if (!res.ok) throw new Error("Network response error");
				return res.json();
			})
			.then(logs => {
				if (logs.length === 0) {
					modalLogRows.innerHTML = `<tr><td colspan="3" class="text-center py-4 text-muted">No individual line status generated for this batch.</td></tr>`;
					return;
				}
				
				modalLogRows.innerHTML = ''; // Clear loading row indicator
				
				logs.forEach(log => {
					let badge = '';
					if (log.status === 'success') {
						badge = 'bg-success-subtle text-success"><i class="fa-solid fa-circle-check me-1"></i>SUCCESSFUL';
					} else if (log.status === 'failed') {
						badge = 'bg-danger-subtle text-danger"><i class="fa-solid fa-circle-xmark me-1"></i>FAILED';
					} else if (log.status === 'processing') {
						badge = 'bg-primary-subtle text-primary"><i class="fa-solid fa-spinner fa-spin me-1"></i>PROCESSING';
					} else {
						badge = 'bg-warning-subtle text-warning"><i class="fa-solid fa-clock me-1"></i>PENDING';
					}

					modalLogRows.innerHTML += `
						<tr>
							<td class="ps-4 font-monospace fw-bold text-secondary">${log.sku ? log.sku : 'N/A'}</td>
							<td><span class="badge status-badge ${badge}</span></td>
							<td class="pe-4 text-wrap font-monospace ${log.status === 'failed' ? 'text-danger fw-semibold' : 'text-muted'}" style="font-size: 0.8rem;">${log.message ? log.message : 'Empty feedback message summary.'}</td>
						</tr>
					`;
				});
			})
			.catch(err => {
				console.error("Error loading audit logs:", err);
				modalLogRows.innerHTML = `<tr><td colspan="3" class="text-center py-4 text-danger"><i class="fa-solid fa-circle-exclamation me-2"></i>Failed to fetch backend data streams.</td></tr>`;
			});
	}

	function runDashboardLivePoller() {
		fetch("{{ url('/dashboard/api/stats') }}/")
			.then(res => {
				if (!res.ok) throw new Error("Polling network issue");
				return res.json();
			})
			.then(data => {
				document.getElementById('stat-batches').innerText = data.counts.total_batches;
				document.getElementById('stat-rows').innerText = data.counts.total_rows;
				document.getElementById('stat-success').innerText = data.counts.total_success;
				document.getElementById('stat-failed').innerText = data.counts.total_failed;
				
				document.getElementById('liveTableContainer').innerHTML = data.table_html;

				if (!data.is_busy && pollInterval) {
					clearInterval(pollInterval);
					pollInterval = null;
					console.log("Queue idle. Live updater suspended safely.");
				}
			})
			.catch(err => console.error("Telemetry sync error:", err));
	}

	function initDashboardPoller(shouldStart) {
		if (shouldStart) {
			console.log("Active worker streams running. Initializing live updater...");
			pollInterval = setInterval(runDashboardLivePoller, 3000);
		}
	}

    const hasActiveJobs = {{ $imports->whereIn('status', ['pending', 'processing'])->isNotEmpty() ? 'true' : 'false' }};
    initDashboardPoller(hasActiveJobs);
</script>


@endsection