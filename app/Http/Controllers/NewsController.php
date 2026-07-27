<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\ResponseService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use App\Http\Resources\NewsResource;
use App\Models\News;



class NewsController extends Controller
{
    private const UPLOAD_PATH = 'storage/images/news/';
    private const SERVED_ROOT = ''; // to be added the server document location later

    public function indexAll()
    {
        $data = News::with('user')
            ->orderByDesc('updated_at')
            ->orderBy('priority', 'ASC')
            ->orderBy('title')
            ->get();
        return NewsResource::collection($data);
    }

    public function indexFront()
    {
        $data = News::with('user')
            ->orderBy('priority', 'ASC')
            ->orderByDesc('updated_at')
            ->orderBy('title', 'ASC')
            ->paginate(20);
        return NewsResource::collection($data);
    }
    public function index()
    {
        $data = News::with('user')
            ->orderByDesc('updated_at')
            ->orderBy('title')
            ->paginate(20);
        return NewsResource::collection($data);
    }

    public function search(Request $request)
    {
        if (!$request->filled('search')) {
            return $this->index();
        }
        $data = News::with('user')
            ->where('title', 'LIKE', "%{$request->search}%")
            ->orderByDesc('updated_at')
            ->orderBy('title')
            ->paginate(20)
            ->withQueryString();
        return NewsResource::collection($data);
    }

    public function view(int|string $id)
    {
        $service = News::with('user')->findOrFail($id);
        return new NewsResource($service);
    }

    public function store(Request $request)
    {
        Log::info('Store request:');
        Log::info($request->all());
        $data = News::create([
            'title' => $request->title,
            'content' => $request->content,
            'category' => $request->category,
            'status' => $request->status,
            'priority' => $request->priority,
            'userId' => Auth::id(),
            'image' => $this->uploadImage($request),
        ]);
        return ResponseService::success(
            new NewsResource($data),
            'News created successfully.'
        );
    }

    public function update(Request $request, $id)
    {
        $data = News::findOrFail($id);
        // Prepare update data
        $updateData = [
            'title' => $request->title,
            'content' => $request->content,
            'category' => $request->category,
            'status' => $request->status,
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
            new NewsResource($data),
            'News updated successfully.'
        );
    }

    public function delete(int|string $id)
    {
        $data = News::findOrFail($id);
        $this->deleteImage($data->image);
        $data->delete();
        return ResponseService::success(
            null,
            'News deleted successfully.'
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
