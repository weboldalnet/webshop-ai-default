{{-- Termékoldal › másodlagos galéria (oldal széles) (2026-11-27: szakasz, WebshopProductPage). A termékoldal összes változóját látja. --}}
{{-- MÁSODLAGOS GALÉRIA — oldal széles, vízszintesen görgethető sáv.

     Miért nem kártyában, egy rácsban, apró bélyegképekkel (ahogy korábban volt):
     a másodlagos galéria a termék hangulatképeit hordozza, azoknak nagynak kell
     lenniük, különben semmit nem adnak hozzá. Ezért a profi boltok mintája:
     a képek a lap teljes szélességében, egy magas filmszalagban futnak, és
     vízszintesen görgethetők — a rács ehhez képest minden képet összenyomna.

     A cím a rendes tartalom-konténerben marad, hogy a többi szekciócímmel
     egy vonalban álljon; csak maga a szalag fut ki a széléig.

     A .scroll-container / .scroll-wrapper / .scroll-row-list a projekt SAJÁT
     görgetőmintája (public/js/section.js), tehát a nyilak, a léptetés és a
     nyilak elrejtése a széleken külön JS nélkül működik. A section.js minden
     site-oldalon be van töltve, ezen is.

     KÉPMÉRET: itt szándékosan a NAGY kép megy ki ($img->image, 1000 px), nem a
     bélyegkép ($img->image_thumb, 150 px) — ekkora megjelenítésnél a bélyegkép
     látványosan pixeles lenne. A loading="lazy" tartja kordában a letöltést.

     A .gallery osztály a baguetteBox-nak szól (public/js/header.js indítja
     minden .gallery elemre), így a képek nagyításra ugyanúgy megnyílnak. --}}
@if(($ws['product_extra_gallery_enabled'] ?? 'false') === 'true' && $product->secondaryGalleryImages->isNotEmpty())
    @php($wsGalleryTitle = trim($ws['product_extra_gallery_title'] ?? ''))

    <section class="ws-extra-gallery py-0 my-0">
        {{-- Cím nélkül a KONTÉNER SEM kerül ki, nem csak a szöveg: egy üres
             címsor a saját alsó margójával és a konténer belső térközével
             ugyanúgy hézagot hagyna a képsáv fölött, csak épp láthatatlanul.
             Az admin így tudja cím nélkül is használni a galériát. --}}
        @if($wsGalleryTitle !== '')
            <div class="container-xl container-fluid">
                <h2 class="font-weight-bold mb-3 text-center ws-extra-gallery-title">
                    {{ $wsGalleryTitle }}
                </h2>
            </div>
        @endif

        <div class="scroll-container ws-extra-gallery-scroll">
            <div class="scroll-wrapper">
                <div class="scroll-row-list d-flex gallery">
                    @foreach($product->secondaryGalleryImages as $img)
                        <a href="{{ $img->image }}" class="ws-extra-gallery-item">
                            <img src="{{ $img->image }}"
                                 alt="{{ $img->alt ?: $product->name }}"
                                 loading="lazy">
                        </a>
                    @endforeach
                </div>
            </div>

            <span class="scroll-left default-arrows carousel-arrows left" aria-label="{{ __('webshop::product.show.gallery_prev') }}">
                <i class="fa fa-arrow-left"></i>
            </span>
            <span class="scroll-right default-arrows carousel-arrows right" aria-label="{{ __('webshop::product.show.gallery_next') }}">
                <i class="fa fa-arrow-right"></i>
            </span>
        </div>
    </section>
@endif
