<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\ResponseService;
use Illuminate\Support\Facades\Auth;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ServiceController extends Controller
{
    private const UPLOAD_PATH = 'storage/images/service/';
    private const SERVED_ROOT = '';

    public function indexAll()
    {
        $data = Service::with('user')
            ->orderByDesc('updated_at')
            ->orderBy('priority', 'ASC')
            ->orderBy('name')
            ->get();
        return ServiceResource::collection($data);
    }

    public function indexFront()
    {
        $data = Service::with('user')
            ->orderBy('priority', 'ASC')
            ->orderByDesc('updated_at')
            ->orderBy('name', 'ASC')
            ->paginate(20);
        return ServiceResource::collection($data);
    }

    public function index()
    {
        $data = Service::with('user')
            ->orderByDesc('updated_at')
            ->orderBy('name')
            ->paginate(20);
        return ServiceResource::collection($data);
    }

    public function search(Request $request)
    {
        if (!$request->filled('search')) {
            return $this->index();
        }
        $data = Service::with('user')
            ->where('name', 'LIKE', "%{$request->search}%")
            ->orderByDesc('updated_at')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();
        return ServiceResource::collection($data);
    }

    public function view(int|string $id)
    {
        $data = Service::with('user')->findOrFail($id);
        return new ServiceResource($data);
    }

    public function store(Request $request)
    {
        Log::info('Store request:');
        Log::info($request->all());

        $data = Service::create([
            'name' => $request->name,
            'description' => $request->description,
            'status' => $request->status,
            'priority' => $request->priority,
            'userId' => Auth::id(),
            'image' => $this->uploadImage($request),
        ]);
        return ResponseService::success(new ServiceResource($data), 'Service created successfully.');
    }

    public function update(Request $request, $id)
    {
        $data = Service::findOrFail($id);

        $updateData = [
            'name' => $request->name,
            'description' => $request->description,
            'status' => $request->status,
            'priority' => $request->priority,
            'userId' => Auth::id(),
        ];

        if ($request->hasFile('image')) {
            $this->deleteImage($data->image);
            $updateData['image'] = $this->uploadImage($request);
        }

        $data->update($updateData);
        return ResponseService::success(new ServiceResource($data), 'Service updated successfully.');
    }

    public function delete(int|string $id)
    {
        $data = Service::findOrFail($id);
        $this->deleteImage($data->image);
        $data->delete();
        return ResponseService::success(null, 'Service deleted successfully.');
    }

    private function deleteImage(?string $imagePath)
    {
        if ($imagePath && file_exists(public_path($imagePath))) {
            unlink(public_path($imagePath));
        }
    }

    private function uploadImage(Request $request)
    {
        if (!$request->hasFile('image')) {
            return null;
        }
        $image = $request->file('image');
        $image_name = date('Ymd') . '_' . Str::random(5) . '.' . $image->getClientOriginalExtension();
        $uploadPath = self::SERVED_ROOT . self::UPLOAD_PATH;

        if (!file_exists(public_path($uploadPath))) {
            mkdir(public_path($uploadPath), 0755, true);
        }

        $image->move(public_path(self::UPLOAD_PATH), $image_name);
        return self::UPLOAD_PATH . $image_name;
    }
}
