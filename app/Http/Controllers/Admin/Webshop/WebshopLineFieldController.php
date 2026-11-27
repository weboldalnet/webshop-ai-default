<?php

namespace Weboldalnet\WebshopAiDefault\Http\Controllers\Admin\Webshop;

use App\Http\Controllers\Admin\AdminExtendedController;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Weboldalnet\WebshopAiDefault\Models\WebshopCategory;
use Weboldalnet\WebshopAiDefault\Models\WebshopLineField;
use Weboldalnet\WebshopAiDefault\Models\WebshopProduct;
use Weboldalnet\WebshopAiDefault\Services\Webshop\WebshopLineFieldService;
use Weboldalnet\WebshopAiDefault\Support\WebshopConnection;

/**
 * Termékmezők (2026-11-27): a vásárló a kosárba tételkor kitölti őket (pl. „Felirat a tortára”, „Új ballon / csere”).
 * Egy mező minden termékre, kategóriákra (az alkategóriáikkal együtt) vagy kiválasztott termékekre érvényes.
 */
class WebshopLineFieldController extends AdminExtendedController
{
    public function index()
    {
        return view('admin.webshop.line-fields.index', [
            'lineFields' => WebshopLineField::ordered()->withCount('options')->get(),
            'categoryNames' => WebshopCategory::pluck('name_singular', 'id'),
        ]);
    }

    public function create()
    {
        return view('admin.webshop.line-fields.create', $this->formData(null));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['sort_order'] = (WebshopLineField::max('sort_order') ?? 0) + 1;
        $data['is_active'] = true;

        $lineField = WebshopConnection::db()->transaction(function () use ($data, $request) {
            $lineField = WebshopLineField::create($data);
            $this->syncOptions($lineField, $request);

            return $lineField;
        });

        return redirect()->route('admin.webshop.line-fields.edit', $lineField)->with('success', 'Termékmező létrehozva.');
    }

    public function edit(WebshopLineField $lineField)
    {
        return view('admin.webshop.line-fields.edit', $this->formData($lineField->load('options')));
    }

    public function update(Request $request, WebshopLineField $lineField)
    {
        $data = $this->validated($request);

        WebshopConnection::db()->transaction(function () use ($lineField, $data, $request) {
            $lineField->update($data);
            $this->syncOptions($lineField, $request);
        });

        return redirect()->route('admin.webshop.line-fields.edit', $lineField)->with('success', 'Termékmező mentve.');
    }

    public function destroy(WebshopLineField $lineField)
    {
        //-> az opciók fordításai is menjenek (a modell törlése takarítja őket), a leadott rendelések pillanatképe marad
        $lineField->options->each->delete();
        $lineField->delete();

        if (request()->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Termékmező törölve.']);
        }

        return redirect()->route('admin.webshop.line-fields.index')->with('success', 'Termékmező törölve.');
    }

    public function toggleActive(Request $request)
    {
        $lineField = WebshopLineField::findOrFail($request->input('id'));
        $lineField->is_active = $request->input('is_active') === 'true' || $request->input('is_active') === true;
        $lineField->save();

        return response()->json(['success' => true, 'message' => 'Státusz frissítve.']);
    }

    public function sort(Request $request)
    {
        $order = 1;
        foreach ($request->input('orderedIds', []) as $id) {
            WebshopLineField::where('id', $id)->update(['sort_order' => $order++]);
        }

        return response()->json(['success' => true, 'message' => 'Sorrend mentve.']);
    }

    private function formData(?WebshopLineField $lineField): array
    {
        return [
            'lineField' => $lineField,
            'categories' => WebshopCategory::orderBy('sort_order')->orderBy('name_singular')->get(['id', 'parent_id', 'name_singular']),
            'products' => WebshopProduct::orderBy('name')->get(['id', 'name', 'sku']),
        ];
    }

    private function validated(Request $request): array
    {
        $request->validate([
            'label' => 'required|string|max:255',
            'type' => ['required', Rule::in(array_keys(WebshopLineField::TYPES))],
            'max_length' => 'nullable|integer|min:1|max:1000',
            'placeholder' => 'nullable|string|max:255',
            'help' => 'nullable|string|max:1000',
            'price_delta' => 'nullable|numeric|min:-1000000|max:1000000',
            'applies_to' => ['required', Rule::in([WebshopLineField::APPLIES_ALL, WebshopLineField::APPLIES_CATEGORIES, WebshopLineField::APPLIES_PRODUCTS])],
            'category_ids' => 'array|required_if:applies_to,' . WebshopLineField::APPLIES_CATEGORIES,
            'category_ids.*' => 'integer',
            'product_ids' => 'array|required_if:applies_to,' . WebshopLineField::APPLIES_PRODUCTS,
            'product_ids.*' => 'integer',
            'options' => 'array|required_if:type,' . WebshopLineField::TYPE_SELECT,
            'options.*.label' => 'required_if:type,' . WebshopLineField::TYPE_SELECT . '|nullable|string|max:255',
            'options.*.price_delta' => 'nullable|numeric|min:-1000000|max:1000000',
        ], [
            'label.required' => 'Add meg a mező címkéjét.',
            'category_ids.required_if' => 'Válassz legalább egy kategóriát.',
            'product_ids.required_if' => 'Válassz legalább egy terméket.',
            'options.required_if' => 'A választóhoz legalább egy opció kell.',
            'options.*.label.required_if' => 'Minden opciónak adj nevet.',
        ]);

        $type = $request->input('type');
        $appliesTo = $request->input('applies_to');

        return [
            'label' => trim($request->input('label')),
            'type' => $type,
            'is_required' => $request->boolean('is_required'),
            'max_length' => $type === WebshopLineField::TYPE_TEXT ? ($request->integer('max_length') ?: null) : null,
            'placeholder' => $type === WebshopLineField::TYPE_TEXT ? $request->input('placeholder') : null,
            'help' => $request->input('help'),
            'price_delta' => $type === WebshopLineField::TYPE_CHECKBOX ? (float) $request->input('price_delta', 0) : 0,
            'applies_to' => $appliesTo,
            'category_ids' => $appliesTo === WebshopLineField::APPLIES_CATEGORIES ? array_values(array_map('intval', (array) $request->input('category_ids', []))) : null,
            'product_ids' => $appliesTo === WebshopLineField::APPLIES_PRODUCTS ? array_values(array_map('intval', (array) $request->input('product_ids', []))) : null,
        ];
    }

    /** A választó opciói: a meglévők frissülnek, az újak létrejönnek, a kivettek törlődnek (a fordításukkal). */
    private function syncOptions(WebshopLineField $lineField, Request $request): void
    {
        if ($lineField->type !== WebshopLineField::TYPE_SELECT) {
            $lineField->options()->get()->each->delete();
            WebshopLineFieldService::flush();

            return;
        }

        $keptIds = [];
        foreach (array_values((array) $request->input('options', [])) as $index => $row) {
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '') {
                continue;
            }

            $values = ['label' => $label, 'price_delta' => (float) ($row['price_delta'] ?? 0), 'sort_order' => $index + 1];
            $option = !empty($row['id']) ? $lineField->options()->whereKey((int) $row['id'])->first() : null;
            if ($option) {
                $option->update($values);
            } else {
                $option = $lineField->options()->create($values);
            }
            $keptIds[] = $option->id;
        }

        $lineField->options()->whereNotIn('id', $keptIds)->get()->each->delete();
        WebshopLineFieldService::flush();
    }
}
