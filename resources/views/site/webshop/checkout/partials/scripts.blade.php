{{-- Pénztár: a lap összes dinamikus viselkedése egy helyen --}}
@include('site.webshop.partials.js-i18n')
<script src="/packages/webshop/site/js/webshop-site.js"></script>

@include('site.webshop.partials.tracking-scripts', ['pageType' => 'checkout'])

<script>
    $(function() {
        WebshopSite.initCheckout();

        @if($onSitePaymentEnabled)
        // "Fizetés a helyszínen" dinamikus megjelenítés személyes átvételnél
        function wsUpdateOnSitePayment() {
            var selectedShipping = $('input[name="shipping_method"]:checked').val();
            var onSiteOption = $('#ws-on-site-payment-option');
            var onSiteRadio = $('#pm_on_site');

            if (selectedShipping === 'pickup') {
                onSiteOption.show();
            } else {
                onSiteOption.hide();
                if (onSiteRadio.is(':checked')) {
                    // Ha a helyszíni fizetés volt kiválasztva, de már nem személyes
                    // átvétel, töröljük. A change kiváltása azért kell, hogy az
                    // összesítő is kövesse a fizetési mód cseréjét.
                    $('input[name="payment_method"]').first().prop('checked', true).trigger('change');
                }
            }
        }
        $('input.ws-shipping-radio').on('change', wsUpdateOnSitePayment);
        // Oldal betöltésekor is ellenőrizzük
        wsUpdateOnSitePayment();
        @endif

        // Van-e választható szállítási mód, amelyikből a vásárló még egyet sem választott
        function wsShippingMethodMissing() {
            var methods = $('input[type="radio"][name="shipping_method"]');
            return methods.length > 0 && !methods.is(':checked');
        }

        // Szállítási cím: csak a vásárló címére szállító, már kiválasztott módnál látszik és kötelező
        function wsUpdateShippingAddress() {
            var selectedShipping = $('input[name="shipping_method"]:checked').val();
            var shippingBlock = $('#ws-shipping-address-block');
            var billingSameBlock = $('#billingSameAsShipping').closest('.custom-control');
            var billingCollapse = $('.js-billing-collapse');
            // a számlázási mezők felső térköze csak a látható „Megegyezik…” jelölő alatt kell
            var billingFields = billingCollapse.find('.js-billing-fields');

            // Provider-független: minden átvevőpontos módnál a csomag az
            // átvevőpontra megy, nem a vásárló címére.
            var parcelShopCodes = @json($parcelShopCodes ?? []);
            var noOwnAddress = (selectedShipping === 'pickup')
                || (parcelShopCodes.indexOf(selectedShipping) !== -1);

            var needsAddress = !noOwnAddress && !wsShippingMethodMissing();
            shippingBlock.toggle(needsAddress);
            shippingBlock.find('.ws-shipping-address-input').prop('required', needsAddress);

            if (noOwnAddress) {
                // Nincs saját szállítási cím, kötelező a számlázási cím
                billingSameBlock.hide();
                billingFields.removeClass('pt-3');
                $('#billingSameAsShipping').prop('checked', false);
                billingCollapse.addClass('show');
                billingCollapse.find('.js-billing-required').prop('required', true);
            } else {
                // Házhozszállítás: van szállítási cím, választható az azonos számlázási cím
                billingSameBlock.show();
                billingFields.addClass('pt-3');
                if ($('#billingSameAsShipping').is(':checked')) {
                    billingCollapse.removeClass('show');
                    billingCollapse.find('.js-billing-required').prop('required', false);
                } else {
                    billingCollapse.addClass('show');
                    billingCollapse.find('.js-billing-required').prop('required', true);
                }
            }
        }
        $('input.ws-shipping-radio').on('change', wsUpdateShippingAddress);
        wsUpdateShippingAddress();

        @if($wsPricesVisible)
        /*
            Tételes összesítő.

            A díjakat a szerver számolta ki minden szállítási módra, ugyanazzal a
            hívással, amivel a rendelés is készül (WebshopCommerceService::
            calculateShippingCost) – így a vásárlónak kiírt és a ténylegesen
            felszámított összeg nem térhet el egymástól.
        */
        var wsShippingRates = @json($shippingRates ?? []);
        var wsCodFee = {{ (float) ($codFee ?? 0) }};
        var wsCartTotal = {{ (float) $total }};

        // A WsFormat::money() PHP-helper párja (webshop::common.money és thousands_separator):
        // magyarul ezres tagolás szóközzel, „12 990 Ft”
        var wsMoneyFormat = @json(__('webshop::common.money'));
        var wsThousandsSeparator = @json(__('webshop::common.thousands_separator'));
        function wsHuf(amount) {
            var number = Math.round(amount).toString().replace(/\B(?=(\d{3})+(?!\d))/g, wsThousandsSeparator);
            return wsMoneyFormat.replace(':amount', function () { return number; });
        }

        // Az összesítő és a kuponbeváltás szövegei (webshop::checkout)
        var wsText = {
            free: @json(__('webshop::checkout.summary.free')),
            couponCodeRequired: @json(__('webshop::checkout.coupon.code_required')),
            couponActivated: @json(__('webshop::checkout.coupon.activated')),
            couponNotApplicable: @json(__('webshop::checkout.coupon.not_applicable')),
            couponCheckFailed: @json(__('webshop::checkout.coupon.check_failed'))
        };

        // Az aktivált kupon kedvezménye. A böngésző SOSEM számolja:
        // a szerver adja meg aktiváláskor, itt csak megjelenítjük és levonjuk.
        var wsCouponDiscount = 0;

        /*
            AZ ÖSSZESÍTŐT A SZERVER SZÁMOLJA (2026-11-27, WebshopTotalsService): a böngésző a választott szállítási és
            fizetési módot küldi, és a kapott sorokat rajzolja ki. Így a kiírt összeg pontosan az, amit a rendelés
            mentése is felszámít — a fizetési mód kedvezményével (pl. kártyás −5%) és a modulok díjaival együtt.
            A régi kliensoldali képlet (tételek + szállítás + utánvét − kupon) ezt már nem tudta volna követni.
        */
        var wsSummaryUrl = @json(WsUrl::route('site.webshop.checkout.summary'));
        var wsSummaryRequest = null;

        function wsUpdateSummary() {
            var shippingCode = $('input[name="shipping_method"]:checked').val() || '';
            var paymentCode = $('input[name="payment_method"]:checked').val() || '';

            if (wsSummaryRequest) {
                wsSummaryRequest.abort();
            }
            wsSummaryRequest = $.post(wsSummaryUrl, {
                shipping_method: shippingCode,
                payment_method: paymentCode,
                // a szállítási cím a körzetes díjhoz (saját kiszállítás irányítószám szerint)
                'shipping[zip]': $('[name="shipping[zip]"]').val() || '',
                'shipping[city]': $('[name="shipping[city]"]').val() || ''
            })
                .done(wsRenderSummary)
                .always(function () { wsSummaryRequest = null; });
        }

        function wsRenderSummary(res) {
            var cod = 0, coupon = 0, couponCode = null, extra = [];
            $.each(res.lines || [], function (i, line) {
                if (line.code === 'cod') {
                    cod += Number(line.amount);
                } else if (line.code === 'coupon') {
                    coupon -= Number(line.amount);
                    couponCode = line.coupon_code || couponCode;
                } else {
                    extra.push(line);
                }
            });

            wsCartTotal = Number(res.items) || 0;
            wsCouponDiscount = coupon;
            $('#ws-sum-items').text(wsHuf(wsCartTotal));
            // választott mód nélkül még nincs díj: „—”, nem „Ingyenes”
            $('#ws-sum-shipping').text(wsShippingMethodMissing() ? '—' : (Number(res.shipping) > 0 ? wsHuf(res.shipping) : wsText.free));

            $('#ws-sum-cod').text(wsHuf(cod));
            // Osztálycsere, nem hidden/display:none – a Bootstrap .d-flex
            // !important szabálya azokat felülírná, és a sor mégis látszana.
            $('#ws-sum-cod-row')
                .toggleClass('d-flex', cod > 0)
                .toggleClass('d-none', cod <= 0);

            $('#ws-sum-coupon').text('-' + wsHuf(coupon));
            if (couponCode) {
                $('#ws-sum-coupon-code').text(' (' + couponCode + ')');
            }
            $('#ws-sum-coupon-row')
                .toggleClass('d-flex', coupon > 0)
                .toggleClass('d-none', coupon <= 0);

            // A többi módosító sor (fizetési mód kedvezménye / felára, modulok díjai) a szerver feliratával
            var $extra = $('#ws-sum-extra').empty();
            $.each(extra, function (i, line) {
                var amount = Number(line.amount);
                var $row = $('<div class="d-flex flex-wrap justify-content-between py-2 border-top"></div>');
                $row.append($('<span></span>').text(line.label));
                $row.append($('<span class="font-weight-bold ws-nowrap"></span>')
                    .toggleClass('text-success', amount < 0)
                    .text((amount < 0 ? '-' : '') + wsHuf(Math.abs(amount))));
                $extra.append($row);
            });

            $('#ws-sum-total').text(wsHuf(res.total));
        }

        // Delegált kötés: a szállítási mód rádiói csoportváltáskor is cserélődhetnek
        $(document).on('change', 'input[name="shipping_method"], input[name="payment_method"], [name="shipping[zip]"], [name="shipping[city]"]', wsUpdateSummary);
        wsUpdateSummary();

        /*
            Kosár-mennyiség változás a pénztáron.

            A webshop-site.js már NEM tölti újra az oldalt (az kitörölte volna a
            kitöltött űrlapot), hanem ezt az eseményt küldi az új összegekkel.
            A kupon kedvezményét is a szerver adja: a kosár változásával az
            összege is változik, és akár érvénytelenné is válhat.
        */
        $(document).on('ws:cart-updated', function (event, response) {
            wsCartTotal = Number(response.total) || 0;
            $('#ws-sum-items').text(wsHuf(wsCartTotal));

            if (response.coupon) {
                wsCouponDiscount = Number(response.coupon.discount) || 0;

                if (response.coupon.code) {
                    $('#ws-sum-coupon-code').text('(' + response.coupon.code + ')');
                }

                // A kosár módosítása érvénytelenné tehette a kupont
                if (response.coupon.message) {
                    var $error = $('#ws-coupon-error');
                    $error.text(response.coupon.message).removeClass('d-none');
                    $('#ws-coupon-success').addClass('d-none');
                }
            }

            wsUpdateSummary();
        });

        /*
            Kuponbeváltás.

            A kód elküldése után a SZERVER adja vissza a kedvezményt; siker esetén
            modal ugrik fel, hiba esetén a dobozon belüli kompakt alert jelenik meg.
            Itt csak megjelenítünk – a rendelés végösszegét a szerver ugyanabból
            a forrásból számolja újra, ezért a kettő nem tud elcsúszni.
        */
        var $wsCouponInput = $('#ws-coupon-code');

        if ($wsCouponInput.length) {
            var $wsCouponButton = $('#ws-coupon-apply');
            var $wsCouponError = $('#ws-coupon-error');
            var $wsCouponSuccess = $('#ws-coupon-success');

            function wsHideCouponMessages() {
                $wsCouponError.addClass('d-none').text('');
                $wsCouponSuccess.addClass('d-none').text('');
            }

            function wsApplyCoupon() {
                var code = ($wsCouponInput.val() || '').trim();
                wsHideCouponMessages();

                if (!code) {
                    $wsCouponError.removeClass('d-none').text(wsText.couponCodeRequired);
                    return;
                }

                $wsCouponButton.prop('disabled', true);

                $.post($wsCouponInput.data('url'), { code: code })
                    .done(function (response) {
                        if (response.success) {
                            wsCouponDiscount = Number(response.discount) || 0;
                            $('#ws-sum-coupon-code').text(' (' + response.coupon_code + ')');
                            wsUpdateSummary();

                            $wsCouponSuccess.removeClass('d-none').text(
                                wsText.couponActivated.replace(/:(name|amount)/g, function (match, key) {
                                    return key === 'name' ? response.coupon_name : wsHuf(wsCouponDiscount);
                                })
                            );

                            $('#ws-coupon-modal-name').text(response.coupon_name || '');
                            $('#ws-coupon-modal-amount').text(wsHuf(wsCouponDiscount));
                            $('#wsCouponModal').modal('show');
                        } else {
                            // A szerver a sikertelen beváltásnál a session-t is törli,
                            // ezért a korábbi kedvezményt itt is elvesszük.
                            wsCouponDiscount = 0;
                            wsUpdateSummary();
                            $wsCouponError.removeClass('d-none').text(response.message || wsText.couponNotApplicable);
                        }
                    })
                    .fail(function () {
                        $wsCouponError.removeClass('d-none')
                            .text(wsText.couponCheckFailed);
                    })
                    .always(function () {
                        $wsCouponButton.prop('disabled', false);
                    });
            }

            $wsCouponButton.on('click', wsApplyCoupon);

            // Enterre is aktiváljon, de NE küldje el a rendelés-űrlapot
            $wsCouponInput.on('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    wsApplyCoupon();
                }
            });
        }
        @endif
    });
</script>
