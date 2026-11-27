{{-- Beszúrási pont a termékoldalon (WebshopProductPage::slot, 2026-11-27); $wsSlot: a pont neve. Üresen nem ír ki semmit. --}}
@foreach(\Weboldalnet\WebshopAiDefault\Catalog\WebshopProductPage::slotViews($wsSlot, $product ?? null) as $wsSlotView)
    @include($wsSlotView)
@endforeach
