<div class="grid grid-main">
    <div class="card">
        <h2>Product details</h2>
        <div class="form-grid">
            <div class="field full">
                <label for="p_name">Product title</label>
                <input id="p_name" type="text" name="name" value="{{ old('name', $product->name) }}" required placeholder="Cotton Eid Panjabi">
            </div>
            <div class="field">
                <label for="p_sku">SKU <span class="muted">(optional)</span></label>
                <input id="p_sku" type="text" name="sku" value="{{ old('sku', $product->sku) }}" placeholder="PNJ-101">
            </div>
            <div class="field">
                <label for="p_category">Category</label>
                <input id="p_category" list="product-categories" type="text" name="category" value="{{ old('category', $product->category) }}" required>
                <datalist id="product-categories">
                    @foreach ($categories as $cat) <option value="{{ $cat }}"> @endforeach
                </datalist>
            </div>
            <div class="field">
                <label for="p_price">Price (BDT ৳)</label>
                <input id="p_price" type="number" name="price" min="0" value="{{ old('price', $product->price ?? 0) }}" required>
            </div>
            <div class="field">
                <label for="p_stock">Stock quantity</label>
                <input id="p_stock" type="number" name="stock" min="0" value="{{ old('stock', $product->stock ?? 0) }}" required>
            </div>
            <div class="field full">
                <label for="p_description">Description</label>
                <textarea id="p_description" name="description" style="min-height:120px" placeholder="Write product details or generate them with AI on the right.">{{ old('description', $product->description) }}</textarea>
            </div>
            <div class="field full">
                <label for="p_highlights">Highlights <span class="muted">(one bullet per line)</span></label>
                <textarea id="p_highlights" name="highlights_text" style="min-height:90px" placeholder="100% pure cotton&#10;Cash on delivery nationwide">{{ old('highlights_text', implode("\n", $product->highlights ?? [])) }}</textarea>
            </div>
            <div class="field full">
                <label for="p_image">Product photo <span class="muted">(optional)</span></label>
                <input id="p_image" type="file" name="image" accept="image/png,image/jpeg,image/webp">
                @if ($product->imageUrl())
                    <div class="row mt">
                        <img class="post-thumb" src="{{ $product->imageUrl() }}" alt="{{ $product->name }}">
                        <label class="check"><input type="checkbox" name="remove_image" value="1"> Remove photo</label>
                    </div>
                @endif
            </div>
        </div>
        <label class="check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true))> Active in catalog</label>
        <div class="actions">
            <button class="btn" type="submit">{{ $product->exists ? 'Save product' : 'Create product' }}</button>
            <a class="btn btn-ghost" href="{{ route('products.index') }}">Cancel</a>
        </div>
    </div>

    <div class="card" data-product-ai data-url="{{ route('products.ai-description') }}" data-product-id="{{ $product->id ?? '' }}">
        <div class="card-head">
            <h2>✨ AI description writer</h2>
            <span class="badge badge-blue">{{ $aiCost }} credits · <span data-ai-credits>{{ $credits }}</span> left</span>
        </div>
        <p class="small muted">Generate a product title, description, and highlights from keywords or a photo in English or Bangla.</p>
        <div class="field">
            <label for="ai_pd_keywords">Keywords <span class="muted">(or upload a photo below)</span></label>
            <input id="ai_pd_keywords" type="text" name="ai_keywords" value="{{ old('name', $product->name) }}" placeholder="Handloom cotton panjabi, breathable, Eid wear">
        </div>
        <div class="field">
            <label for="ai_pd_photo">Product photo for AI <span class="muted">(optional)</span></label>
            <input id="ai_pd_photo" type="file" name="ai_photo" accept="image/png,image/jpeg,image/webp">
        </div>
        <div class="form-grid">
            <div class="field">
                <label for="ai_pd_tone">Tone</label>
                <select id="ai_pd_tone" name="ai_tone">
                    @foreach ($tones as $k => $label) <option value="{{ $k }}">{{ $label }}</option> @endforeach
                </select>
            </div>
            <div class="field">
                <label for="ai_pd_lang">Language</label>
                <select id="ai_pd_lang" name="ai_language">
                    <option value="en" @selected(app()->getLocale() === 'en')>English</option>
                    <option value="bn" @selected(app()->getLocale() === 'bn')>বাংলা (Bangla)</option>
                </select>
            </div>
        </div>
        @if ($product->exists)
            <label class="check"><input type="checkbox" name="ai_save_direct" value="1"> Save generated copy straight into this product</label>
        @endif
        <div class="actions">
            <button type="button" class="btn" data-ai-generate style="width:100%"><x-icon name="sparkles"/> Generate description</button>
        </div>
        <div class="mt" data-ai-output></div>
    </div>
</div>
