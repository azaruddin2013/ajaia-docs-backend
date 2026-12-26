<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentAttachment;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentAttachmentController extends Controller
{
    // List document attachments
    public function index(
        Request $request,
        Document $document
    ): JsonResponse {
        $this->checkDocumentAccess($request, $document);

        return response()->json([
            'success' => true,
            'attachments' => $document->attachments()->latest()->get(),
        ]);
    }

    // Upload a file
    public function store(
        Request $request,
        Document $document
    ): JsonResponse {
        $this->checkEditAccess($request, $document);

        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:txt,md',
                'max:5120',
            ],
        ]);

        $file = $validated['file'];

        $fileName = Str::uuid() . '.' . $file->getClientOriginalExtension();

        $filePath = $file->storeAs(
            'documents/' . $document->id,
            $fileName,
            'local'
        );

        $attachment = $document->attachments()->create([
            'user_id' => $request->user()->id,
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $filePath,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'File uploaded successfully.',
            'attachment' => $attachment,
        ], 201);
    }

    // Download an attachment
    public function download(
        Request $request,
        Document $document,
        DocumentAttachment $attachment
    ): StreamedResponse {
        $this->checkDocumentAccess($request, $document);

        if ($attachment->document_id !== $document->id) {
            abort(404);
        }

        if (!Storage::disk('local')->exists($attachment->file_path)) {
            abort(404, 'Attachment file not found.');
        }

        return Storage::disk('local')->download(
            $attachment->file_path,
            $attachment->original_name
        );
    }

    // Delete an attachment
    public function destroy(
        Request $request,
        Document $document,
        DocumentAttachment $attachment
    ): JsonResponse {
        $this->checkEditAccess($request, $document);

        if ($attachment->document_id !== $document->id) {
            abort(404);
        }

        Storage::disk('local')->delete($attachment->file_path);

        $attachment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Attachment deleted successfully.',
        ]);
    }

    private function checkDocumentAccess(
        Request $request,
        Document $document
    ): void {
        $user = $request->user();

        $isOwner = (int) $document->user_id === (int) $user->id;

        $isShared = $document->shares()
            ->where('user_id', $user->id)
            ->exists();

        if (!$isOwner && !$isShared) {
            abort(403, 'You do not have access to this document.');
        }
    }

    private function checkEditAccess(
        Request $request,
        Document $document
    ): void {
        $user = $request->user();

        $isOwner = (int) $document->user_id === (int) $user->id;

        $share = $document->shares()
            ->where('user_id', $user->id)
            ->first();

        $isEditor = $share && $share->permission === 'editor';

        if (!$isOwner && !$isEditor) {
            abort(403, 'You do not have permission to modify this document.');
        }
    }
}
