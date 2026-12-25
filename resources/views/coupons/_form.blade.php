<div class="card" style="max-width:660px">
    <div class="form-grid">
        <div class="field">
            <label for="cp_code">Coupon code</label>
            <input id="cp_code" type="text" name="code" value="{{ old('code', $coupon->code) }}" required placeholder="EID15" style="text-transform:uppercase">
        </div>
        <div class="field">
            <label for="cp_type">Discount type</label>
            <select id="cp_type" name="type">
                <option value="percentage" @selected(old('type', $coupon->type) === 'percentage')>Percentage (%)</option>
                <option value="fixed" @selected(old('type', $coupon->type) === 'fixed')>Fixed amount (BDT ৳)</option>
            </select>
        </div>
        <div class="field">
            <label for="cp_value">Discount value</label>
            <input id="cp_value" type="number" name="value" min="1" value="{{ old('value', $coupon->value) }}" required placeholder="15">
        </div>
        <div class="field">
            <label for="cp_min">Minimum order value (BDT ৳)</label>
            <input id="cp_min" type="number" name="min_order_value" min="0" value="{{ old('min_order_value', $coupon->min_order_value ?? 0) }}">
        </div>
        <div class="field">
            <label for="cp_limit">Usage limit <span class="muted">(blank = unlimited)</span></label>
            <input id="cp_limit" type="number" name="usage_limit" min="1" value="{{ old('usage_limit', $coupon->usage_limit) }}" placeholder="100">
        </div>
        <div class="field">
            <label for="cp_exp">Expiry date <span class="muted">(optional)</span></label>
            <input id="cp_exp" type="datetime-local" name="expires_at" value="{{ old('expires_at', $coupon->expires_at?->format('Y-m-d\TH:i')) }}">
        </div>
    </div>
    <label class="check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active ?? true))> Active</label>
    <div class="actions">
        <button class="btn" type="submit">{{ $coupon->exists ? 'Save changes' : 'Create coupon' }}</button>
        <a class="btn btn-ghost" href="{{ route('coupons.index') }}">Cancel</a>
    </div>
</div>
