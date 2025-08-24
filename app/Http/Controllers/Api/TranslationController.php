<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TranslationRequest;
use App\Http\Resources\TranslationResource;
use App\Models\Translation;
use App\Models\Locale;
use App\Models\TranslationTag;
use App\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="Translation Management Service API",
 *     description="A comprehensive API for managing translations with support for multiple locales, tags, and namespaces",
 *     @OA\Contact(
 *         email="admin@example.com",
 *         name="API Support"
 *     )
 * )
 *
 * @OA\Server(
 *     url="http://localhost:8000",
 *     description="Local Development Server"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT"
 * )
 *
 * @OA\Schema(
 *     schema="Translation",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="key", type="string", example="welcome.message"),
 *     @OA\Property(property="value", type="string", example="Welcome to our application!"),
 *     @OA\Property(property="namespace", type="string", example="default"),
 *     @OA\Property(property="is_active", type="boolean", example=true),
 *     @OA\Property(property="locale", type="object",
 *         @OA\Property(property="id", type="integer", example=1),
 *         @OA\Property(property="code", type="string", example="en"),
 *         @OA\Property(property="name", type="string", example="English")
 *     ),
 *     @OA\Property(property="tags", type="array", @OA\Items(type="object",
 *         @OA\Property(property="id", type="integer", example=1),
 *         @OA\Property(property="name", type="string", example="web"),
 *         @OA\Property(property="description", type="string", example="Web application translations")
 *     )),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */
class TranslationController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of the resource with search and filtering.
     *
     * @OA\Get(
     *     path="/api/translations",
     *     summary="Get list of translations with filtering and pagination",
     *     tags={"Translations"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="namespace",
     *         in="query",
     *         description="Filter by namespace",
     *         required=false,
     *         @OA\Schema(type="string", example="default")
     *     ),
     *     @OA\Parameter(
     *         name="locale",
     *         in="query",
     *         description="Filter by locale code",
     *         required=false,
     *         @OA\Schema(type="string", example="en")
     *     ),
     *     @OA\Parameter(
     *         name="tags",
     *         in="query",
     *         description="Filter by tags (comma-separated)",
     *         required=false,
     *         @OA\Schema(type="string", example="mobile,web")
     *     ),
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         description="Search in key or value",
     *         required=false,
     *         @OA\Schema(type="string", example="welcome")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Items per page (max 100)",
     *         required=false,
     *         @OA\Schema(type="integer", default=15, maximum=100)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of translations",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="translations", type="array", @OA\Items(ref="#/components/schemas/Translation")),
     *                 @OA\Property(property="pagination", type="object")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized"
     *     )
     * )
     */
    public function index(Request $request)
    {
        $query = Translation::forListing();

        // Apply filters
        if ($request->has('namespace')) {
            $query->where('namespace', $request->namespace);
        }

        if ($request->has('locale')) {
            $query->whereHas('locale', function ($q) use ($request) {
                $q->where('code', $request->locale);
            });
        }

        if ($request->has('tags')) {
            $tagNames = explode(',', $request->tags);
            $query->whereHas('tags', function ($q) use ($tagNames) {
                $q->whereIn('name', $tagNames);
            });
        }

        if ($request->has('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('key', 'like', "%{$request->search}%")
                    ->orWhere('value', 'like', "%{$request->search}%");
            });
        }

        $perPage = min($request->get('per_page', 15), 100);
        $translations = $query->paginate($perPage);

        return $this->successWithData([
            'translations' => TranslationResource::collection($translations),
            'pagination' => [
                'current_page' => $translations->currentPage(),
                'last_page' => $translations->lastPage(),
                'per_page' => $translations->perPage(),
                'total' => $translations->total(),
            ],
        ], 'Translations retrieved successfully');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(TranslationRequest $request)
    {
        DB::beginTransaction();
        try {
            $translation = Translation::create($request->validated());

            if ($request->has('tags')) {
                $translation->tags()->attach($request->tags);
            }

            // Clear cache to ensure fresh data on next export
            Cache::forget("translations_{$translation->namespace}_{$translation->locale->code}");

            DB::commit();

            return $this->successWithData([
                'translation' => new TranslationResource($translation->load(['locale', 'tags'])),
            ], 'Translation created successfully', 201);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $translation = Translation::with(['locale', 'tags'])->findOrFail($id);

        return $this->successWithData([
            'translation' => new TranslationResource($translation),
        ], 'Translation retrieved successfully');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(TranslationRequest $request, string $id)
    {
        $translation = Translation::findOrFail($id);

        DB::beginTransaction();
        try {
            $translation->update($request->validated());

            if ($request->has('tags')) {
                $translation->tags()->sync($request->tags);
            }

            // Clear cache to ensure fresh data on next export
            Cache::forget("translations_{$translation->namespace}_{$translation->locale->code}");

            DB::commit();

            return $this->successWithData([
                'translation' => new TranslationResource($translation->load(['locale', 'tags'])),
            ], 'Translation updated successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $translation = Translation::findOrFail($id);
        $namespace = $translation->namespace;
        $localeCode = $translation->locale->code;

        $translation->delete();

        // Clear cache to ensure fresh data on next export
        Cache::forget("translations_{$namespace}_{$localeCode}");

        return $this->success('Translation deleted successfully');
    }

    /**
     * Export translations as JSON for frontend applications.
     *
     * @OA\Get(
     *     path="/api/translations/export/json",
     *     summary="Export translations as JSON for frontend applications",
     *     tags={"Translations"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="locale",
     *         in="query",
     *         description="Locale code for translations",
     *         required=false,
     *         @OA\Schema(type="string", default="en", example="en")
     *     ),
     *     @OA\Parameter(
     *         name="namespace",
     *         in="query",
     *         description="Namespace for translations",
     *         required=false,
     *         @OA\Schema(type="string", default="default", example="default")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="JSON export of translations",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object", additionalProperties=@OA\Schema(type="string")),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="locale", type="string", example="en"),
 *                 @OA\Property(property="namespace", type="string", example="default"),
 *                 @OA\Property(property="count", type="integer", example=25),
 *                 @OA\Property(property="cached", type="boolean", example=true)
 *             )
 *         )
 *     )
 * )
 */
    public function export(Request $request)
    {
        $locale = $request->get('locale', 'en');
        $namespace = $request->get('namespace', 'default');

        // Use cache for performance but ensure fresh data on updates
        $cacheKey = "translations_{$namespace}_{$locale}";
        $translations = Cache::remember($cacheKey, 3600, function () use ($locale, $namespace) {
            return Translation::forExport()
                ->whereHas('locale', function ($query) use ($locale) {
                    $query->where('code', $locale);
                })
                ->where('namespace', $namespace)
                ->get()
                ->pluck('value', 'key')
                ->toArray();
        });

        return response()->json([
            'success' => true,
            'data' => $translations,
            'meta' => [
                'locale' => $locale,
                'namespace' => $namespace,
                'count' => count($translations),
                'cached' => Cache::has($cacheKey),
            ],
        ])->header('Cache-Control', 'public, max-age=3600');
    }

    /**
     * Get available locales.
     */
    public function locales()
    {
        $locales = Locale::where('is_active', true)->get(['id', 'code', 'name']);

        return $this->successWithData([
            'locales' => $locales,
        ], 'Locales retrieved successfully');
    }

    /**
     * Get available tags.
     */
    public function tags()
    {
        $tags = TranslationTag::where('is_active', true)->get(['id', 'name', 'description']);

        return $this->successWithData([
            'tags' => $tags,
        ], 'Tags retrieved successfully');
    }
}
