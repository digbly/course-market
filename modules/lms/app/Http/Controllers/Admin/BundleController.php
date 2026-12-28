<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Blog\Http\Controllers\Concerns\SyncsTranslations;
use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Models\Language;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Requests\Growth\BundleRequest;
use Modules\Lms\Models\Bundle;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\OrderItem;
use Modules\Lms\Services\AuditLogger;

class BundleController extends Controller
{
    use AuthorizesAdmin, SyncsTranslations;

    public function index(Request $request): View
    {
        $bundles = Bundle::query()
            ->with(['translations'])
            ->withCount('courses')
            ->orderBy('position')
            ->latest()
            ->paginate(20);

        return view('lms::admin.bundles.index', [
            'title' => __('lms_growth.bundles.title'),
            'bundles' => $bundles,
            'abilities' => [
                'create' => $this->allows($request, Permission::BundlesCreate->value),
                'update' => $this->allows($request, Permission::BundlesUpdate->value),
                'delete' => $this->allows($request, Permission::BundlesDelete->value),
            ],
        ]);
    }

    public function create(): View
    {
        return $this->form(new Bundle([
            'status' => Bundle::STATUS_DRAFT,
            'price' => 0,
            'position' => 0,
        ]));
    }

    public function edit(Bundle $bundle): View
    {
        return $this->form($bundle);
    }

    public function store(BundleRequest $request, AuditLogger $audit): RedirectResponse
    {
        $bundle = DB::transaction(function () use ($request): Bundle {
            $bundle = Bundle::query()->create($request->attributesForModel());
            $this->syncTranslations($bundle, $request->translationRows());
            $bundle->courses()->sync($request->courseIds());

            return $bundle;
        });

        $audit->log('bundle.created', $bundle, null, ['status' => $bundle->status, 'price' => $bundle->price]);

        return redirect()
            ->route('admin.lms.bundles.index')
            ->with('success', __('lms_growth.notices.created'));
    }

    public function update(BundleRequest $request, Bundle $bundle, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $bundle): void {
            $bundle->update($request->attributesForModel());
            $this->syncTranslations($bundle, $request->translationRows());
            $bundle->courses()->sync($request->courseIds());
        });

        $audit->log('bundle.updated', $bundle, null, ['status' => $bundle->status, 'price' => $bundle->price]);

        return redirect()
            ->route('admin.lms.bundles.index')
            ->with('success', __('lms_growth.notices.updated'));
    }

    public function destroy(Bundle $bundle, AuditLogger $audit): RedirectResponse
    {
        if (OrderItem::query()
            ->where('item_type', OrderItem::TYPE_BUNDLE)
            ->where('item_id', $bundle->getKey())
            ->exists()) {
            return back()->with('error', __('lms_growth.bundles.in_use'));
        }

        $bundle->delete();
        $audit->log('bundle.deleted', $bundle, null, ['price' => $bundle->price]);

        return redirect()
            ->route('admin.lms.bundles.index')
            ->with('success', __('lms_growth.notices.deleted'));
    }

    protected function form(Bundle $bundle): View
    {
        $bundle->loadMissing(['translations', 'courses']);

        return view('lms::admin.bundles.form', [
            'title' => __('lms_growth.bundles.'.($bundle->exists ? 'edit' : 'create')),
            'bundle' => $bundle,
            'locales' => Language::formLocales(),
            'courses' => Course::query()->with('translations')->orderBy('id')->get(),
        ]);
    }
}
