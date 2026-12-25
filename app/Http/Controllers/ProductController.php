<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Ai\AiService;
use App\Services\Ai\LocalAiEngine;
use App\Services\AuditLogger;
use App\Services\CreditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CONTROLLER layer: product catalog CRUD, bulk CSV import and AI product description writer
 * (Features 13 & 21).
 */
class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $owner = $this->owner($request);
        $category = trim((string) $request->query('category', ''));
        $search = trim((string) $request->query('q', ''));

        $products = $owner->products()
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                $w->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            }))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $categories = $owner->products()->distinct()->pluck('category')
            ->merge(Product::CATEGORIES)->filter()->unique()->values();

        return view('products.index', [
            'products' => $products,
            'categories' => $categories,
            'category' => $category,
            'search' => $search,
            'totalCount' => $owner->products()->count(),
            'lowStockCount' => $owner->products()->where('stock', '<=', 5)->count(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('products.create', $this->formData($request, new Product([
            'category' => Product::CATEGORIES[0],
            'stock' => 10,
            'is_active' => true,
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $owner = $this->owner($request);
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;

        $product = $owner->products()->create($data);
        AuditLogger::log($owner, 'product.created', "Added product \"{$product->name}\"");

        return redirect()->route('products.index')->with('success', "Product \"{$product->name}\" added to catalog.");
    }

    public function edit(Request $request, Product $product): View
    {
        $this->ensureWorkspace($request, $product);

        return view('products.edit', $this->formData($request, $product));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->ensureWorkspace($request, $product);
        $product->update($this->validated($request, $product));

        AuditLogger::log($this->owner($request), 'product.updated', "Updated product \"{$product->name}\"");

        return redirect()->route('products.index')->with('success', "Product \"{$product->name}\" updated.");
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $this->ensureWorkspace($request, $product);
        $name = $product->name;
        $product->delete();

        AuditLogger::log($this->owner($request), 'product.deleted', "Deleted product \"{$name}\"");

        return redirect()->route('products.index')->with('success', "Product \"{$name}\" removed.");
    }

    /** Feature 13: bulk CSV upload form. */
    public function importForm(): View
    {
        return view('products.import', ['categories' => Product::CATEGORIES]);
    }

    /** Feature 13: downloadable sample CSV template. */
    public function sampleCsv(): Response
    {
        $csv = "name,sku,category,price,stock,description,highlights\n"
            ."Cotton Eid Panjabi,PNJ-101,Clothing & Apparel,1850,25,\"Soft breathable cotton panjabi with subtle embroidery\",\"100% pure cotton | Regular fit | Cash on delivery\"\n"
            ."Jamdani Cotton Saree,SR-204,Saree & Ethnic Wear,3200,12,\"Handwoven traditional saree for festive wear\",\"Authentic motif | Lightweight weave | Matching blouse piece\"\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="brandbondhu-products-sample.csv"',
        ]);
    }

    /** Feature 13: parse and import products from an uploaded CSV file. */
    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $owner = $this->owner($request);
        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');

        if (! $handle) {
            return back()->with('error', 'Could not read the uploaded CSV file.');
        }

        $header = fgetcsv($handle);
        if (! is_array($header) || count($header) < 2) {
            fclose($handle);

            return back()->with('error', 'The CSV file is empty or missing a header row.');
        }

        $columns = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $header);
        if (! in_array('name', $columns, true) || ! in_array('price', $columns, true)) {
            fclose($handle);

            return back()->with('error', 'CSV header must contain at least "name" and "price" columns.');
        }

        $imported = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $assoc = [];
            foreach ($columns as $i => $col) {
                $assoc[$col] = isset($row[$i]) ? trim((string) $row[$i]) : '';
            }

            $name = $assoc['name'] ?? '';
            $price = $assoc['price'] ?? '';

            if ($name === '' || ! is_numeric($price) || (int) $price < 0) {
                $skipped++;

                continue;
            }

            $rawHighlights = $assoc['highlights'] ?? '';
            $highlights = collect(preg_split('/[|\r\n]+/', $rawHighlights) ?: [])
                ->map(fn ($h) => trim($h))->filter()->take(8)->values()->all();

            $owner->products()->create([
                'created_by' => $request->user()->id,
                'name' => Str::limit($name, 150, ''),
                'sku' => ($assoc['sku'] ?? '') !== '' ? Str::limit($assoc['sku'], 60, '') : null,
                'category' => ($assoc['category'] ?? '') !== '' ? Str::limit($assoc['category'], 60, '') : Product::CATEGORIES[0],
                'price' => (int) $price,
                'stock' => is_numeric($assoc['stock'] ?? '') ? max(0, (int) $assoc['stock']) : 0,
                'description' => ($assoc['description'] ?? '') !== '' ? $assoc['description'] : null,
                'highlights' => $highlights ?: null,
                'is_active' => true,
            ]);

            $imported++;
        }

        fclose($handle);

        AuditLogger::log($owner, 'product.imported', "Imported {$imported} product(s) via CSV");

        $msg = "Imported {$imported} product(s).";
        if ($skipped > 0) {
            $msg .= " Skipped {$skipped} invalid row(s).";
        }

        return redirect()->route('products.index')->with('success', $msg);
    }

    /** Feature 21: AI product description writer from keywords or photo, using AI credits. */
    public function generateDescription(Request $request, AiService $ai, CreditService $credits): JsonResponse
    {
        $owner = $this->owner($request);

        $data = $request->validate([
            'keywords' => ['nullable', 'string', 'max:300'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'product_id' => ['nullable', 'integer'],
            'category' => ['nullable', 'string', 'max:60'],
            'price' => ['nullable', 'integer', 'min:0'],
            'tone' => ['required', Rule::in(array_keys(LocalAiEngine::TONES))],
            'language' => ['required', Rule::in(['en', 'bn'])],
            'save_to_product' => ['nullable', 'boolean'],
        ]);

        $product = null;
        if (! empty($data['product_id'])) {
            $product = $owner->products()->find($data['product_id']);
        }

        $photoName = $request->hasFile('photo')
            ? $request->file('photo')->getClientOriginalName()
            : ($product?->image_path ? basename($product->image_path) : '');

        if (trim((string) ($data['keywords'] ?? '')) === '' && $photoName === '') {
            return response()->json([
                'message' => 'Enter keywords or upload a product photo first.',
            ], 422);
        }

        $kit = $owner->brandKits()->where('is_active', true)->first();
        $payload = [
            'keywords' => $data['keywords'] ?? '',
            'photo_name' => $photoName,
            'category' => ($data['category'] ?? null) ?: ($product?->category ?? Product::CATEGORIES[0]),
            'price' => $data['price'] ?? $product?->price,
            'tone' => $data['tone'],
            'language' => $data['language'],
            'brand' => $kit?->business_name ?? $owner->shop?->name ?? $owner->name,
        ];

        $credits->ensure($owner, 'product_description');
        $result = $ai->productDescription($payload);
        $credits->charge($owner, 'product_description', 'AI product description: '.Str::limit($result['title'], 60));

        $saved = false;
        if ($product && $request->boolean('save_to_product')) {
            $updates = [
                'name' => Str::limit($result['title'], 150, ''),
                'description' => $result['description'],
                'highlights' => $result['highlights'],
            ];
            if ($request->hasFile('photo')) {
                $updates['image_path'] = $request->file('photo')->store('products', 'uploads');
            }
            $product->update($updates);
            $saved = true;
        }

        AuditLogger::log($owner, 'product.ai_description', 'Generated AI product description "'.Str::limit($result['title'], 60).'"');

        return response()->json([
            'title' => $result['title'],
            'description' => $result['description'],
            'highlights' => $result['highlights'],
            'credits' => $owner->ai_credits,
            'saved' => $saved,
        ]);
    }

    private function validated(Request $request, ?Product $existing = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['nullable', 'string', 'max:60'],
            'category' => ['required', 'string', 'max:60'],
            'price' => ['required', 'integer', 'min:0', 'max:10000000'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'description' => ['nullable', 'string', 'max:3000'],
            'highlights_text' => ['nullable', 'string', 'max:1500'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $highlights = collect(preg_split('/\r\n|\r|\n/', (string) ($data['highlights_text'] ?? '')) ?: [])
            ->map(fn ($line) => trim(ltrim($line, "-*• \t")))
            ->filter()
            ->take(10)
            ->values()
            ->all();

        $imagePath = $existing?->image_path;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'uploads');
        } elseif ($request->boolean('remove_image')) {
            $imagePath = null;
        }

        return [
            'name' => $data['name'],
            'sku' => ($data['sku'] ?? null) ?: null,
            'category' => $data['category'],
            'price' => (int) $data['price'],
            'stock' => (int) $data['stock'],
            'description' => ($data['description'] ?? null) ?: null,
            'highlights' => $highlights ?: null,
            'image_path' => $imagePath,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ];
    }

    private function formData(Request $request, Product $product): array
    {
        $owner = $this->owner($request);

        return [
            'product' => $product,
            'categories' => Product::CATEGORIES,
            'tones' => LocalAiEngine::TONES,
            'aiCost' => config('brandbondhu.credit_costs.product_description'),
            'credits' => $owner->ai_credits,
        ];
    }
}
