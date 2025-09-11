<?php

namespace Zeeway\Api;

use Zeeway\Services\SnippetsService;
use Zeeway\Models\Snippet;
use Zeeway\Models\SnippetCategory;

class SnippetsApiController extends BaseApiController
{
    private $snippetsService;

    public function __construct()
    {
        parent::__construct();
        $this->snippetsService = new SnippetsService();
    }

    /**
     * GET /api/snippets
     * List all snippets
     */
    public function getSnippets()
    {
        if (!$this->hasPermission('zw.snippets.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $params = $this->getRequestParams();
        $categoryId = $params['category_id'] ?? null;
        $search = $params['search'] ?? null;
        $limit = min((int)($params['limit'] ?? 50), 100);

        try {
            $query = Snippet::where('active', 1)->orderBy('name');
            
            if ($categoryId) {
                $query->where('category_id', $categoryId);
            }
            
            if ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%")
                      ->orWhere('tags', 'like', "%{$search}%");
                });
            }
            
            $snippets = $query->limit($limit)->get();
            $result = [];

            foreach ($snippets as $snippet) {
                $result[] = [
                    'id' => $snippet->id,
                    'name' => $snippet->name,
                    'description' => $snippet->description,
                    'category_id' => $snippet->category_id,
                    'category_name' => $snippet->category->name ?? null,
                    'language' => $snippet->language,
                    'code' => $snippet->code,
                    'tags' => $snippet->tags,
                    'is_public' => $snippet->is_public,
                    'usage_count' => $snippet->usage_count,
                    'created_at' => $snippet->created_at,
                    'updated_at' => $snippet->updated_at
                ];
            }

            return $this->successResponse($result);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch snippets: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/snippets/{id}
     * Get specific snippet
     */
    public function getSnippet($params)
    {
        if (!$this->hasPermission('zw.snippets.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $snippetId = $params['id'] ?? null;
        if (!$snippetId) {
            return $this->errorResponse('Snippet ID required', 400);
        }

        try {
            $snippet = Snippet::find($snippetId);
            if (!$snippet) {
                return $this->errorResponse('Snippet not found', 404);
            }

            // Increment usage count
            $snippet->increment('usage_count');

            $result = [
                'id' => $snippet->id,
                'name' => $snippet->name,
                'description' => $snippet->description,
                'category_id' => $snippet->category_id,
                'category_name' => $snippet->category->name ?? null,
                'language' => $snippet->language,
                'code' => $snippet->code,
                'tags' => $snippet->tags,
                'is_public' => $snippet->is_public,
                'usage_count' => $snippet->usage_count,
                'metadata' => $snippet->metadata,
                'created_at' => $snippet->created_at,
                'updated_at' => $snippet->updated_at
            ];

            return $this->successResponse($result);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch snippet: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/snippets
     * Create new snippet
     */
    public function createSnippet()
    {
        if (!$this->hasPermission('zw.snippets.create')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $data = $this->getRequestData();
            
            $required = ['name', 'code', 'language'];
            foreach ($required as $field) {
                if (!isset($data[$field])) {
                    return $this->errorResponse("Field '$field' is required", 400);
                }
            }

            $snippet = new Snippet();
            $snippet->name = $data['name'];
            $snippet->description = $data['description'] ?? '';
            $snippet->category_id = $data['category_id'] ?? null;
            $snippet->language = $data['language'];
            $snippet->code = $data['code'];
            $snippet->tags = $data['tags'] ?? '';
            $snippet->is_public = $data['is_public'] ?? 0;
            $snippet->active = 1;
            $snippet->usage_count = 0;
            $snippet->save();

            return $this->successResponse([
                'id' => $snippet->id,
                'message' => 'Snippet created successfully'
            ], 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to create snippet: ' . $e->getMessage());
        }
    }

    /**
     * PUT /api/snippets/{id}
     * Update snippet
     */
    public function updateSnippet($params)
    {
        if (!$this->hasPermission('zw.snippets.edit')) {
            return $this->errorResponse('Access denied', 403);
        }

        $snippetId = $params['id'] ?? null;
        if (!$snippetId) {
            return $this->errorResponse('Snippet ID required', 400);
        }

        try {
            $snippet = Snippet::find($snippetId);
            if (!$snippet) {
                return $this->errorResponse('Snippet not found', 404);
            }

            $data = $this->getRequestData();
            
            if (isset($data['name'])) $snippet->name = $data['name'];
            if (isset($data['description'])) $snippet->description = $data['description'];
            if (isset($data['category_id'])) $snippet->category_id = $data['category_id'];
            if (isset($data['language'])) $snippet->language = $data['language'];
            if (isset($data['code'])) $snippet->code = $data['code'];
            if (isset($data['tags'])) $snippet->tags = $data['tags'];
            if (isset($data['is_public'])) $snippet->is_public = $data['is_public'];
            if (isset($data['active'])) $snippet->active = $data['active'];
            
            $snippet->save();

            return $this->successResponse(['message' => 'Snippet updated successfully']);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to update snippet: ' . $e->getMessage());
        }
    }

    /**
     * DELETE /api/snippets/{id}
     * Delete snippet
     */
    public function deleteSnippet($params)
    {
        if (!$this->hasPermission('zw.snippets.delete')) {
            return $this->errorResponse('Access denied', 403);
        }

        $snippetId = $params['id'] ?? null;
        if (!$snippetId) {
            return $this->errorResponse('Snippet ID required', 400);
        }

        try {
            $snippet = Snippet::find($snippetId);
            if (!$snippet) {
                return $this->errorResponse('Snippet not found', 404);
            }

            $snippet->delete();

            return $this->successResponse(['message' => 'Snippet deleted successfully']);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to delete snippet: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/snippets/categories
     * List snippet categories
     */
    public function getCategories()
    {
        if (!$this->hasPermission('zw.snippets.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $categories = SnippetCategory::where('active', 1)
                ->orderBy('name')
                ->get();
            
            $result = [];
            foreach ($categories as $category) {
                $result[] = [
                    'id' => $category->id,
                    'name' => $category->name,
                    'description' => $category->description,
                    'color' => $category->color,
                    'snippet_count' => $category->snippets()->count(),
                    'created_at' => $category->created_at,
                    'updated_at' => $category->updated_at
                ];
            }

            return $this->successResponse($result);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch categories: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/snippets/categories
     * Create snippet category
     */
    public function createCategory()
    {
        if (!$this->hasPermission('zw.snippets.manage')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $data = $this->getRequestData();
            
            if (!isset($data['name'])) {
                return $this->errorResponse('Category name is required', 400);
            }

            $category = new SnippetCategory();
            $category->name = $data['name'];
            $category->description = $data['description'] ?? '';
            $category->color = $data['color'] ?? '#007cba';
            $category->active = 1;
            $category->save();

            return $this->successResponse([
                'id' => $category->id,
                'message' => 'Category created successfully'
            ], 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to create category: ' . $e->getMessage());
        }
    }

    /**
     * PUT /api/snippets/categories/{id}
     * Update snippet category
     */
    public function updateCategory($params)
    {
        if (!$this->hasPermission('zw.snippets.manage')) {
            return $this->errorResponse('Access denied', 403);
        }

        $categoryId = $params['id'] ?? null;
        if (!$categoryId) {
            return $this->errorResponse('Category ID required', 400);
        }

        try {
            $category = SnippetCategory::find($categoryId);
            if (!$category) {
                return $this->errorResponse('Category not found', 404);
            }

            $data = $this->getRequestData();
            
            if (isset($data['name'])) $category->name = $data['name'];
            if (isset($data['description'])) $category->description = $data['description'];
            if (isset($data['color'])) $category->color = $data['color'];
            if (isset($data['active'])) $category->active = $data['active'];
            
            $category->save();

            return $this->successResponse(['message' => 'Category updated successfully']);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to update category: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/snippets/search
     * Search snippets
     */
    public function searchSnippets()
    {
        if (!$this->hasPermission('zw.snippets.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $params = $this->getRequestParams();
        $query = $params['q'] ?? null;
        $language = $params['language'] ?? null;
        $limit = min((int)($params['limit'] ?? 20), 50);

        if (!$query) {
            return $this->errorResponse('Search query required', 400);
        }

        try {
            $results = $this->snippetsService->searchSnippets($query, $language, $limit);
            return $this->successResponse($results);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to search snippets: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/snippets/popular
     * Get popular snippets
     */
    public function getPopularSnippets()
    {
        if (!$this->hasPermission('zw.snippets.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $params = $this->getRequestParams();
        $limit = min((int)($params['limit'] ?? 10), 20);

        try {
            $snippets = Snippet::where('active', 1)
                ->where('is_public', 1)
                ->orderBy('usage_count', 'desc')
                ->limit($limit)
                ->get();

            $result = [];
            foreach ($snippets as $snippet) {
                $result[] = [
                    'id' => $snippet->id,
                    'name' => $snippet->name,
                    'description' => $snippet->description,
                    'language' => $snippet->language,
                    'usage_count' => $snippet->usage_count,
                    'category_name' => $snippet->category->name ?? null
                ];
            }

            return $this->successResponse($result);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch popular snippets: ' . $e->getMessage());
        }
    }
}
