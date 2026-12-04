<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DevDesignSystemController
{
    public function index(Request $request): View|RedirectResponse
    {
        $this->ensurePreview();
        $rows = $this->rows();
        $columnOptions = [];
        foreach (['name', 'status', 'updated'] as $column) {
            $columnOptions[$column] = array_values(array_unique(array_column($rows, $column)));
        }

        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in($columnOptions['status'])],
            'name_filter' => ['nullable', Rule::in($columnOptions['name'])],
            'updated_filter' => ['nullable', Rule::in($columnOptions['updated'])],
            'sort' => ['nullable', Rule::in(['name', 'updated', 'status'])],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'view' => ['nullable', Rule::in(['all', 'managed'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), ['after_or_equal:from'])],
            'per_page' => ['nullable', Rule::in(['5', '10'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'overlay_size' => ['nullable', Rule::in(['sm', 'md', 'lg', '2lg', 'fullscreen'])],
            'overlay' => ['nullable', Rule::in(['modal', 'drawer', 'confirm'])],
            'mode' => ['nullable', Rule::in(['edit', 'detail', 'confirm'])],
            'row' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        if ($validator->fails()) {
            return redirect()->route('dev.design-system')->withErrors($validator);
        }

        $validated = $validator->validated();
        $query = array_filter(array_intersect_key($validated, array_flip(['q', 'status', 'name_filter', 'updated_filter', 'sort', 'dir', 'view', 'from', 'to', 'per_page', 'page'])),
            static fn ($value): bool => $value !== null && $value !== '');
        if (isset($query['q'])) {
            $query['q'] = trim((string) $query['q']);
            if ($query['q'] === '') {
                unset($query['q']);
            }
        }
        $filters = $query + ['q' => '', 'status' => null, 'name_filter' => null, 'updated_filter' => null, 'sort' => 'name', 'dir' => 'asc', 'view' => 'all', 'from' => null, 'to' => null, 'per_page' => 5, 'page' => 1];
        $mode = $validated['mode'] ?? null;
        $selected = isset($validated['row']) ? ($rows[(int) $validated['row']] ?? null) : null;
        if ($mode !== null) {
            abort_if($selected === null, 404);
            abort_if($mode !== 'detail' && ! $selected['manageable'], 403);
        }

        $needle = mb_strtolower(trim((string) $filters['q']));
        $matching = array_values(array_filter($rows, static function (array $row) use ($needle, $filters): bool {
            return ($needle === '' || str_contains(mb_strtolower($row['name'].' '.$row['description']), $needle))
                && ($filters['status'] === null || $row['status'] === $filters['status'])
                && ($filters['name_filter'] === null || $row['name'] === $filters['name_filter'])
                && ($filters['updated_filter'] === null || $row['updated'] === $filters['updated_filter'])
                && ($filters['view'] !== 'managed' || $row['manageable'])
                && ($filters['from'] === null || $row['updated'] >= $filters['from'])
                && ($filters['to'] === null || $row['updated'] <= $filters['to']);
        }));
        usort($matching, static function (array $left, array $right) use ($filters): int {
            $sort = $filters['sort'];
            $result = strnatcasecmp($left[$sort], $right[$sort]);

            return $result === 0 ? $left['id'] <=> $right['id'] : ($filters['dir'] === 'desc' ? -$result : $result);
        });

        $perPage = (int) $filters['per_page'];
        $page = min((int) $filters['page'], max(1, (int) ceil(count($matching) / $perPage)));
        if ($mode === 'detail') {
            $detailIndex = array_search($selected['id'], array_column($matching, 'id'), true);
            abort_if($detailIndex === false, 404);
            $page = intdiv((int) $detailIndex, $perPage) + 1;
        }
        if (isset($query['page']) || ($mode === 'detail' && $page > 1)) {
            $query['page'] = $page;
        }

        $listing = new LengthAwarePaginator(
            array_slice($matching, ($page - 1) * $perPage, $perPage),
            count($matching),
            $perPage,
            $page,
            ['path' => route('dev.design-system')],
        );
        $listing->appends(array_diff_key($query, ['page' => true]))->fragment('listing-preview');
        $category = $request->query('category');

        $componentContract = json_decode(file_get_contents(base_path('docs/design-system/components.json')), true, flags: JSON_THROW_ON_ERROR);

        return view('showcase.design-system', [
            'overlay' => $mode === null ? ($validated['overlay'] ?? null) : null,
            'overlaySize' => $validated['overlay_size'] ?? 'md',
            'iconNames' => $componentContract['components']['icon']['props']['name']['values'],
            'selectedCategory' => in_array($category, ['one', 'two'], true) ? $category : null,
            'listing' => $listing,
            'filters' => $filters,
            'columnOptions' => $columnOptions,
            'query' => $query,
            'mode' => $mode,
            'selected' => $selected,
            'hasFilters' => $filters['q'] !== '' || $filters['status'] !== null || $filters['view'] === 'managed'
                || $filters['name_filter'] !== null || $filters['updated_filter'] !== null
                || $filters['from'] !== null || $filters['to'] !== null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensurePreview();
        $intent = $request->validate([
            'intent' => ['required', Rule::in(['save', 'delete', 'archive'])],
            'id' => ['required_unless:intent,archive', 'nullable', 'integer', 'min:1', 'max:1000'],
            'ids' => ['required_if:intent,archive', 'array', 'max:10'],
            'ids.*' => ['integer', 'distinct', 'min:1', 'max:1000'],
            'name' => ['required_if:intent,save', 'nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:240'],
        ]);
        $rows = $this->rows();
        $ids = $intent['intent'] === 'archive' ? $intent['ids'] : [(int) $intent['id']];
        foreach ($ids as $id) {
            abort_if(! isset($rows[$id]), 404);
            abort_unless($rows[$id]['manageable'], 403);
        }

        // The specimen demonstrates validation and feedback without changing fixture data.
        // Keep only explicitly bounded context keys; the listing validates their values.
        $context = array_intersect_key($request->query(), array_flip(['q', 'status', 'name_filter', 'updated_filter', 'sort', 'dir', 'view', 'from', 'to', 'per_page', 'page']));
        $context = array_filter($context, static fn ($value): bool => is_string($value) && strlen($value) <= 400);

        return redirect()->to(route('dev.design-system', $context).'#listing-preview', 303)
            ->with('listing_preview_result', $intent['intent']);
    }

    private function ensurePreview(): void
    {
        abort_unless(app()->environment('local') || (app()->environment('testing') && app()->runningUnitTests()), 404);
    }

    /** @return array<int, array{id:int,name:string,description:string,status:string,updated:string,manageable:bool}> */
    private function rows(): array
    {
        $fixtures = [];
        foreach (['Design Ops', 'Document Library', 'Engineering', 'Field Research', 'Help Desk', 'Mobile Navigation and Accessibility Review', 'Operations', 'Public Content', 'Quality Lab', 'Release Planning', 'Studio', 'Training'] as $index => $name) {
            $id = $index + 1;
            $fixtures[$id] = [
                'id' => $id,
                'name' => $name,
                'description' => __('design-system.listings.fixture_description'),
                'status' => $id % 4 === 0 ? 'archived' : 'active',
                'updated' => sprintf('2026-11-%02d', $id),
                'manageable' => $id !== 6,
            ];
        }

        return $fixtures;
    }
}
