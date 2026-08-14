<?php

namespace Modules\Collector\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Collector\Http\Requests\CollectorDocumentRequest;
use Modules\Collector\Models\CollectorDocument;
use Modules\Document\Models\Document;

class CollectorDocumentAPIController extends Controller
{
    public function documentList(Request $request)
    {
        $perPage = $request->input('per_page', 10);

        $documents = CollectorDocument::query()
            ->myDocument()
            ->with('document')
            ->orderByDesc('updated_at')
            ->paginate($perPage);

        $data = $documents->getCollection()->map(function (CollectorDocument $item) {
            $mediaUrl = $item->getFirstMediaUrl('collector_document');

            return [
                'id' => $item->id,
                'url' => $mediaUrl ? setBaseUrlWithFileName($mediaUrl) : '',
                'type' => optional($item->document)->name ?? '',
                'status' => $item->is_verified ? 'verified' : 'pending',
            ];
        })->values();

        return response()->json([
            'status' => true,
            'data' => $data,
            'message' => __('messages.records_fetched_successfully'),
        ], 200);
    }

    public function documentTypeList(Request $request)
    {
        $perPage = $request->input('per_page', 100);

        $types = Document::query()
            ->where('status', 1)
            ->where('user_type', 'collector')
            ->orderBy('name')
            ->paginate($perPage);

        $data = $types->getCollection()->map(function (Document $document) {
            return [
                'id' => $document->id,
                'type' => $document->name,
            ];
        })->values();

        return response()->json([
            'status' => true,
            'data' => $data,
            'message' => __('messages.records_fetched_successfully'),
        ], 200);
    }

    public function documentSave(CollectorDocumentRequest $request)
    {
        $data = $request->all();
        $data['collector_id'] = auth()->id();
        $data['is_verified'] = !empty($data['is_verified']) ? $data['is_verified'] : 0;

        $result = CollectorDocument::updateOrCreate(
            ['id' => $request->id],
            $data
        );

        if ($request->hasFile('collector_document')) {
            storeMediaFile($result, $request->file('collector_document'), 'collector_document');
        }

        $message = $result->wasRecentlyCreated
            ? __('messages.record_save', ['form' => __('messages.collectordocument')])
            : __('messages.record_update', ['form' => __('messages.collectordocument')]);

        return response()->json([
            'status' => true,
            'message' => $message,
            'data' => [
                'id' => $result->id,
            ],
        ], 200);
    }

    public function documentDelete($id)
    {
        $collectorDocument = CollectorDocument::where('id', $id)
            ->where('collector_id', auth()->id())
            ->first();

        if (!$collectorDocument) {
            return response()->json([
                'status' => false,
                'message' => __('messages.not_found_entry', ['name' => __('messages.collectordocument')]),
            ], 404);
        }

        $collectorDocument->delete();

        return response()->json([
            'status' => true,
            'message' => __('messages.delete_form', ['form' => __('messages.collectordocument')]),
        ], 200);
    }
}
