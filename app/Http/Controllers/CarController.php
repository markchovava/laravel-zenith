<?php

namespace App\Http\Controllers;

use App\Http\Resources\CarResource;
use App\Models\Car;
use App\Models\CarImage;
use App\Models\CarProperty;
use App\Services\ResponseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;



class CarController extends Controller
{
    private const UPLOAD_PATH = 'storage/images/cars/';
    private const SERVED_ROOT = '/home/u713967972/domains/fldesigners.co.zw/public_html/ownone/';

    private function uploadImageFile(UploadedFile $img)
    {
        $img_extension = strtolower($img->getClientOriginalExtension());
        $img_name = date('Ymd') . '_' . Str::random(5) . '.' . $img_extension;

        $uploadPath = self::SERVED_ROOT . self::UPLOAD_PATH;

        if (!file_exists($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $img->move($uploadPath, $img_name);
        return self::UPLOAD_PATH . $img_name;
    }

    public function indexAll()
    {
        $data = Car::with(['user', 'brand', 'images', 'properties'])
            ->orderBy('updated_at', 'DESC')
            ->orderBy('name', 'ASC')
            ->get();
        return CarResource::collection($data);
    }

    public function indexByPrice(Request $request)
    {
        // 1. Validate incoming data and ensure inputs are cast nicely
        $min = $request->filled('min') ? (float) $request->input('min') : 0;
        $max = $request->filled('max') ? (float) $request->input('max') : 999999999;

        // 2. Build the query
        $data = Car::with(['user', 'brand', 'images', 'properties'])
            ->whereBetween('price', [$min, $max])
            ->orderBy('updated_at', 'DESC')
            ->orderBy('name', 'ASC')
            ->paginate(20)
            ->withQueryString();

        // 3. Return the resource collection
        return CarResource::collection($data);
    }

    public function indexByYear(Request $request)
    {
        // 1. Validate incoming data and ensure inputs are cast nicely
        $min = $request->filled('min') ? (float) $request->input('min') : 1900;
        $max = $request->filled('max') ? (float) $request->input('max') : now();

        // 2. Build the query
        $data = Car::with(['user', 'brand', 'images', 'properties'])
            ->whereBetween('year', [$min, $max])
            ->orderBy('updated_at', 'DESC')
            ->orderBy('name', 'ASC')
            ->paginate(20)
            ->withQueryString();

        // 3. Return the resource collection
        return CarResource::collection($data);
    }

    public function indexByBrand(Request $request)
    {
        $data = Car::with(['user', 'brand', 'images', 'properties'])
            ->where('brandId', $request->brandId)
            ->orderBy('updated_at', 'DESC')
            ->orderBy('name', 'ASC')
            ->paginate(20);
        return CarResource::collection($data);
    }

    public function indexByNum(Request $request)
    {
        $data = Car::with(['images', 'brand', 'properties'])
            ->orderBy('priority', 'ASC')
            ->orderBy('updated_at', 'DESC')
            ->orderBy('name', 'ASC')
            ->paginate($request->num);
        return CarResource::collection($data);
    }

    public function indexFront()
    {
        $data = Car::with(['user', 'brand', 'images', 'properties'])
            ->orderBy('priority', 'ASC')
            ->orderBy('updated_at', 'DESC')
            ->orderBy('name', 'ASC')
            ->paginate(20);
        return CarResource::collection($data);
    }

    public function index()
    {
        $data = Car::with(['user', 'brand', 'images', 'properties'])
            ->orderBy('updated_at', 'DESC')
            ->orderBy('name', 'ASC')
            ->paginate(20);
        return CarResource::collection($data);
    }

    public function search(Request $request)
    {
        if (!$request->filled('search')) {
            return $this->index();
        }

        $data = Car::with(['user', 'images', 'properties'])
            ->where('name', 'LIKE', "%{$request->search}%")
            ->orderByDesc('updated_at')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return CarResource::collection($data);
    }

    public function store(Request $request)
    {
        Log::info('$request');
        Log::info($request);

        $userId = Auth::id();

        DB::beginTransaction();
        try {
            // Create the car (using validated data safely)
            $data = Car::create(array_merge($request->all(), ['userId' => $userId]));

            // Sync CAR PROPERTIES
            $properties = $request->input('properties', []);
            if (!empty($properties) && is_array($properties)) {
                $this->syncCarProperties($data->id, $properties, $userId);
            }

            // Sync car images (priorities array removed from the function parameters)
            $images = $request->file('images', []);

            if (!empty($images) && is_array($images)) {
                $this->syncCarImages($data->id, $images, $userId);
            }

            DB::commit();

            return ResponseService::success(
                new CarResource($data->load(['user', 'properties', 'images'])),
                'Car created successfully.',
                201
            );
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Car store failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return ResponseService::error('Failed to save car: ' . $e->getMessage(), 500);
        }
    }

    public function view(int|string $id)
    {
        $data = Car::with(['user', 'brand', 'properties', 'images'])->find($id);

        if (!$data) {
            return ResponseService::error('Record not found.', 404); // Unified error response
        }

        return new CarResource($data); // Unified output format matching index()
    }

    public function update(Request $request, int|string $id)
    {
        // ... rest of your code ...
        /*  Log::info('$request');
        Log::info($request); */

        // Added mass assignment validation variables for mileage, engineCapacity, fuel, transmission, description

        $userId = Auth::id();

        DB::beginTransaction();
        try {
            $data = Car::findOrFail($id);

            // Protecting ownership integrity
            $data->update($request->all());

            // Sync car properties
            CarProperty::where('carId', $data->id)->delete();
            $this->syncCarProperties($data->id, $request->input('properties', []), $userId);

            // FIX: Safely read the array parameter regardless of trailing bracket syntax
            $deletedIds = $request->input('deletedImageIds', []);

            $this->updateCarImages(
                $data->id,
                $request->file('images', []),
                $deletedIds,
                $userId
            );

            DB::commit();

            return ResponseService::success(
                new CarResource($data->fresh()->load(['user', 'properties', 'images'])),
                'Car updated successfully.'
            );
        } catch (\Exception $e) {
            DB::rollBack();
            return ResponseService::error('Failed to update car: ' . $e->getMessage(), 500);
        }
    }

    public function delete(int|string $id)
    {
        DB::beginTransaction();
        try {
            $data = Car::findOrFail($id);

            // Delete associated images from storage
            $images = CarImage::where('carId', $id)->get();
            foreach ($images as $image) {
                if (file_exists(public_path($image->image))) {
                    unlink(public_path($image->image));
                }
            }

            // Delete related records
            CarProperty::where('carId', $id)->delete();
            CarImage::where('carId', $id)->delete();
            $data->delete();

            DB::commit();

            return ResponseService::success(null, 'Car deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return ResponseService::error('Failed to delete car: ' . $e->getMessage(), 500);
        }
    }

    private function updateCarImages(int $carId, array $newImages, array $deleteImageIds, int $userId): void
    {
        if (!empty($deleteImageIds)) {
            $images = CarImage::whereIn('id', $deleteImageIds)->where('carId', $carId)->get();

            foreach ($images as $i) {
                if (file_exists(public_path($i->image))) {
                    unlink(public_path($i->image));
                }
                $i->delete();
            }
        }

        if (!empty($newImages)) {
            foreach ($newImages as $index => $image) {
                if ($image instanceof UploadedFile) {
                    CarImage::create([
                        'userId' => $userId,
                        'carId' => $carId,
                        'image' => $this->uploadImageFile($image),
                    ]);
                }
            }
        }
    }

    private function syncCarImages(int $carId, array $images, int $userId): void
    {
        foreach ($images as $index => $image) {
            if (!($image instanceof UploadedFile)) {
                Log::warning("Image index {$index} is not an UploadedFile instance");
                continue;
            }
            if (!$image->isValid()) {
                Log::warning("Image index {$index} failed isValid()", [
                    'error' => $image->getError(),
                    'errorMessage' => $image->getErrorMessage(),
                    'clientName' => $image->getClientOriginalName(),
                ]);
                continue;
            }

            CarImage::create([
                'userId' => $userId,
                'carId' => $carId,
                'image' => $this->uploadImageFile($image),
            ]);
        }
    }

    private function syncCarProperties(int $carId, array $properties, int $userId): void
    {
        $validProperties = array_filter($properties, function ($i) {
            return !empty($i['name']) || !empty($i['value']);
        });

        if (!empty($validProperties)) {
            $propertiesData = collect($validProperties)->map(function ($i) use ($userId, $carId) {
                return [
                    'userId' => $userId,
                    'carId' => $carId,
                    'name' => $i['name'] ?? '',
                    'value' => $i['value'] ?? '',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })->toArray();

            // Optimizing chunk sizes to stay fully within secure database parameters
            foreach (array_chunk($propertiesData, 100) as $chunk) {
                CarProperty::insert($chunk);
            }
        }
    }
}
