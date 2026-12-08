<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingMailEvent;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\CommunicationTemplate;
use App\Services\CommunicationTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CommunicationTemplateController extends Controller
{
    public function __construct(
        private readonly CommunicationTemplateService $templates
    ) {}

    public function index(Request $request): View
    {
        $this->authorizeAccess($request);
        $this->templates->ensureSystemTemplates();

        $templates = CommunicationTemplate::query()
            ->where('category', 'general')
            ->latest('id')
            ->paginate(20);

        return view('admin.communications.templates.index', [
            'templates' => $templates,
        ]);
    }

    public function workflows(Request $request): View
    {
        $this->authorizeAccess($request);
        $this->templates->ensureSystemTemplates();

        $workflowTemplates = CommunicationTemplate::query()
            ->where('category', 'booking_workflow')
            ->get()
            ->keyBy('key');

        return view('admin.communications.workflows', [
            'events' => BookingMailEvent::cases(),
            'workflowTemplates' => $workflowTemplates,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeAccess($request);

        return view('admin.communications.templates.form', [
            'template' => new CommunicationTemplate([
                'category' => 'general',
                'audience' => 'custom',
                'is_active' => true,
                'variables' => [],
            ]),
            'variableCatalog' => $this->templates->audienceVariableCatalog(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAccess($request);
        $data = $this->validateTemplate($request);

        $template = CommunicationTemplate::query()->create([
            ...$data,
            'category' => 'general',
            'created_by_user_id' => $request->user()->id,
            'updated_by_user_id' => $request->user()->id,
        ]);

        return redirect()
            ->route('admin.communications.templates.edit', $template)
            ->with('status', 'Template "'.$template->name.'" created successfully.');
    }

    public function edit(Request $request, CommunicationTemplate $template): View
    {
        $this->authorizeAccess($request);

        return view('admin.communications.templates.form', [
            'template' => $template,
            'variableCatalog' => $this->templates->audienceVariableCatalog(),
            'systemEvent' => $template->key ? BookingMailEvent::tryFrom($template->key) : null,
        ]);
    }

    public function update(Request $request, CommunicationTemplate $template): RedirectResponse
    {
        $this->authorizeAccess($request);
        $data = $this->validateTemplate($request, $template);

        $template->update([
            ...$data,
            'updated_by_user_id' => $request->user()->id,
        ]);

        $redirectRoute = $template->isSystemWorkflow()
            ? 'admin.communications.workflows'
            : 'admin.communications.templates.index';

        return redirect()
            ->route($redirectRoute)
            ->with('status', 'Template "'.$template->name.'" updated successfully.');
    }

    public function destroy(Request $request, CommunicationTemplate $template): RedirectResponse
    {
        $this->authorizeAccess($request);
        abort_if($template->isSystemWorkflow(), 403, 'System workflow templates cannot be deleted; disable them instead.');

        $template->delete();

        return redirect()
            ->route('admin.communications.templates.index')
            ->with('status', 'Template deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTemplate(Request $request, ?CommunicationTemplate $existing = null): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'audience' => ['required', Rule::in(['custom', 'operators', 'customers', 'users', 'operator', 'customer'])],
            'subject' => ['required', 'string', 'max:255'],
            'body_html' => ['required', 'string', 'max:100000'],
            'variables_text' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ];

        $validated = $request->validate($rules);

        $bodyHtml = $this->templates->sanitizeHtml($validated['body_html']);
        $manualVars = array_values(array_filter(array_map(
            static fn (string $item): string => trim((string) preg_replace('/[^a-zA-Z0-9_]/', '', $item)),
            preg_split('/[\s,;]+/', (string) ($validated['variables_text'] ?? '')) ?: []
        )));
        $detectedVars = $this->templates->extractVariables($validated['subject'], $bodyHtml);

        if ($existing?->isSystemWorkflow() && $existing->key) {
            $event = BookingMailEvent::tryFrom($existing->key);
            if ($event) {
                $detectedVars = array_values(array_unique([...$detectedVars, ...$event->variables()]));
            }
        }

        return [
            'name' => $validated['name'],
            'audience' => $existing?->isSystemWorkflow() ? $existing->audience : $validated['audience'],
            'subject' => $validated['subject'],
            'body_html' => $bodyHtml,
            'variables' => array_values(array_unique([...$manualVars, ...$detectedVars])),
            'is_active' => $request->boolean('is_active', false),
        ];
    }

    private function authorizeAccess(Request $request): void
    {
        abort_unless($request->user()?->can(Permission::ManageCommunications->value), 403);
    }
}
