<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Requests\Growth\PromotionRequest;
use Modules\Lms\Models\Category;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Promotion;
use Modules\Lms\Services\AuditLogger;

class PromotionController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request): View
    {
        $promotions = Promotion::query()
            ->withCount(['courses', 'categories'])
            ->orderByDesc('priority')
            ->latest()
            ->paginate(20);

        return view('lms::admin.promotions.index', [
            'title' => __('lms_growth.promotions.title'),
            'promotions' => $promotions,
            'abilities' => [
                'create' => $this->allows($request, Permission::PromotionsCreate->value),
                'update' => $this->allows($request, Permission::PromotionsUpdate->value),
                'delete' => $this->allows($request, Permission::PromotionsDelete->value),
            ],
        ]);
    }

    public function create(): View
    {
        return $this->form(new Promotion([
            'type' => Promotion::TYPE_PERCENT,
            'is_active' => true,
            'applies_to' => Promotion::APPLIES_TO_ALL,
            'priority' => 0,
            'starts_at' => now(),
            'value' => 10,
        ]));
    }

    public function edit(Promotion $promotion): View
    {
        return $this->form($promotion);
    }

    public function store(PromotionRequest $request, AuditLogger $audit): RedirectResponse
    {
        $promotion = DB::transaction(function () use ($request): Promotion {
            $promotion = Promotion::query()->create($request->attributesForModel());
            $promotion->courses()->sync($request->courseIds());
            $promotion->categories()->sync($request->categoryIds());

            return $promotion;
        });

        $audit->log('promotion.created', $promotion, null, $promotion->only(['name', 'slug', 'type', 'value']));

        return redirect()
            ->route('admin.lms.promotions.index')
            ->with('success', __('lms_growth.notices.created'));
    }

    public function update(PromotionRequest $request, Promotion $promotion, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $promotion): void {
            $promotion->update($request->attributesForModel());
            $promotion->courses()->sync($request->courseIds());
            $promotion->categories()->sync($request->categoryIds());
        });

        $audit->log('promotion.updated', $promotion, null, $promotion->only(['name', 'slug', 'type', 'value']));

        return redirect()
            ->route('admin.lms.promotions.index')
            ->with('success', __('lms_growth.notices.updated'));
    }

    public function destroy(Promotion $promotion, AuditLogger $audit): RedirectResponse
    {
        $slug = $promotion->slug;
        $promotion->delete();
        $audit->log('promotion.deleted', $promotion, null, ['slug' => $slug]);

        return redirect()
            ->route('admin.lms.promotions.index')
            ->with('success', __('lms_growth.notices.deleted'));
    }

    protected function form(Promotion $promotion): View
    {
        $promotion->loadMissing(['courses', 'categories']);

        return view('lms::admin.promotions.form', [
            'title' => __('lms_growth.promotions.'.($promotion->exists ? 'edit' : 'create')),
            'promotion' => $promotion,
            'courses' => Course::query()->with('translations')->orderBy('id')->get(),
            'categories' => Category::query()->with('translations')->orderBy('position')->get(),
        ]);
    }
}
