<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Exception;

class ProcessProductCsv implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected string $filePath;
    protected int $uploadId;

    public function __construct(string $filePath, int $uploadId)
    {
        $this->filePath = $filePath;
        $this->uploadId = $uploadId;
    }

    public function handle(): void
    {
        DB::table('uploads')->where('id', $this->uploadId)->update([
            'status' => 'processing',
            'updated_at' => now()
        ]);

        if (!Storage::exists($this->filePath)) {
            DB::table('uploads')->where('id', $this->uploadId)->update([
                'status' => 'failed',
                'updated_at' => now()
            ]);
            return;
        }

        $fullPath = Storage::path($this->filePath);
        $fileHandle = fopen($fullPath, 'r');
        
        $headers = fgetcsv($fileHandle);
        
        $totalRecords = 0; 
        $successCount = 0; 
        $failedCount = 0;

        $domain = env('SHOPIFY_SHOP_DOMAIN');
        $accessToken = env('SHOPIFY_ADMIN_ACCESS_TOKEN');
        $defaultCollectionId = env('DEFAULT_COLLECTION_ID');

        while (($row = fgetcsv($fileHandle)) !== false) {
            $totalRecords++;
            
            $data = array_combine($headers, $row);
           
            //  DYNAMICALLY EXTRACT DATA USING EXCEL HEADER NAMES
            $sku = $data['Variant SKU'] ?? 'UNKNOWN';
            $title = $data['Title'] ?? null;

            // Create initial pending log record to track progress
            $logId = DB::table('import_logs')->insertGetId([
                'upload_id' => $this->uploadId,
                'product_id' => null,
                'sku' => $sku,
                'status' => 'processing',
                'message' => 'Beginning REST check-and-sync pipeline...',
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // Validate that the row contains a title
            if (empty($title)) {
                $failedCount++;
                DB::table('import_logs')->where('id', $logId)->update([
                    'status' => 'failed',
                    'message' => 'Validation Error: Missing required product title column [Title].',
                    'updated_at' => now()
                ]);
                continue;
            }

            try {
                
				 // This looks inside your local MySQL table for the SKU in 0.001 seconds!
				$localProductRecord = DB::table('products')->where('sku', $sku)->first();
				
				$existingProductId = null;
				if ($localProductRecord && !empty($localProductRecord->shopify_product_id)) {
					// Match found in your local mirror table! Use the saved ID to update it
					$existingProductId = $localProductRecord->shopify_product_id;
				}


                // SHOPIFY REST API PAYLOAD
                $shopifyPayload = [
                    'product' => [
                        'title' => $title,
                        'body_html' => $data['Body HTML'] ?? '',
                        'vendor' => $data['Vendor'] ?? 'Excel Uploader',
                        'product_type' => $data['Product Type'] ?? '',
                        'tags' => $data['Tags'] ?? '',
						 'options' => [
							[
								'name' => 'Title',
								'values' => ['Default Title']
							]
						],
                        'variants' => [
                            [
                                'sku' => $sku,
                                'price' => $data['Variant Price'] ?? '0.00',
                                'compare_at_price' => $data['Variant Compare At Price'] ?? null,
                                'inventory_management' => 'shopify', 
                                'inventory_quantity' => isset($data['Variant Inventory Qty']) ? (int)$data['Variant Inventory Qty'] : 0,
                                'weight' => $data['Variant Weight'] ?? null,
                                'weight_unit' => $data['Variant Weight Unit'] ?? 'kg',
								'option1' => 'Default Title'
                            ]
                        ],
                        'images' => !empty($data['Image Src']) ? [['src' => $data['Image Src']]] : []
                    ]
                ];

                //  ROUTE INSERTS VS UPDATES 
                if ($existingProductId) {
                    $restUrl = "https://{$domain}/admin/api/2026-04/products/{$existingProductId}.json";
                    $response = Http::withHeaders([
                        'X-Shopify-Access-Token' => $accessToken,
                        'Content-Type' => 'application/json'
                    ])->put($restUrl, $shopifyPayload); // PUT triggers an Update

                    $logMessageContext = "Product SKU already existed. Successfully Updated Product details via REST API.";
                } else {
                    $restUrl = "https://{$domain}/admin/api/2026-04/products.json";
                    $response = Http::withHeaders([
                        'X-Shopify-Access-Token' => $accessToken,
                        'Content-Type' => 'application/json'
                    ])->post($restUrl, $shopifyPayload); // POST triggers a Creation

                    $logMessageContext = "New Product detected. Successfully Created Product via REST API.";
                }

                //  EVALUATE API OUTCOME & WRITE TO LOCAL DATABASE TABLES
                if ($response->successful()) {
                    $successCount++;
                    $shopifyId = $response->json('product.id');

                    // If collection_id isn't provided in the spreadsheet row, use the default client ID
                    $targetCollection = !empty($data['collection_id']) ? (int)$data['collection_id'] : $defaultCollectionId;

                    DB::table('products')->updateOrInsert(
                        ['sku' => $sku],
                        [
                            'upload_id' => $this->uploadId,
                            'shopify_product_id' => $shopifyId,
                            'handle' => $data['Handle'] ?? null,
                            'title' => $title,
                            'body_html' => $data['Body HTML'] ?? null,
                            'vendor' => $data['Vendor'] ?? null,
                            'product_type' => $data['Product Type'] ?? null,
                            'tags' => $data['Tags'] ?? null,
                            'price' => isset($data['Variant Price']) ? (float)$data['Variant Price'] : 0.00,
                            'compare_price' => isset($data['Variant Compare At Price']) ? (float)$data['Variant Compare At Price'] : null,
                            'inventory_qty' => isset($data['Variant Inventory Qty']) ? (int)$data['Variant Inventory Qty'] : 0,
                            'weight' => isset($data['Variant Weight']) ? (float)$data['Variant Weight'] : null,
                            'weight_unit' => $data['Variant Weight Unit'] ?? 'kg',
                            'image_src' => $data['Image Src'] ?? null,
                            'collection_id' => $targetCollection,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]
                    );

                    $localProduct = DB::table('products')->where('sku', $sku)->first();

                    // Update row log tracker to success
                    DB::table('import_logs')->where('id', $logId)->update([
                        'product_id' => $localProduct->id ?? null,
                        'status' => 'success',
                        'message' => $logMessageContext,
                        'updated_at' => now()
                    ]);
                } else {
                    $failedCount++;
                    DB::table('import_logs')->where('id', $logId)->update([
                        'status' => 'failed',
                        'message' => 'Shopify REST Error Response: ' . $response->body(),
                        'updated_at' => now()
                    ]);
                }

            } catch (Exception $e) {
                $failedCount++;
                DB::table('import_logs')->where('id', $logId)->update([
                    'status' => 'failed',
                    'message' => 'System exception: ' . $e->getMessage(),
                    'updated_at' => now()
                ]);
            }
        }
        
        fclose($fileHandle);

        DB::table('uploads')->where('id', $this->uploadId)->update([
            'total_records' => $totalRecords,
            'success_count' => $successCount,
            'failed_count' => $failedCount,
            'status' => 'completed',
            'updated_at' => now(),
        ]);

        // Delete the temporary file from local storage

		Storage::delete($this->filePath);
	}
}


?>
