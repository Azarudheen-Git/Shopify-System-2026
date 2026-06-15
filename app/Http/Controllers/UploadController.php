<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Jobs\ProcessProductCsv;
use Illuminate\Http\JsonResponse;

class UploadController extends Controller
{
	
	public function index(){
		return view('upload_product');
	}
	
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $file = $request->file('file');
        
        $path = $file->store('csv');

        $uploadId = DB::table('uploads')->insertGetId([
            'file_name' => $file->getClientOriginalName(),
            'total_records' => 0, // Will be updated during processing
            'success_count' => 0,
            'failed_count' => 0,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        //  background execution queue job asynchronously
        ProcessProductCsv::dispatch($path, $uploadId);

        return response()->json([
            'success' => true,
            'message' => 'CSV uploaded successfully! Processing started.',
            'upload_id' => $uploadId
        ]);
    }
}
?>