<?php

namespace App\Modules\Media\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Media\Http\Requests\StoreMediaRequest;
use App\Modules\Media\Http\Requests\UpdateMediaRequest;
use App\Modules\Media\Models\Media;
use App\Modules\Media\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Media::class);

        $search = trim((string) $request->query('search', ''));

        $media = Media::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('file_name', 'like', '%'.$search.'%');
                });
            })
            ->latest()
            ->paginate(24)
            ->withQueryString();

        return view('media::admin.index', [
            'media' => $media,
            'search' => $search,
        ]);
    }

    public function store(StoreMediaRequest $request, MediaService $mediaService): RedirectResponse
    {
        $media = $mediaService->upload(
            $request->file('file'),
            $request->user(),
            $request->validated('alt_text'),
        );

        return redirect()->route('admin.media.index')->with('status', 'Media uploaded: '.$media->name);
    }

    public function picker(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Media::class);

        $search = trim((string) $request->query('search', ''));

        $media = Media::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('file_name', 'like', '%'.$search.'%');
                });
            })
            ->latest()
            ->paginate(24);

        return response()->json([
            'data' => $media->getCollection()->map(fn (Media $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'alt_text' => $item->alt_text,
                'path' => $item->path,
                'url' => $item->url(),
                'is_image' => $item->isImage(),
                'extension' => strtoupper(pathinfo($item->file_name, PATHINFO_EXTENSION)),
            ])->values(),
            'current_page' => $media->currentPage(),
            'last_page' => $media->lastPage(),
        ]);
    }

    public function edit(Media $media): View
    {
        $this->authorize('update', $media);

        return view('media::admin.edit', [
            'media' => $media,
        ]);
    }

    public function update(UpdateMediaRequest $request, Media $media, MediaService $mediaService): RedirectResponse
    {
        $mediaService->updateMeta($media, $request->validated());

        return redirect()->route('admin.media.index')->with('status', 'Media updated.');
    }

    public function destroy(Media $media, MediaService $mediaService): RedirectResponse
    {
        $this->authorize('delete', $media);

        $mediaService->delete($media);

        return redirect()->route('admin.media.index')->with('status', 'Media deleted.');
    }
}
