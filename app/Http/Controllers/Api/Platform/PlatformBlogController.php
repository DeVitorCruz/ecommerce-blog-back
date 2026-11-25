<?php

namespace App\Http\Controllers\Api\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformBlog;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class PlatformBlogController extends Controller
{
    /**
     * GET /platform/staff/blog
     * List all blog posts with author.
     * 
     * @return JsonResponse 200, paginated blog list
     */
    public function index(): JsonResponse
    {
        $this->authorize('platform.blog.view');

        $posts = PlatformBlog::with('author')
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json($posts);
    }

    /**
     * GET /platform/staff/blog/{blog}
     * Show a single blog post.
     * 
     * @param PlatformBlog $blog
     * @return JsonResponse 200, blog post detail
     */
    public function show(PlatformBlog $blog): JsonResponse
    {
        $this->authorize('platform.blog.view');

        return response()->json($blog->load('author'));
    }   

    /**
     * POST /platform/staff/blog
     * Create a new blog post (draft by default).
     * 
     * @param Request $request
     * @return JsonResponse 201, blog post created
     */
    public function store(Request $request): JsonResponse
    {
        $this->authorize('platform.blog.create');

        $data = $request->validate([
            'title' => 'required|string|max:191',
            'slug' => 'nullable|string|max:191|alpha_dash|unique:mercatura.blogs,slug',
            'excerpt' => 'nullable|string|max:500',
            'body' => 'required|string|max:250000', 
            'cover_image' => 'nullable|string|max:191',
        ]);

        $data['user_id'] = $request->user()->id;
        $data['status'] = 'draft';

        if (!empty($data['slug'])) {
            $data['slug'] = Str::slug($data['slug']);
        }

        $post = PlatformBlog::create($data);

        return response()->json([
            'message' => 'Blog post created.',
            'post' => $post->load('author'),
        ], 201);
    }

    /**
     * PATCH /platform/staff/blog/{blog}
     * Update a blog post.
     * edit-own: only own posts; edit-any: any post.
     * 
     * @param Request $request
     * @param PlatformBlog $blog
     * @return JsonResponse 200, blog post updated
     *                      403, not authorized to edit this post
     */
    public function update(Request $request, PlatformBlog $blog): JsonResponse
    {
        $user = $request->user();
        $ownsPost = $blog->user_id === $user->id;

        if (!$user->can('platform.blog.edit-any') && !($ownsPost && $user->can('platform.blog.edit-own'))) {
            return response()->json([
                'message' => 'You are not authorized to edit this post.',
            ], 403);
        }

        $data = $request->validate([
            'title' => 'sometimes|string|max:191',
            'slug' => 'sometimes|string|max:191|alpha_dash|unique:mercatura.blogs,slug',
            'excerpt' => 'nullable|string|max:500',
            'body' => 'sometimes|string|max:250000', 
            'cover_image' => 'nullable|string|max:191',
        ]);

        if (isset($data['slug'])) {
            $data['slug'] = Str::slug($data['slug']);
        }

        $blog->update($data);

        return response()->json([
            'message' => 'Blog post updated.',
            'post' => $blog->fresh()->load('author'),
        ]);
    }

    /**
     * PATCH /platform/staff/blog/{blog}/publish
     * Publish or unpublish a blog post.
     * 
     * @param Request $request
     * @param PlatformBlog $blog
     * @return JsonResponse 200, status toggled
     */
    public function publish(Request $request, PlatformBlog $blog): JsonResponse
    {
        $this->authorize('platform.blog.publish');
        
        $data = $request->validate([
            'publish' => 'sometimes|boolean',
        ]);

        if (!isset($data['publish'])) {
            $data['publish'] = $request->boolean('publish', false);
        }

        $publish = $data['publish'];

        $blog->update([
            'status' => $publish ? 'published' : 'draft',
            'published_at' => $publish ? now() : null,
        ]);

        return response()->json([
            'message' => $publish ? 'Post published.' : 'Post moved to draft.',
            'post' => $blog->fresh()->load('author'),
        ]);
    }

    /**
     * DELETE /platform/saff/blog/{blog}
     * Delete a blog post.
     * delete-own: only own posts; delete-any: any post.
     * 
     * @param Request $request
     * @param PlatformBlog $blog
     * @return JsonResponse 200, blog post deleted
     *                      403, not authorized to delete this post
     */
    public function destroy(Request $request, PlatformBlog $blog): JsonResponse
    {
        $user = $request->user();

        $ownsPost = $blog->user_id === $user->id;

        if (!$user->can('platform.blog.delete-any') && !($ownsPost && $user->can('platform.blog.delete-own'))) {
            return response()->json([
                'message' => 'You are not authorized to delete this post.',
            ], 403);
        }

        $blog->delete();

        return response()->json(['message' => 'Blog post deleted.',]);
    }
}
