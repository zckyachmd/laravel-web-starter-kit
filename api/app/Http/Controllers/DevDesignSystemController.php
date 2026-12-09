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
    private const TIMEZONES = ['UTC', 'Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'];

    private const OVERLAY_SIZES = ['sm', 'md', 'lg', '2lg', 'fullscreen'];

    public function dashboard(): View
    {
        $this->ensurePreview();

        return view('pages.workspace.dashboard.index', [
            'preview' => true,
            'records' => array_slice($this->rows(workspace: true), 0, 3, true),
        ]);
    }

    public function help(): View
    {
        $this->ensurePreview();

        return view('pages.workspace.help.index', ['preview' => true]);
    }

    public function index(Request $request): View|RedirectResponse
    {
        $this->ensurePreview();
        $listingPage = $request->routeIs('dev.workspace.listings');
        $listingRoute = $listingPage ? 'dev.workspace.listings' : 'dev.design-system';
        $rows = $this->rows(workspace: $listingPage);
        $columnOptions = [];
        foreach (['name', 'status', 'updated'] as $column) {
            $columnOptions[$column] = array_values(array_unique(array_column($rows, $column)));
        }

        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in($columnOptions['status'])],
            ...($listingPage ? ['visibility' => ['nullable', Rule::in(['internal', 'restricted', 'public'])]] : []),
            'name_filter' => ['nullable', Rule::in($columnOptions['name'])],
            'updated_filter' => ['nullable', Rule::in($columnOptions['updated'])],
            'sort' => ['nullable', Rule::in(['name', 'updated', 'status'])],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'view' => ['nullable', Rule::in(['all', 'managed'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), ['after_or_equal:from'])],
            'per_page' => ['nullable', Rule::in(['5', '10'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'mode' => ['nullable', Rule::in($listingPage ? ['edit', 'detail', 'confirm', 'create'] : ['edit', 'detail', 'confirm'])],
            'row' => ['nullable', 'integer', 'min:1', 'max:1000'],
            ...($listingPage ? [] : $this->catalogSpecimenRules()),
        ]);

        if ($validator->fails()) {
            return redirect()->route($listingRoute)->withErrors($validator);
        }

        $validated = $validator->validated();
        $query = array_filter(array_intersect_key($validated, array_flip(['q', 'status', 'visibility', 'name_filter', 'updated_filter', 'sort', 'dir', 'view', 'from', 'to', 'per_page', 'page'])),
            static fn ($value): bool => $value !== null && $value !== '');
        if (isset($query['q'])) {
            $query['q'] = trim((string) $query['q']);
            if ($query['q'] === '') {
                unset($query['q']);
            }
        }
        $filters = $query + ['q' => '', 'status' => null, 'visibility' => null, 'name_filter' => null, 'updated_filter' => null, 'sort' => $listingPage ? 'updated' : 'name', 'dir' => $listingPage ? 'desc' : 'asc', 'view' => 'all', 'from' => null, 'to' => null, 'per_page' => 5, 'page' => 1];
        $mode = $validated['mode'] ?? null;
        $selected = isset($validated['row']) ? ($rows[(int) $validated['row']] ?? null) : null;
        if ($mode !== null && $mode !== 'create') {
            abort_if($selected === null, 404);
            abort_if($mode !== 'detail' && ! $selected['manageable'], 403);
        }

        $needle = mb_strtolower(trim((string) $filters['q']));
        $matching = array_values(array_filter($rows, static function (array $row) use ($needle, $filters): bool {
            return ($needle === '' || str_contains(mb_strtolower($row['name'].' '.$row['description']), $needle))
                && ($filters['status'] === null || $row['status'] === $filters['status'])
                && ($filters['visibility'] === null || $row['visibility'] === $filters['visibility'])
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
            ['path' => route($listingRoute)],
        );
        $listing->appends(array_diff_key($query, ['page' => true]))->fragment('listing-preview');
        $listingData = [
            'listing' => $listing,
            'filters' => $filters,
            'columnOptions' => $columnOptions,
            'query' => $query,
            'mode' => $mode,
            'selected' => $selected,
            'hasFilters' => $filters['q'] !== '' || $filters['status'] !== null || $filters['view'] === 'managed'
                || $filters['name_filter'] !== null || $filters['updated_filter'] !== null
                || $filters['visibility'] !== null || $filters['from'] !== null || $filters['to'] !== null,
        ];

        if ($listingPage) {
            return view('pages.workspace.listings.index', $listingData + [
                'listingRoute' => $listingRoute,
                'listingActionRoute' => 'dev.workspace.listing-action',
            ]);
        }

        $category = $request->query('category');

        $componentContract = json_decode(file_get_contents(dirname(base_path()).'/docs/design-system/components.json'), true, flags: JSON_THROW_ON_ERROR);

        $dateSpecimen = ($validated['date_specimen'] ?? null) === '1';
        $dateDefaults = ['example_date' => '2026-11-04', 'example_date_time' => '2026-11-04T09:30', 'example_time' => '09:30', 'example_date_time_zone' => 'Asia/Jakarta'];
        $dateValues = $dateSpecimen ? array_replace(array_fill_keys(array_keys($dateDefaults), null), array_intersect_key($validated, $dateDefaults)) : $dateDefaults;

        $dashboardRange = ['from' => '2026-12-02', 'to' => '2026-12-04'];
        $dashboardCount = count(array_filter($this->rows(workspace: true), static fn (array $row): bool => $row['updated'] >= $dashboardRange['from'] && $row['updated'] <= $dashboardRange['to']));

        return view('pages.design-system.index', [
            'dashboardRange' => $dashboardRange,
            'dashboardCount' => $dashboardCount,
            'timezones' => self::TIMEZONES,
            'dateSpecimen' => $dateSpecimen,
            'toastPreview' => ($validated['toast_preview'] ?? null) === '1' ? 'bottom-end' : ($validated['toast_preview'] ?? null),
            'dateValues' => $dateValues,
            'overlay' => $mode === null ? ($validated['overlay'] ?? null) : null,
            'overlaySize' => $validated['overlay_size'] ?? 'md',
            'iconNames' => $componentContract['components']['icon']['props']['name']['values'],
            'selectedCategory' => in_array($category, ['one', 'two'], true) ? $category : null,
        ] + $listingData);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensurePreview();
        $listingRoute = $request->routeIs('dev.workspace.listing-action') ? 'dev.workspace.listings' : 'dev.design-system';
        // Use explicit, bounded context so failed native modal submits reopen the right specimen.
        $context = array_intersect_key($request->query(), array_flip(['q', 'status', 'visibility', 'name_filter', 'updated_filter', 'sort', 'dir', 'view', 'from', 'to', 'per_page', 'page']));
        $context = array_filter($context, static fn ($value): bool => is_string($value) && strlen($value) <= 400);
        if ($listingRoute !== 'dev.workspace.listings') {
            unset($context['visibility']);
        }
        $overlaySize = $request->input('preview_overlay_size');
        $fromModal = $listingRoute === 'dev.design-system' && $request->input('intent') === 'save' && in_array($overlaySize, self::OVERLAY_SIZES, true);
        $validator = Validator::make($request->all(), [
            'intent' => ['required', Rule::in($listingRoute === 'dev.workspace.listings' ? ['save', 'delete', 'archive', 'create'] : ['save', 'delete', 'archive'])],
            'id' => ['required_if:intent,save,delete', 'nullable', 'integer', 'min:1', 'max:1000'],
            'ids' => ['required_if:intent,archive', 'array', 'max:10'],
            'ids.*' => ['integer', 'distinct', 'min:1', 'max:1000'],
            'name' => ['required_if:intent,save,create', 'nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:240'],
        ]);
        if ($fromModal && $validator->fails()) {
            $name = $request->input('name');

            return redirect()->to(route('dev.design-system', $context + ['overlay' => 'modal', 'overlay_size' => $overlaySize]).'#overlay-example-title', 303)
                ->withErrors($validator, 'previewOverlay')
                ->withInput(is_string($name) ? ['name' => $name] : []);
        }
        $intent = $validator->validate();
        $rows = $this->rows(workspace: $listingRoute === 'dev.workspace.listings');
        $ids = match ($intent['intent']) {
            'archive' => $intent['ids'],
            'create' => [],
            default => [(int) $intent['id']],
        };
        foreach ($ids as $id) {
            abort_if(! isset($rows[$id]), 404);
            abort_unless($rows[$id]['manageable'], 403);
        }

        // The specimen demonstrates validation and feedback without changing fixture data.

        return redirect()->to(route($listingRoute, $context).'#listing-preview', 303)
            ->with('listing_preview_result', $intent['intent']);
    }

    /** @return array<string, list<mixed>> */
    private function catalogSpecimenRules(): array
    {
        return [
            'overlay_size' => ['nullable', Rule::in(self::OVERLAY_SIZES)],
            'overlay' => ['nullable', Rule::in(['modal', 'drawer', 'confirm'])],
            'example_date' => ['nullable', 'date_format:Y-m-d'],
            'example_date_time' => ['nullable', 'date_format:Y-m-d\TH:i,Y-m-d\TH:i:s'],
            'example_time' => ['nullable', 'date_format:H:i,H:i:s'],
            'example_date_time_zone' => ['nullable', Rule::in(self::TIMEZONES)],
            'date_specimen' => ['nullable', Rule::in(['1'])],
            'toast_preview' => ['nullable', Rule::in(['top-start', 'top-end', 'bottom-start', 'bottom-end', 'stack', '1'])],
        ];
    }

    private function ensurePreview(): void
    {
        abort_unless(app()->environment('local') || (app()->environment('testing') && app()->runningUnitTests()), 404);
    }

    /** @return array<int, array{id:int,name:string,description:string,status:string,updated:string,manageable:bool,owner:string,ownerInitials:string,visibility:string,category:string}> */
    private function rows(bool $workspace = false): array
    {
        $fixtures = [];
        foreach (['Design Ops', 'Document Library', 'Engineering', 'Field Research', 'Help Desk', 'Mobile Navigation and Accessibility Review', 'Operations', 'Public Content', 'Quality Lab', 'Release Planning', 'Studio', 'Training'] as $index => $name) {
            $id = $index + 1;
            $fixtures[$id] = [
                'id' => $id,
                'name' => $name,
                'description' => __('workspace-preview.listings.fixture_description'),
                'status' => $id % 4 === 0 ? 'archived' : 'active',
                'updated' => sprintf('2026-11-%02d', $id),
                'manageable' => $id !== 6,
                'owner' => ['Alya Maulana', 'Raka Aditya', 'Nina Putri', 'M. Fikri'][$index % 4],
                'ownerInitials' => ['AM', 'RA', 'NP', 'MF'][$index % 4],
                'category' => ['collaboration', 'documentation', 'operations'][$index % 3],
                'visibility' => ['internal', 'restricted', 'public'][$index % 3],
            ];
        }

        if ($workspace) {
            $examples = [
                1 => ['name' => 'Design Ops', 'category' => 'design', 'updated' => '2026-12-04', 'description' => __('workspace-preview.directory.design_detail')],
                2 => ['name' => 'Engineering', 'category' => 'product', 'updated' => '2026-12-04'],
                3 => ['name' => 'Field Research', 'category' => 'research', 'updated' => '2026-12-03', 'status' => 'archived', 'owner' => 'M. Fikri', 'ownerInitials' => 'MF', 'visibility' => 'internal'],
                4 => ['name' => 'Document Library', 'category' => 'operations', 'updated' => '2026-12-03', 'status' => 'active', 'owner' => 'Nina Putri', 'ownerInitials' => 'NP'],
                5 => ['category' => 'support', 'updated' => '2026-12-02', 'visibility' => 'public'],
            ];

            foreach ($examples as $id => $example) {
                $fixtures[$id] = $example + $fixtures[$id];
            }
        }

        return $fixtures;
    }
}
