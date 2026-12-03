{{--
    Pénztár / 3. blokk: szállítási mód (csoportosítva) és az átvevőpont-választók.

    A bal oszlopban, a személyes adatok alatt áll; a szállítási cím külön doboz alatta
    (shipping-address.blade.php), és csak akkor látszik, ha a választott módhoz kell cím –
    ezt a lap alján lévő wsUpdateShippingAddress() intézi (partials/scripts.blade.php).
--}}
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-primary text-white font-weight-bold h5">{{ __('webshop::checkout.shipping.title') }}</div>
    <div class="card-body">
        @if($wsShippingEnabled)
            @error('shipping_method') <div class="alert alert-danger py-1 mb-2">{{ $message }}</div> @enderror

            {{-- A vásárló előbb a kézbesítés módját választja, és csak azon belül a
                 futárszolgálatot – így nem egy hosszú, vegyes listából kell
                 választania. Egytagú csoportnál nincs alválasztás. --}}
            @php
                // Nincs előre kijelölt mód (2026-12-03): a vásárló maga választ, és csak utána kérünk
                // szállítási címet. Kivétel, ha egyetlen mód van (nincs miből választani), vagy ha a projekt
                // visszakapcsolta az előre kijelölést (config: checkout_preselect_shipping) – ekkor az első
                // csoport első módja, nem a providerek regisztrációs sorrendje szerinti első.
                $wsDefaultMethod = null;
                if (count($shippingMethods) === 1 || config('webshop.checkout_preselect_shipping', false)) {
                    $wsFirstGroup = reset($shippingGroups);
                    $wsDefaultMethod = array_key_first($wsFirstGroup['methods'] ?? $shippingMethods);
                }

                $wsSelectedMethod = (string) old('shipping_method', $wsDefaultMethod);
                $wsSelectedGroup = null;
                foreach (($shippingGroups ?? []) as $wsKind => $wsGroup) {
                    if (array_key_exists($wsSelectedMethod, $wsGroup['methods'])) {
                        $wsSelectedGroup = $wsKind;
                        break;
                    }
                }
            @endphp

            <div class="form-group mb-0 ws-shipping-groups">
                @foreach(($shippingGroups ?? []) as $wsKind => $wsGroup)
                    <div class="custom-control custom-radio mb-2">
                        <input type="radio" name="shipping_group" id="sg_{{ $wsKind }}" value="{{ $wsKind }}"
                               class="custom-control-input js-ws-shipping-group"
                               {{ $wsSelectedGroup === $wsKind ? 'checked' : '' }} required>
                        <label class="custom-control-label fw-600" for="sg_{{ $wsKind }}">{{ $wsGroup['label'] }}</label>
                    </div>

                    <div class="js-ws-shipping-methods pl-4 mb-3" data-group="{{ $wsKind }}"
                         @if($wsSelectedGroup !== $wsKind || count($wsGroup['methods']) < 2) style="display:none;" @endif>
                        @foreach($wsGroup['methods'] as $code => $label)
                            <div class="custom-control custom-radio mb-1">
                                <input type="radio" name="shipping_method" id="sm_{{ $code }}" value="{{ $code }}"
                                    class="custom-control-input ws-shipping-radio @error('shipping_method') is-invalid @enderror"
                                    {{ $wsSelectedMethod === $code ? 'checked' : '' }}>
                                <label class="custom-control-label" for="sm_{{ $code }}">
                                    {{ $label }}
                                    @if($wsPricesVisible && isset($shippingRates[$code]))
                                        <span class="text-muted small ml-1">({{ $shippingRates[$code] > 0 ? WsFormat::money($shippingRates[$code]) : __('webshop::checkout.shipping.free') }})</span>
                                    @endif
                                </label>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>

            <script>
                (function () {
                    var groups = document.querySelectorAll('.js-ws-shipping-group');
                    if (!groups.length) {
                        return;
                    }

                    function applyGroup(kind) {
                        var current = null;

                        document.querySelectorAll('.js-ws-shipping-methods').forEach(function (block) {
                            var isCurrent = block.getAttribute('data-group') === kind;
                            var radios = block.querySelectorAll('input[name="shipping_method"]');

                            // Egytagú csoportnál nincs mit választani, ezért nem is mutatjuk
                            block.style.display = (isCurrent && radios.length > 1) ? 'block' : 'none';

                            if (isCurrent) {
                                current = block;
                            }
                        });

                        if (!current) {
                            return;
                        }

                        var already = current.querySelector('input[name="shipping_method"]:checked');
                        var target = already || current.querySelector('input[name="shipping_method"]');

                        if (target) {
                            target.checked = true;
                            // A programozott beállítás nem vált ki change eseményt, a többi
                            // logika (cím elrejtése, átvevőpont-választó, helyszíni fizetés,
                            // összesítő) viszont erre figyel – ezért kézzel küldjük el.
                            target.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    }

                    groups.forEach(function (input) {
                        input.addEventListener('change', function () {
                            applyGroup(input.value);
                        });
                    });

                    var checked = document.querySelector('.js-ws-shipping-group:checked');
                    if (checked) {
                        applyGroup(checked.value);
                    }
                })();
            </script>

            {{-- Átvevőpont-választók: mindegyik csak akkor jelenik meg,
                 ha az adott mód elérhető és ki van választva. --}}
            @if(isset($glsParcelShopCode) && array_key_exists($glsParcelShopCode, $shippingMethods))
                @include('site.webshop.checkout.partials.gls-parcel-shop')
            @endif
            @if(isset($foxpostCode) && array_key_exists($foxpostCode, $shippingMethods))
                @include('site.webshop.checkout.partials.foxpost-apm')
            @endif
        @endif
    </div>
</div>
