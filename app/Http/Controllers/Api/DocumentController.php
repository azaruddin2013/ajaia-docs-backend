<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DocumentController extends Controller
{
    /**
     * List documents owned by or shared with the user.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $owned = Document::where('user_id', $user->id)
            ->latest('updated_at')
            ->get()
            ->map(function ($document) {
                $document->access_type = 'owned';
                $document->permission = 'owner';

                return $document;
            });

        $shared = Document::whereHas('shares', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
            ->with(['shares' => function ($query) use ($user) {
                $query->where('user_id', $user->id);
            }])
            ->latest('updated_at')
            ->get()
            ->map(function ($document) {
                $document->access_type = 'shared';
                $document->permission = $document->shares->first()->permission;

                return $document;
            });

        return response()->json([
            'success' => true,
            'documents' => $owned->concat($shared)->values(),
        ]);
    }

    /**
     * Create a new document.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
        ]);

        $document = Document::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'content' => $validated['content'] ?? '',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Document created successfully.',
            'document' => $document,
        ], 201);
    }

    /**
     * Show a document.
     */
    public function show(Request $request, Document $document): JsonResponse
    {
        $share = $document->shares()
            ->where('user_id', $request->user()->id)
            ->first();

        if (
            $document->user_id !== $request->user()->id &&
            !$share
        ) {
            abort(403, 'You do not have permission to access this document.');
        }

        return response()->json([
            'success' => true,
            'document' => $document->load('owner:id,name,email'),
            'permission' => $document->user_id === $request->user()->id
                ? 'owner'
                : $share->permission,
        ]);
    }

    /**
     * Update document title and content.
     */
    public function update(Request $request, Document $document): JsonResponse
    {
  
       $isOwner = (int) $document->user_id === (int) $request->user()->id;

$share = $document->shares()
    ->where('user_id', $request->user()->id)
    ->first();

$isEditor = $share && $share->permission === 'editor';

if (!$isOwner && !$isEditor) {
    abort(403, 'You do not have permission to edit this document.');
}

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'content' => ['sometimes', 'nullable', 'string'],
        ]);

        $document->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Document updated successfully.',
            'document' => $document->fresh(),
        ]);
    }

    /**
     * Delete document.
     */
    public function destroy(Request $request, Document $document): JsonResponse
    {
        if ($document->user_id !== $request->user()->id) {
            abort(403, 'Only the owner can delete this document.');
        }

        $document->delete();

        return response()->json([
            'success' => true,
            'message' => 'Document deleted successfully.',
        ]);
    }
}
