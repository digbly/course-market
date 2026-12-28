<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Admin\Support\MediaPreviewResolver;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Requests\CertificateTemplateRequest;
use Modules\Lms\Models\Certificate;
use Modules\Lms\Models\CertificateTemplate;
use Modules\Lms\Services\AuditLogger;

class CertificateTemplateController extends Controller
{
    use AuthorizesAdmin;

    public function __construct(
        protected AuditLogger $audit,
        protected MediaPreviewResolver $previews,
    ) {}

    public function index(Request $request): View
    {
        return view('lms::admin.certificates.templates.index', [
            'title' => __('lms_learning.admin.templates.title'),
            'templates' => CertificateTemplate::query()
                ->withCount('certificates')
                ->orderByDesc('is_default')
                ->latest('created_at')
                ->paginate(20)
                ->withQueryString(),
            'abilities' => [
                'create' => $this->allows($request, Permission::CertificatesCreate->value),
                'update' => $this->allows($request, Permission::CertificatesUpdate->value),
                'delete' => $this->allows($request, Permission::CertificatesDelete->value),
            ],
        ]);
    }

    public function create(): View
    {
        return $this->form(new CertificateTemplate([
            'is_default' => false,
        ]));
    }

    public function store(CertificateTemplateRequest $request): RedirectResponse
    {
        $template = DB::transaction(function () use ($request): CertificateTemplate {
            $attributes = $this->attributes($request);

            if ($attributes['is_default']) {
                CertificateTemplate::query()->update(['is_default' => false]);
            }

            return CertificateTemplate::query()->create($attributes);
        });

        $this->audit->log(
            'lms.certificate-template.created',
            $template,
            'Certificate template created: '.$template->name,
            $template->only(['name', 'title', 'is_default'])
        );

        return redirect()
            ->route('admin.lms.certificates.templates.edit', $template)
            ->with('success', __('lms_learning.admin.templates.created'));
    }

    public function edit(CertificateTemplate $template): View
    {
        return $this->form($template);
    }

    public function update(CertificateTemplateRequest $request, CertificateTemplate $template): RedirectResponse
    {
        DB::transaction(function () use ($request, $template): void {
            $attributes = $this->attributes($request);

            if ($attributes['is_default']) {
                CertificateTemplate::query()
                    ->where('id', '!=', $template->getKey())
                    ->update(['is_default' => false]);
            }

            $template->update($attributes);
        });

        $this->audit->log(
            'lms.certificate-template.updated',
            $template,
            'Certificate template updated: '.$template->name,
            $template->only(['name', 'title', 'is_default'])
        );

        return redirect()
            ->route('admin.lms.certificates.templates.edit', $template)
            ->with('success', __('lms_learning.admin.templates.updated'));
    }

    public function destroy(CertificateTemplate $template): RedirectResponse
    {
        DB::transaction(function () use ($template): void {
            Certificate::query()
                ->where('template_id', $template->getKey())
                ->update(['template_id' => null, 'updated_at' => now()]);

            $template->delete();
        });

        $this->audit->log(
            'lms.certificate-template.deleted',
            $template,
            'Certificate template deleted: '.$template->name,
            ['template_id' => (string) $template->getKey()]
        );

        return redirect()
            ->route('admin.lms.certificates.templates.index')
            ->with('success', __('lms_learning.admin.templates.deleted'));
    }

    protected function form(CertificateTemplate $template): View
    {
        $previews = $this->previews->byId([
            $template->background_media_id,
            $template->signature_media_id,
        ]);

        return view('lms::admin.certificates.templates.form', [
            'title' => __('lms_learning.admin.templates.'.($template->exists ? 'edit' : 'create')),
            'template' => $template,
            'previews' => $previews,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function attributes(CertificateTemplateRequest $request): array
    {
        $data = $request->validated();

        return [
            'name' => (string) $data['name'],
            'title' => (string) $data['title'],
            'body' => (string) $data['body'],
            'background_media_id' => $data['background_media_id'] ?? null,
            'signature_name' => $data['signature_name'] ?? null,
            'signature_media_id' => $data['signature_media_id'] ?? null,
            'is_default' => $request->boolean('is_default'),
        ];
    }
}
