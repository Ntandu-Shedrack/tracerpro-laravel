<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportAssetsRequest;
use App\Http\Requests\StoreAssetRequest;
use App\Http\Requests\UpdateAssetRequest;
use App\Http\Resources\AssetResource;
use App\Models\Asset;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class AssetController extends Controller
{
    /**
     * Display a listing of assets for the given project.
     */
    public function index(Request $request, Project $project): AnonymousResourceCollection
    {
        $this->authorize('viewAny', [Asset::class, $project]);

        $assets = $project->assets()
            ->with('category')
            ->when($request->query('search'), function ($query, string $search): void {
                $query->where('barcode', 'like', "%{$search}%");
            })
            ->when($request->query('category_id'), function ($query, string $categoryId): void {
                $query->where('category_id', $categoryId);
            })
            ->orderBy($request->query('sort', 'created_at'), $request->query('direction', 'desc'))
            ->get();

        return AssetResource::collection($assets);
    }

    /**
     * Store a newly created asset.
     */
    public function store(StoreAssetRequest $request, Project $project): JsonResponse
    {
        $this->authorize('create', [Asset::class, $project]);

        $asset = $project->assets()->create($request->validated());

        return (new AssetResource($asset->load('category')))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified asset.
     */
    public function show(Project $project, Asset $asset): AssetResource
    {
        $this->authorize('view', $asset);

        $asset->load('category');

        return new AssetResource($asset);
    }

    /**
     * Update the specified asset.
     */
    public function update(UpdateAssetRequest $request, Project $project, Asset $asset): AssetResource
    {
        $this->authorize('update', $asset);

        $asset->update($request->validated());

        return new AssetResource($asset->load('category'));
    }

    /**
     * Delete the specified asset.
     */
    public function destroy(Project $project, Asset $asset): JsonResponse
    {
        $this->authorize('delete', $asset);

        $asset->delete();

        return response()->json(null, 204);
    }

    /**
     * Bulk import assets from a CSV file or JSON array.
     */
    public function import(ImportAssetsRequest $request, Project $project): JsonResponse
    {
        $this->authorize('create', [Asset::class, $project]);

        $importedAssets = [];
        $errors = [];

        if ($request->has('assets')) {
            $categoryId = $request->input('category_id');
            if (! $categoryId) {
                return response()->json([
                    'message' => 'The import failed due to errors.',
                    'errors' => ['The category_id field is required when assets are provided.'],
                ], 422);
            }

            $category = $project->categories()->find($categoryId);
            if (! $category) {
                return response()->json([
                    'message' => 'The import failed due to errors.',
                    'errors' => ['The selected category was not found in this project.'],
                ], 422);
            }

            DB::transaction(function () use ($request, $project, $category, &$importedAssets): void {
                foreach ($request->input('assets') as $assetData) {
                    $asset = $project->assets()->create([
                        'barcode' => $assetData['barcode'],
                        'category_id' => $category->id,
                        'values' => $assetData['values'] ?? [],
                      ]);

                    $importedAssets[] = [
                        'id' => $asset->id,
                        'barcode' => $asset->barcode,
                        'category' => $category->name,
                    ];
                }
            });
        } else {
            $file = $request->file('file');
            $filePath = $file->getRealPath();

            DB::transaction(function () use ($filePath, $project, $request, &$importedAssets, &$errors): void {
                if (($handle = fopen($filePath, 'r')) !== false) {
                    $headers = fgetcsv($handle);
                    if ($headers === false) {
                        $errors[] = 'CSV file is empty or invalid.';
                        fclose($handle);

                        return;
                    }

                    // Normalize headers: lowercase, trimmed, special character stripped
                    $headers = array_map(function (string $h): string {
                        return strtolower(trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $h)));
                    }, $headers);

                    $rowNumber = 1;
                    while (($row = fgetcsv($handle)) !== false) {
                        $rowNumber++;
                        if (empty($row) || (count($row) === 1 && $row[0] === null)) {
                            continue;
                        }

                        $rowDict = array_combine($headers, array_pad($row, count($headers), ''));
                        $assetBarcode = trim($rowDict['barcode'] ?? '');

                        if ($assetBarcode === '') {
                            $errors[] = "Row {$rowNumber}: 'barcode' column is required and cannot be empty.";

                            continue;
                        }

                        $categoryName = trim($rowDict['category'] ?? '');
                        $category = null;

                        if ($categoryName === '') {
                            if ($request->has('category_id') && $request->input('category_id')) {
                                $category = $project->categories()->find($request->input('category_id'));
                            } else {
                                $errors[] = "Row {$rowNumber}: Category must be specified either as a column or via category_id parameter.";
                                continue;
                              }
                        } else {
                            $category = $project->categories()->where('name', $categoryName)->first();
                            if (! $category) {
                                $category = $project->categories()->create([
                                    'name' => $categoryName,
                                    'description' => 'Automatically created during bulk import.',
                                    'attributes' => [],
                                ]);
                            }
                        }

                        $dynamicValues = [];
                        $newAttributes = $category->attributes ?? [];
                        $attributesUpdated = false;

                        foreach ($rowDict as $key => $val) {
                            if (in_array($key, ['barcode', 'category'])) {
                                continue;
                            }
                            if ($key === '') {
                                continue;
                            }
                            $dynamicValues[$key] = $val;

                            if (! in_array($key, $newAttributes)) {
                                $newAttributes[] = $key;
                                $attributesUpdated = true;
                            }
                        }

                        if ($attributesUpdated) {
                            $category->update(['attributes' => $newAttributes]);
                        }

                        $asset = $project->assets()->create([
                            'barcode' => $assetBarcode,
                            'category_id' => $category->id,
                            'values' => $dynamicValues,
                        ]);

                        $importedAssets[] = [
                            'id' => $asset->id,
                            'barcode' => $asset->barcode,
                            'category' => $category->name,
                        ];
                    }
                    fclose($handle);
                } else {
                    $errors[] = 'Failed to open the uploaded file.';
                }
            });
        }

        if (! empty($errors) && empty($importedAssets)) {
            return response()->json([
                'message' => 'The import failed due to errors.',
                'errors' => $errors,
            ], 422);
        }

        return response()->json([
            'message' => 'Assets imported successfully.',
            'imported_count' => count($importedAssets),
            'assets' => $importedAssets,
            'errors' => $errors,
        ], 201);
    }
}
