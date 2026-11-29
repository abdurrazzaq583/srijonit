{{-- Commission Rules — shared between reseller create/edit forms --}}
@php
    $ccModeDefault = $admin->reseller_commission_mode ?? 'percentage';
    $ccShareDefault = (float) ($admin->default_admin_share ?? 50);
@endphp
<div class="pt-4 border-t border-gray-700/50">
    <label class="block text-sm font-medium text-gray-300 mb-3">Commission Rules</label>

    @if ($sellingPackages->count())
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-700/50 text-left text-xs uppercase tracking-wider text-gray-400">
                    <th class="px-3 py-2">Package</th>
                    <th class="px-3 py-2">Price</th>
                    <th class="px-3 py-2">Mode</th>
                    <th class="px-3 py-2 text-center">Admin Share</th>
                    <th class="px-3 py-2 text-center">Reseller Share</th>
                    <th class="px-3 py-2 text-center">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-700/30">
                @foreach ($sellingPackages as $pkg)
                    @php
                        $rule = $rules->get($pkg->id);
                        $rowMode = $rule->commission_mode ?? $ccModeDefault;
                        $rowAdminShare = $rule->admin_share ?? $ccShareDefault;
                        $rowPrice = (float) ($pkg->price ?? 0);
                    @endphp
                    <tr class="cc-row" data-price="{{ $rowPrice }}">
                        <td class="px-3 py-2 text-white">{{ $pkg->name }}</td>
                        <td class="px-3 py-2 text-gray-300 whitespace-nowrap">৳{{ number_format($rowPrice, 2) }}</td>
                        <td class="px-3 py-2">
                            <select name="commissions[{{ $pkg->id }}][commission_mode]" class="cc-mode px-2 py-1.5 bg-gray-900/50 border border-gray-600/50 rounded-lg text-white text-xs">
                                <option value="percentage" {{ $rowMode === 'percentage' ? 'selected' : '' }}>%</option>
                                <option value="fixed" {{ $rowMode === 'fixed' ? 'selected' : '' }}>Fixed</option>
                            </select>
                        </td>
                        <td class="px-3 py-2 text-center">
                            <input type="number" name="commissions[{{ $pkg->id }}][admin_share]" step="0.01" min="0" value="{{ $rowAdminShare }}" class="cc-admin w-20 px-2 py-1.5 bg-gray-900/50 border border-gray-600/50 rounded-lg text-white text-xs text-center">
                        </td>
                        <td class="px-3 py-2 text-center">
                            <span class="cc-reseller inline-block text-emerald-400 text-xs font-medium">—</span>
                        </td>
                        <td class="px-3 py-2 text-center">
                            <button type="button" class="cc-reset text-xs text-amber-400 hover:text-amber-300" data-mode="{{ $ccModeDefault }}" data-default="{{ $ccShareDefault }}">Reset</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
        <p class="text-sm text-gray-500">No selling packages found. Add selling packages first, then set commission rules.</p>
    @endif
</div>

<script>
(function () {
    function rows() { return Array.prototype.slice.call(document.querySelectorAll('.cc-row')); }
    function fmt(n, pct) { return pct ? n.toFixed(1) + '%' : '৳' + n.toFixed(2); }
    function recompute() {
        rows().forEach(function (row) {
            var price = parseFloat(row.getAttribute('data-price') || 0);
            var mode = row.querySelector('.cc-mode').value;
            var adminVal = parseFloat(row.querySelector('.cc-admin').value || 0);
            var res = mode === 'fixed' ? Math.max(0, price - adminVal) : 100 - adminVal;
            row.querySelector('.cc-reseller').textContent = fmt(res, mode === 'percentage');
        });
    }
    function init() {
        rows().forEach(function (row) {
            var modeEl = row.querySelector('.cc-mode');
            var adminEl = row.querySelector('.cc-admin');
            var resetEl = row.querySelector('.cc-reset');
            modeEl.addEventListener('change', recompute);
            adminEl.addEventListener('input', recompute);
            resetEl.addEventListener('click', function () {
                modeEl.value = resetEl.getAttribute('data-mode');
                adminEl.value = resetEl.getAttribute('data-default');
                recompute();
            });
        });
        recompute();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
</script>
