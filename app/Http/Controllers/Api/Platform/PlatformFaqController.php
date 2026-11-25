<?php

namespace App\Http\Controllers\Api\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformFaq;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PlatformFaqController extends Controller
{
    /**
     * GET /platform/staff/faq
     * List all FAQ entries ordered by category and order field.
     * 
     * @return JsonResponse 200, faq list
     */
    public function index(): JsonResponse
    {
        $this->authorize('platform.faq.view');

        $faqs = PlatformFaq::orderBy('category')
            ->orderBy('order')
            ->get();

        return response()->json($faqs);
    }
    /**
     * GET /platform/staff/faq/{faq}
     * Show a single FAQ entry.
     * 
     * @param PlatformFaq $faq
     * @return JsonResponse 200, faq detail
     */
    public function show(PlatformFaq $faq): JsonResponse
    {
        $this->authorize('platform.faq.view');

        return response()->json($faq);
    }

    /**
     * POST /platform/staff/faq
     * Create a new FAQ entry.
     * 
     * @param Request $request
     * @return JsonResponse 201, faq created
     */
    public function store(Request $request): JsonResponse
    {
        $this->authorize('platform.faq.manage');

        $data = $request->validate([
            'question' => 'required|string|max:500',
            'answer' => 'required|string|max:10000',
            'category' => 'nullable|string|max:100',
            'order' => 'integer|min:0|max:191',
            'active' => 'boolean',
        ]);

        $faq = PlatformFaq::create($data);

        return response()->json([
            'message' => 'FAQ entry created.',
            'faq' => $faq,
        ], 201); 
    }

    /**
     * PATCH /platform/staff/faq/{faq}
     * Update a FAQ entry.
     * 
     * @param Request $request 
     * @param PlatformFaq $faq
     * @return JsonResponse 200, faq updated
     */
    public function update(Request $request, PlatformFaq $faq): JsonResponse
    {
        $this->authorize('platform.faq.manage');

        $faq->update($request->validate([
            'question' => 'sometimes|string|max:500',
            'answer' => 'sometimes|string|max:10000',
            'category' => 'nullable|string|max:100',
            'order' => 'sometimes|integer|min:0|max:191',
            'active' => 'sometimes|boolean',
        ]));

        return response()->json([
            'message' => 'FAQ entry updated.',
            'faq' => $faq->fresh(),
        ]); 
    }

    /**
     * DELETE /platform/staff/faq/{faq}
     * Delete a FAQ entry.
     * 
     * @param PlatformFaq $faq
     * @return JsonResponse 200, faq deleted
     */
    public function destroy(PlatformFaq $faq): JsonResponse
    {
        $this->authorize('platform.faq.manage');

        $faq->delete();

        return response()->json(['message' => 'FAQ entry deleted.']);
    }
}
