@extends('layouts.main')

@section('content')
<style>
    body {
        background-color: #f6f8fa;
    }
    
    /* Modern SaaS Glossy Card Effect */
    .premium-upload-card {
        background: #ffffff;
        border: 1px solid rgba(0, 0, 0, 0.05);
        border-radius: 1.25rem !important;
        box-shadow: 0 10px 30px -5px rgba(0, 0, 0, 0.05), 0 4px 12px -2px rgba(0, 0, 0, 0.02) !important;
    }

    /* High-End Dropzone Wrapper */
    .dropzone-container {
        position: relative;
        border: 2px dashed #cbd5e1;
        background-color: #f8fafc;
        border-radius: 1rem !important;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    /* FontAwesome transformation hover effect */
    .dropzone-container .fa-cloud-arrow-up {
        transition: transform 0.25s ease;
    }
    .dropzone-container:hover .fa-cloud-arrow-up {
        transform: translateY(-4px);
    }

    /* Elegant Interactive State on Hover & DragOver */
    .dropzone-container.dragover, .dropzone-container:hover {
        border-color: #3b82f6;
        background-color: #eff6ff;
        box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
    }

    /* Keeps underlying native input active but hidden */
    .dropzone-input {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
        z-index: 10;
    }

    /* Sleek Pill Badges */
    .premium-badge {
        font-size: 0.75rem;
        letter-spacing: 0.02em;
        background-color: #f1f5f9 !important;
        color: #64748b !important;
        border: 1px solid #e2e8f0;
    }
</style>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">            
            
            <div class="card premium-upload-card border-0 p-2">
                <div class="card-body p-4 text-center">
                    
                    <h5 class="mb-1 fw-bold text-dark" style="letter-spacing: -0.02em;">Upload Documents</h5>
                    <p class="text-muted small mb-4">Upload files to update your data registry system</p>
                    
          		<div id="dropZone" class="dropzone-container py-5 px-3">
					<input type="file" id="fileInput" name="file" class="dropzone-input" accept=".csv, text/csv">
					
					<div class="mb-3 d-inline-flex align-items-center justify-content-center bg-primary-subtle rounded-circle text-primary" style="width: 64px; height: 64px;">
						<i class="fa-solid fa-file-csv fs-2 lh-1"></i> 
					</div>
					
					<p class="mb-1 fw-bold text-dark">Drag & drop your CSV file here</p>
					<p class="text-muted small mb-3">or <span class="text-primary fw-semibold text-decoration-none">browse local files</span></p>
					
					<span class="badge premium-badge px-3 py-2 rounded-pill text-danger border-danger-subtle bg-danger-subtle">
						<i class="fa-solid fa-circle-exclamation me-1"></i> Only CSV files allowed (Max 5MB)
					</span>
				</div>

				<div id="errorAlert" class="alert alert-danger mt-3 d-none rounded-3 small py-2" role="alert">
					<i class="fa-solid fa-triangle-exclamation me-2"></i> Invalid file type! Please drop a valid .csv spreadsheet.
				</div>

                    <div id="fileDetails" class="mt-4 p-3 bg-white rounded-3 border border-light shadow-sm d-none">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center overflow-hidden">
                                <div class="bg-success-subtle rounded-3 p-2 me-3 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                                    <i class="fa-solid fa-file-invoice text-success fs-4"></i>
                                </div>
                                <div class="text-start text-truncate">
                                    <p id="fileName" class="mb-0 fw-bold text-dark text-truncate small" style="max-width: 220px;">file_name.csv</p>
                                    <small id="fileSize" class="text-muted extra-small">0 KB</small>
                                </div>
                            </div>
                            <button type="button" id="removeFileBtn" class="btn btn-light btn-sm rounded-circle d-flex align-items-center justify-content-center p-0" style="width: 28px; height: 28px;" aria-label="Remove file">
                                <i class="fa-solid fa-xmark text-secondary"></i>
                            </button>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

<script>
    const dropZone = document.getElementById('dropZone');
	const fileInput = document.getElementById('fileInput');
	const fileDetails = document.getElementById('fileDetails');
	const errorAlert = document.getElementById('errorAlert');
	const fileName = document.getElementById('fileName');
	const fileSize = document.getElementById('fileSize');
	const removeFileBtn = document.getElementById('removeFileBtn');

	['dragenter', 'dragover'].forEach(eventName => {
		dropZone.addEventListener(eventName, () => dropZone.classList.add('dragover'), false);
	});

	['dragleave', 'drop'].forEach(eventName => {
		dropZone.addEventListener(eventName, () => dropZone.classList.remove('dragover'), false);
	});

	fileInput.addEventListener('change', function(e) {
		const file = e.target.files[0];
		if (file) {
			validateAndProcessFile(file);
		}
	});

	function validateAndProcessFile(file) {
		const MAX_SIZE_BYTES = 5 * 1024 * 1024; 
		const isCSV = file.name.toLowerCase().endsWith('.csv') || file.type === 'text/csv';

		if (!isCSV) {
			showError("Invalid file type! Please drop a valid .csv spreadsheet.");
			return;
		}

		if (file.size > MAX_SIZE_BYTES) {
			showError("File is too large! Maximum allowed size is 5MB.");
			return;
		}

		errorAlert.classList.add('d-none');
		fileName.textContent = file.name;
		const sizeInMB = file.size / (1024 * 1024);
		fileSize.textContent = sizeInMB >= 1 ? `${sizeInMB.toFixed(2)} MB` : `${(file.size / 1024).toFixed(2)} KB`;
		fileDetails.classList.remove('d-none');

		// Automatically trigger the upload process using Fetch API
		uploadFileToServer(file);
	}

	function uploadFileToServer(file) {
		const formData = new FormData();
		formData.append('file', file);

		// Dynamic Visual Uploading State UI
		dropZone.classList.add('opacity-50');
		dropZone.style.pointerEvents = 'none';

		fetch("{{ route('uploads.store') }}", {
			method: 'POST',
			headers: {
				'X-CSRF-TOKEN': '{{ csrf_token() }}' // Protect against cross-site requests
			},
			body: formData
		})
		.then(response => response.json())
		.then(data => {
			if(data.success) {
				// Success Feedback notification styling injection
				errorAlert.className = "alert alert-success mt-3 rounded-3 small py-2";
				errorAlert.innerHTML = `<i class="fa-solid fa-circle-check me-2"></i> ${data.message}`;
				errorAlert.classList.remove('d-none');
			} else {
				showError("Server rejected transaction upload request schemas.");
			}
		})
		.catch(() => showError("Network communications crash during document stream pipelines."))
		.finally(() => {
			fileInput.value = '';
			
			if (typeof fileDetails !== 'undefined' && fileDetails) {
				fileDetails.classList.add('d-none');
			}
		
			dropZone.classList.remove('opacity-50');
			dropZone.style.pointerEvents = 'auto';
		});
	}

	function showError(message) {
		fileInput.value = '';
		fileDetails.classList.add('d-none');
		errorAlert.innerHTML = `<i class="fa-solid fa-triangle-exclamation me-2"></i> ${message}`;
		errorAlert.classList.remove('d-none');
	}


	removeFileBtn.addEventListener('click', () => {
		fileInput.value = '';
		fileDetails.classList.add('d-none');
		errorAlert.classList.add('d-none');
	});

</script>
@endsection
