<?php

namespace App\Http\Controllers;

use App\Http\Resources\BrandResource;
use App\Models\Brand;
use App\Services\ResponseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;



class BrandController extends Controller
{
    private const UPLOAD_PATH = 'storage/images/brands/';
    private const SERVED_ROOT = '/home/u713967972/domains/fldesigners.co.zw/public_html/ownone/';

    public function indexAll()
    {
        $data = Brand::with('user')
            ->orderByDesc('updated_at')
            ->orderBy('priority', 'ASC')
            ->orderBy('name')
            ->get();
        return BrandResource::collection($data);
    }

    public function indexFront()
    {
        $data = Brand::with('user')
            ->orderBy('priority', 'ASC')
            ->orderByDesc('updated_at')
            ->orderBy('name', 'ASC')
            ->paginate(20);
        return BrandResource::collection($data);
    }
    public function index()
    {
        $data = Brand::with('user')
            ->orderByDesc('updated_at')
            ->orderBy('name')
            ->paginate(20);
        return BrandResource::collection($data);
    }

    public function search(Request $request)
    {
        if (!$request->filled('search')) {
            return $this->index();
        }
        $data = Brand::with('user')
            ->where('name', 'LIKE', "%{$request->search}%")
            ->orderByDesc('updated_at')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();
        return BrandResource::collection($data);
    }

    public function view(int|string $id)
    {
        $service = Brand::with('user')->findOrFail($id);
        return new BrandResource($service);
    }

    public function store(Request $request)
    {
        $data = Brand::create([
            'name' => $request->name,
            'priority' => $request->priority,
            'userId' => Auth::id(),
            'image' => $this->uploadImage($request),
        ]);
        return ResponseService::success(
            new BrandResource($data),
            'Brand created successfully.'
        );
    }

    public function update(Request $request, $id)
    {
        $data = Brand::findOrFail($id);
        // Prepare update data
        $updateData = [
            'name' => $request->name,
            'priority' => $request->priority,
            'userId' => Auth::id(),
        ];
        // Handle image upload if present
        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($data->image && file_exists(public_path(self::UPLOAD_PATH . $data->image))) {
                unlink(public_path(self::UPLOAD_PATH . $data->image));
            }
            // Upload new image and add to update data
            $updateData['image'] = $this->uploadImage($request);
        }
        // Update the service with all data at once
        $data->update($updateData);
        return ResponseService::success(
            new BrandResource($data),
            'Brand updated successfully.'
        );
    }

    public function delete(int|string $id)
    {
        $data = Brand::findOrFail($id);
        $this->deleteImage($data->image);
        $data->delete();
        return ResponseService::success(
            null,
            'Brand deleted successfully.'
        );
    }

    private function deleteImage($image)
    {
        if ($image) {
            $fullPath = public_path($image);
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }
        }
    }

    private function uploadImage(Request $request)
    {
        if (!$request->hasFile('image')) {
            return null;
        }
        $image = $request->file('image');
        $image_extension = strtolower($image->getClientOriginalExtension());
        $image_name = date('Ymd') . '_' . Str::random(5) . '.' . $image_extension;
        $uploadPath = self::SERVED_ROOT . self::UPLOAD_PATH;
        if (!file_exists($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }
        $image->move($uploadPath, $image_name);
        // Return relative path (without public_path)
        return self::UPLOAD_PATH . $image_name;
    }
}
