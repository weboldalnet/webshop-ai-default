/*
    Többszöri betöltésre is biztonságos (2026-11-27): egy projekt layoutja maga is behúzhatja a fájlt, a webshop-oldal
    pedig még egyszer — a `const` ilyenkor SyntaxError-t dobott, és az eseménykezelők duplán kötődtek volna. A második
    betöltés az elsőként felépített objektumot tartja meg, az init() pedig egyszer fut.
*/
var WebshopSite = window.WebshopSite || {
    currentUrl: null,

    init: function() {
        if (this.initialized) return;
        this.initialized = true;

        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
        });

        this.initCart();
        this.initCompare();
        this.initGallery();
        this.initReviewStars();
        this.initReviewSubmit();
        this.initOther();
    },

    initCart: function() {
        const self = this;

        // Kosárba rakás
        $(document).on('click', '.js-add-to-cart', function() {
            const btn = $(this);
            const id = btn.data('id');
            const qty = btn.data('with-qty') ? $('.js-quantity-select').val() : 1;
            // Ha a gomb a related modalban van, ne nyissunk újabb modalt
            const showRelatedModal = btn.closest('#relatedProductsModal').length === 0;
            /*
                A termékoldal soronkénti termékmezői (pl. felirat a tortára) — csak a termékoldal gombja küldi, és a
                line_fields_page jelzi a szervernek, hogy a mezők itt vannak: választás nélkül is a mező alatti hibát
                adja, nem irányít át (üres line_options-szel eddig ugyanerre a lapra töltött újra).
            */
            const withLineFields = btn.data('with-qty') && $('.js-line-fields').length > 0;
            const lineFields = withLineFields ? $.extend({ line_fields_page: 1 }, self.collectLineFields()) : {};

            btn.prop('disabled', true);
            self.clearLineFieldErrors();

            $.post(WebshopSite.url('/cart/add'), $.extend({
                product_id: id,
                quantity: qty,
                show_related_modal: showRelatedModal ? 1 : 0
            }, lineFields), function(res) {
                btn.prop('disabled', false).find('.fa-spinner').remove();

                /*
                    A számlálót SIKERTELEN kérésnél is frissítjük: a szerver a kosár
                    tényleges állapotát küldi vissza, és ha egy másik lapon időközben
                    változott, itt kell helyre állnia.
                */
                $('.js-cart-count').text(res.count);

                // Kötelező termékmezős termék a kártyáról: a termékoldalon tölthető ki. Az éppen nyitott lapra nem
                // navigálunk (az csak csendes újratöltés lenne): ilyenkor a hiba itt jelenik meg.
                if (res.redirect_url && !self.isCurrentPage(res.redirect_url)) {
                    window.location.href = res.redirect_url;
                    return;
                }

                /*
                    Termékmező-hiba (H12, 2026-11-30): a hiba a mező alatt jelenik meg (görgetéssel), toast nem kell
                    mellé — ugyanaz a szöveg kétszer, mobilon a tartalmat takarva. Toast csak akkor, ha a lapon nincs
                    a hibás mező (pl. árnyékolt termékoldal mezők nélkül), különben a vásárló nem látná a hibát.
                */
                const fieldErrorsShown = res.field_errors ? self.showLineFieldErrors(res.field_errors) : false;

                if (!res.success) {
                    // Elutasítás (elfogyott termék). Enélkül a gomb némán nem csinál
                    // semmit, és a vásárló nem tudja meg, miért.
                    if (!fieldErrorsShown) {
                        self.showToast(res.level || 'error', res.message);
                    }
                    return;
                }

                self.updateCartDropdown();

                if (res.related_html) {
                    $('#related-products-modal-container').remove();
                    $('body').append('<div id="related-products-modal-container">' + res.related_html + '</div>');
                    $('#relatedProductsModal').modal('show');

                    /*
                        A készlet miatti mennyiség-vágásról a modal MELLETT is
                        szólni kell: ez nem a "sikerült" visszajelzés, hanem egy
                        eltérés attól, amit a vásárló kért.
                    */
                    if (res.level && res.level !== 'success') {
                        self.showToast(res.level, res.message);
                    }
                } else {
                    self.showToast(res.level || 'success', res.message);
                }
            });
        });

        // Kosár dropdown megnyitáskor frissítés
        $('.ws-cart-button').on('click', function() {
            self.updateCartDropdown();
        });

        // Törlés a kosárból
        $(document).on('click', '.js-remove-cart-item', function() {
            if (!confirm(self.t('confirm_remove_cart_item', 'Biztosan törli a terméket a kosárból?'))) return;
            // a sor kulcsa (mezők nélküli sornál a termékazonosító); a régi szerver a product_id-t olvassa
            const id = $(this).data('id');
            const reload = $(this).data('reload');

            $.ajax({
                url: WebshopSite.url('/cart/remove'),
                type: 'DELETE',
                data: { line_key: id, product_id: id },
                success: function(res) {
                    if (res.success) {
                        $('.js-cart-count').text(res.count);
                        if (reload) {
                            location.reload();
                        } else {
                            self.updateCartDropdown();
                        }
                    }
                }
            });
        });
    },

    updateCartDropdown: function() {
        $.get(WebshopSite.url('/cart/dropdown'), function(res) {
            if (res.success) {
                $('.js-cart-dropdown').html(res.html);
                $('.js-cart-count').text(res.count);
            }
        });
    },

    /*
        Soronkénti termékmezők (termékoldal, .js-line-fields): a kitöltött értékek line_options[mezőazonosító]
        kulcsokkal. A jelölő csak bepipálva, a választó csak a kiválasztott opcióval megy el.
    */
    collectLineFields: function() {
        const data = {};
        $('.js-line-fields').find('input, select, textarea').each(function() {
            const field = $(this);
            if (!field.attr('name') || field.prop('disabled')) return;
            if ((field.is(':checkbox') || field.is(':radio')) && !field.is(':checked')) return;
            data[field.attr('name')] = field.val();
        });
        return data;
    },

    isCurrentPage: function(url) {
        try {
            const target = new URL(url, window.location.href);
            const path = function(p) { return p.replace(/\/+$/, ''); };
            return target.origin === window.location.origin && path(target.pathname) === path(window.location.pathname);
        } catch (e) {
            return false;
        }
    },

    // Osztálycsere, nem `hidden`: a .invalid-feedback csak .d-block-kal látszik a jelölő- és rádiócsoportoknál is
    clearLineFieldErrors: function() {
        $('.js-line-field-error').removeClass('d-block').text('');
        $('.js-line-fields .is-invalid').removeClass('is-invalid');
    },

    showLineFieldErrors: function(errors) {
        let first = null;
        $.each(errors, function(fieldId, message) {
            const wrap = $('.js-line-field[data-field-id="' + fieldId + '"]');
            wrap.find('.js-line-field-error').text(message).addClass('d-block');
            wrap.find('input, select, textarea').addClass('is-invalid');
            first = first || wrap.get(0);
        });

        // A mobil ragadós Kosárba-sávról indítva a mezők a képernyőn kívül lehetnek: az első hibáshoz görgetünk
        if (first) {
            const rect = first.getBoundingClientRect();
            if (rect.top < 80 || rect.bottom > window.innerHeight - 80) {
                first.scrollIntoView({behavior: 'smooth', block: 'center'});
            }
        }

        // megjelent-e legalább egy hiba a lapon (az add-to-cart ág ettől függően ad toastot)
        return !!first;
    },

    initCompare: function() {
        const self = this;
        $(document).on('click', '.js-add-to-compare', function() {
            const id = $(this).data('id');
            $.post(WebshopSite.url('/compare/add'), { product_id: id }, function(res) {
                if (res.success) {
                    $('.js-compare-count').text(res.count);
                    self.updateCompareDropdown();
                    self.showToast('success', res.message);
                } else {
                    self.showToast('error', res.message);
                }
            });
        });

        // Kosár dropdown megnyitáskor frissítés
        $('.ws-compare-button').on('click', function() {
            self.updateCompareDropdown();
        });

        $(document).on('click', '.js-remove-compare-item', function() {
            const id = $(this).data('id');
            const reload = $(this).data('reload');
            $.ajax({
                url: WebshopSite.url('/compare/remove'),
                type: 'DELETE',
                data: { product_id: id },
                success: function(res) {
                    if (res.success) {
                        $('.js-compare-count').text(res.count);
                        if (reload) {
                            location.reload();
                        } else {
                            self.updateCompareDropdown();
                        }
                    }
                }
            });
        });
    },

    updateCompareDropdown: function() {
        $.get(WebshopSite.url('/compare/dropdown'), function(res) {
            if (res.success) {
                $('.js-compare-dropdown').html(res.html);
                $('.js-compare-count').text(res.count);
            }
        });
    },

    initProductList: function(apiUrl, options = {}) {
        const self = this;
        this.currentUrl = apiUrl;
        this.currentPage = 1;
        this.categoryKey = options.category_key || null;

        const defaultSort = options.sort || 'newest';
        const defaultPerPage = options.per_page || '30';
        const defaultViewMode = options.view_mode || 'card';
        

        // Alapértelmezett állapot beállítása a UI-on
        $('.js-sort-select').val(defaultSort);
        $('.js-per-page-select').val(defaultPerPage);
        $('.js-view-mode').removeClass('active');
        $(`.js-view-mode[data-mode="${defaultViewMode}"]`).addClass('active');

        // Nézet mód betöltése localStorage-ból (felülírja az alapértelmezettet)
        const savedViewMode = localStorage.getItem('ws_view_mode');
        if (savedViewMode) {
            $('.js-view-mode').removeClass('active');
            $(`.js-view-mode[data-mode="${savedViewMode}"]`).addClass('active');
        }

        const loadProducts = (isInitialLoad = false) => {
            const formData = $('#ws-filter-form').serializeArray();
            const sort = $('.js-sort-select').val();
            const perPage = $('.js-per-page-select').val();
            const viewMode = $('.js-view-mode.active').data('mode') || defaultViewMode;
            const page = self.currentPage || 1;

            // Nézet mód mentése
            localStorage.setItem('ws_view_mode', viewMode);

            let beautyParams = [];

            // Szűrők feldolgozása
            formData.forEach(item => {
                if (item.value) {
                    if (item.name.startsWith('f[')) {
                        // f[catId][] = propId -> {slug}-f{propId}
                        let $input = $(`input[name="${item.name}"][value="${item.value}"]`);
                        let slug = $input.data('slug') || '';
                        beautyParams.push((slug ? slug + '-' : '') + 'f' + item.value);
                    } else if (item.name.startsWith('n[')) {
                        // n[catId][min/max] -> n{catId}min-{val}
                        let match = item.name.match(/n\[(\d+)\]\[(min|max)\]/);
                        if (match) {
                            beautyParams.push('n' + match[1] + match[2] + '-' + item.value);
                        }
                    } else if (/^[a-z][a-z0-9_]*$/i.test(item.name) && /^[^;\/?#]+$/.test(item.value)) {
                        // saját szűrő egyszerű névvel (pl. price_min, Catalog\WebshopCatalog): ;price_min-1000 — a szerver
                        // parseBeautyUrl-je visszafejti, így a szűrt lista linkje megosztható és visszatölthető
                        beautyParams.push(item.name + '-' + encodeURIComponent(item.value));
                    }
                }
            });

            // Egyéb paraméterek, csak ha nem alapértelmezettek
            if (sort && sort !== defaultSort) beautyParams.push('sort-' + sort);
            if (perPage && perPage !== defaultPerPage) beautyParams.push('per_page-' + perPage);
            if (viewMode && viewMode !== defaultViewMode) beautyParams.push('view_mode-' + viewMode);
            if (page > 1) beautyParams.push('page-' + page);

            let path = window.location.pathname.split(';')[0];
            let pathParts = path.split('/');
            let lastPart = pathParts[pathParts.length - 1];

            // Ha van categoryKey, akkor az utolsó részt lecseréljük rá (ha még nem az)
            if (self.categoryKey && lastPart !== self.categoryKey) {
                pathParts[pathParts.length - 1] = self.categoryKey;
                path = pathParts.join('/');
            }

            let newUrl = path;
            if (beautyParams.length > 0) {
                newUrl += ';' + beautyParams.join(';');
            }

            $('#product-list-container').css('opacity', 0.5);

            // AJAX híváshoz a normál formátumot használjuk a kompatibilitás miatt
            // Fontos: a view_mode-ot mindig elküldjük, hogy a szerver a megfelelő template-et adja vissza
            let queryData = {};
            formData.forEach(item => {
                if (item.value) {
                    if (item.name.endsWith('[]')) {
                        let name = item.name;
                        if (!queryData[name]) queryData[name] = [];
                        queryData[name].push(item.value);
                    } else {
                        queryData[item.name] = item.value;
                    }
                }
            });
            queryData.sort = sort;
            queryData.per_page = perPage;
            queryData.view_mode = viewMode;
            if (page > 1) queryData.page = page;

            $.get(this.currentUrl, queryData, function(res) {
                $('#product-list-container').html(res.html).css('opacity', 1);
                $('#pagination-container').html(res.pagination);

                /*
                    A KEZDŐ betöltés csak SZINKRONIZÁL: az oldal már ezzel az állapottal
                    töltődött be, ezért replaceState kell. Korábban itt is pushState volt,
                    ami egy FELESLEGES második history bejegyzést hozott létre ugyanarra az
                    állapotra - emiatt a böngésző Vissza gombja először "nem csinált semmit",
                    és csak a második kattintásra hagyta el az oldalt.
                */
                if (isInitialLoad) {
                    window.history.replaceState({path: newUrl}, '', newUrl);
                } else {
                    window.history.pushState({path: newUrl}, '', newUrl);
                }
            });
        };

        $(document).on('change', '.js-filter-input, .js-sort-select, .js-per-page-select', function() {
            self.currentPage = 1; // Szűréskor vissza az első oldalra
            loadProducts();
        });

        $(document).on('click', '.js-view-mode', function() {
            $('.js-view-mode').removeClass('active');
            $(this).addClass('active');
            loadProducts();
        });

        $(document).on('click', '.js-pagination-link', function(e) {
            e.preventDefault();
            self.currentPage = $(this).data('page');
            loadProducts();
            $('html, body').animate({ scrollTop: $(".ws-toolbar").offset().top - 100 }, 500);
        });

        $(document).on('click', '.js-filter-clear', function() {
            const $form = $('#ws-filter-form');
            $form.find('input[type="checkbox"], input[type="radio"]').prop('checked', false);
            $form.find('input[type="number"], input[type="text"]').val('');
            self.currentPage = 1;
            loadProducts();
        });

        // Kezdő állapot szinkronizálása az URL-ből
        const initialParams = window.location.pathname.split(';');
        initialParams.forEach(p => {
            if (p.startsWith('page-')) self.currentPage = parseInt(p.split('-')[1]);
            if (p.startsWith('sort-')) $('.js-sort-select').val(p.split('-')[1]);
            if (p.startsWith('per_page-')) $('.js-per-page-select').val(p.split('-')[1]);
            if (p.startsWith('view_mode-')) {
                const vm = p.split('-')[1];
                $('.js-view-mode').removeClass('active');
                $(`.js-view-mode[data-mode="${vm}"]`).addClass('active');
            }
        });

        loadProducts(true); // Kezdő betöltés (replaceState, nem push)

        /*
            Vissza/Előre gomb a szűrt állapotok között. Enélkül a böngésző csak az
            URL-t állította vissza, a terméklista viszont változatlan maradt.
            Teljes újratöltés, mert a szerver a ;-es URL-ből maga visszaállítja a
            szűrőket - a JS oldali visszafejtés a szűrő-jelölőnégyzetekre nincs megírva.
        */
        window.addEventListener('popstate', function () {
            window.location.reload();
        });
    },

    initGallery: function() {
        $(document).on('click', '.js-thumb', function() {
            $('.js-thumb').removeClass('active border-primary');
            $(this).addClass('active border-primary');
            let wsMainImg = $('#ws-main-img');
            wsMainImg.attr('src', $(this).data('src'));
            wsMainImg.closest('a').attr('href', $(this).data('src'));
            createGallery();
        });
    },

    initReviewStars: function() {
        $(document).on('mouseenter', '.js-star-input', function() {
            const rating = $(this).data('rating');
            $('.js-star-input').each(function() {
                if ($(this).data('rating') <= rating) {
                    $(this).removeClass('fa-regular').addClass('fa-solid');
                } else {
                    $(this).removeClass('fa-solid').addClass('fa-regular');
                }
            });
        }).on('mouseleave', '.ws-rating-input', function() {
            const selected = $('#ws-rating-value').val();
            $('.js-star-input').each(function() {
                if (selected && $(this).data('rating') <= selected) {
                    $(this).removeClass('fa-regular').addClass('fa-solid');
                } else {
                    $(this).removeClass('fa-solid').addClass('fa-regular');
                }
            });
        }).on('click', '.js-star-input', function() {
            $('#ws-rating-value').val($(this).data('rating'));
        });
    },

    initReviewSubmit: function() {
        $('#ws-review-form').on('submit', function(e) {
            e.preventDefault();
            if (!$('#ws-rating-value').val()) { alert(WebshopSite.t('review_rating_required', 'Kérjük, válasszon értékelést!')); return; }

            const form = $(this);
            const btn = form.find('button[type="submit"]');
            btn.prop('disabled', true).prepend('<i class="fa fa-spinner fa-spin mr-2"></i>');

            $.post(WebshopSite.url('/reviews'), form.serialize(), function(res) {
                if (res.success) {
                    alert(res.message);
                    $('#reviewModal').modal('hide');
                    location.reload();
                }
            }).fail(function(err) {
                btn.prop('disabled', false).find('.fa-spinner').remove();
                // Validációs hiba (pl. a vásárlás nem igazolható): a szerver üzenetét mutatjuk
                var errors = err.responseJSON && err.responseJSON.errors;
                var firstError = errors ? errors[Object.keys(errors)[0]] : null;
                alert(firstError ? [].concat(firstError)[0] : WebshopSite.t('review_save_error', 'Hiba történt a mentés során. Kérjük, ellenőrizze az adatokat!'));
            });
        });
    },

    /*
        A PHP WsFormat::money() párja. A formátum és az ezres elválasztó az oldal nyelvén
        a window.wsI18n-ből jön (site.webshop.partials.js-i18n); ha az nincs az oldalon, magyarul.
    */
    huf: function(amount) {
        const i18n = window.wsI18n || {};
        const separator = typeof i18n.thousands_separator === 'string' ? i18n.thousands_separator : ' ';
        const number = Math.round(amount).toString().replace(/\B(?=(\d{3})+(?!\d))/g, separator);

        return (i18n.money || ':amount Ft').replace(':amount', number);
    },

    /* Felületi szöveg az oldal nyelvén (window.wsI18n), tartalékként a magyar szöveg */
    t: function(key, fallback) {
        const i18n = window.wsI18n || {};

        return typeof i18n[key] === 'string' ? i18n[key] : fallback;
    },

    /*
        Webshop-végpont az oldal nyelvén: url('/cart/add') → /webshop/cart/add, angolul /en/webshop/cart/add.
        A nyelvi végpont a kosár-lenyílót, a kapcsolódó termékek modalját és az üzeneteket is az oldal nyelvén adja.
    */
    url: function(path) {
        const i18n = window.wsI18n || {};

        return (typeof i18n.base_url === 'string' ? i18n.base_url : '/webshop') + path;
    },

    /*
        Kosársorok mennyiség-léptetője (+/−): a pénztár kosár-blokkja és a kosároldal (DJ 8) közös kezelője.
        Egy lapon egyszer hívandó (a pénztáron az initCheckout hívja).
    */
    initCartQuantity: function() {
        const self = this;
        $(document).on('click', '.js-qty-plus, .js-qty-minus', function() {
            const id = $(this).data('id');
            const input = $(`.js-qty-input[data-id="${id}"]`);
            let val = parseInt(input.val());

            if ($(this).hasClass('js-qty-plus')) val++;
            else val--;

            if (val < 1) return;

            input.val(val);
            $.post(WebshopSite.url('/cart/update'), { line_key: id, product_id: id, quantity: val }, function(res) {
                if (!res.success) {
                    return;
                }

                /*
                    A mezőt a SZERVER által elfogadott értékre állítjuk vissza.

                    Fentebb optimistán a kért mennyiséget írtuk bele, hogy a kattintás
                    azonnal látszódjon – de ha a készlet kevesebbet enged, a mező
                    hazudna: a vásárló 7 db-ot látna, miközben 5 db ára szerepel az
                    összegben. A figyelmeztetést is meg kell mutatni, különben a
                    számnak csak "magától" visszaugrik az értéke.
                */
                if (res.quantity != null) {
                    input.val(res.quantity);

                    if (res.level === 'warning' && res.message) {
                        self.showToast('warning', res.message);
                    }
                }

                /*
                    NINCS location.reload().

                    Korábban itt egy teljes oldalújratöltés volt, ami a PÉNZTÁRON
                    kitörölte a már kitöltött űrlapot (név, e-mail, szállítási cím,
                    megjegyzés, kérdőív, elfogadó pipák). A szerver most visszaadja
                    az újraszámolt összegeket, így elég a DOM-ot frissíteni.
                */
                if (res.item_total != null) {
                    $(`.js-item-total[data-id="${id}"]`).text(self.huf(res.item_total));
                }

                $('.js-cart-total').text(self.huf(res.total));
                $('.js-cart-count').text(res.count);

                // A pénztári összesítő a saját scriptjében frissül – ott tudja a
                // szállítási díjat, az utánvétet és a kupont is.
                $(document).trigger('ws:cart-updated', [res]);
            });
        });
    },

    initCheckout: function() {
        const self = this;
        this.initCartQuantity();

        // Billing collapse kezelés
        const toggleBillingRequired = (isChecked) => {
            const collapse = $('.js-billing-collapse');
            const inputs = collapse.find('.js-billing-required');

            if (isChecked) {
                collapse.collapse('hide');
                inputs.prop('required', false);
            } else {
                collapse.collapse('show');
                inputs.prop('required', true);
            }
        };

        $(document).on('change', '.js-billing-same-as-shipping', function() {
            toggleBillingRequired($(this).is(':checked'));
        });
    },

    initOther: function() {
        $(document).ready(function () {
            $('.js-category-dropdown').on('show.bs.dropdown', function () {
                $(this).closest('.category-row').addClass('visible');
            });

            $('.js-category-dropdown').on('hide.bs.dropdown', function () {
                $(this).closest('.category-row').removeClass('visible');
            });

            $('.js-show-filter-btn').on('click', function () {
                $('.ws-filter-sidebar').toggleClass('show');
                $('body').toggleClass('overflow-hidden');
            });

            $('.ws-filter-sidebar').on('click', function (e) {
                if (!$(e.target).closest('.ws-filter-box').length) {
                    $(this).removeClass('show');
                    $('body').toggleClass('overflow-hidden');
                }
            });
        });
    },

    showToast: function(type, message) {
        // Három szint: siker, figyelmeztetés (a kérés teljesült, de nem úgy,
        // ahogy a vásárló kérte) és hiba.
        const alertClass = type === 'success' ? 'alert-success' : (type === 'warning' ? 'alert-warning' : 'alert-danger');
        const icon = type === 'success' ? 'fa-check-circle' : (type === 'warning' ? 'fa-triangle-exclamation' : 'fa-exclamation-circle');
        const $toast = $('<div class="alert ' + alertClass + ' alert-dismissible fade show ws-site-toast" role="alert">' +
            '<i class="fa ' + icon + ' mr-2"></i> ' + message +
            '<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button></div>');

        $('.ws-site-toast').remove(); // Csak egy toast legyen egyszerre
        $('body').append($toast);
        setTimeout(function () { $toast.alert('close'); }, 5000);
    }
};

$(function() {
    WebshopSite.init();
});
