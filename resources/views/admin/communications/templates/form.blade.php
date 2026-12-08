<x-layouts.app title="{{ $template->exists ? 'Edit Template' : 'New Template' }} | JSR Aviation">
    @include('admin.communications.partials.header', ['heading' => $template->exists ? 'Edit HTML template' : 'New HTML template'])

    @if($errors->any())
        <div class="alert alert-danger">
            <div>
                <strong>Please fix the following:</strong>
                <ul style="margin: 6px 0 0; padding-left: 18px;">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        </div>
    @endif

    <div style="display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(260px, 0.8fr); gap: 20px; align-items: start;">
        <section class="card">
            <form method="POST" action="{{ $template->exists ? route('admin.communications.templates.update', $template) : route('admin.communications.templates.store') }}">
                @csrf
                @if($template->exists)
                    @method('PUT')
                @endif

                <div class="form-grid">
                    <div>
                        <label for="name">Template Name *</label>
                        <input id="name" name="name" required maxlength="150" value="{{ old('name', $template->name) }}" placeholder="e.g. Peak Season Operator Dispatch">
                    </div>

                    <div>
                        <label for="audience">Target Audience *</label>
                        @if($template->isSystemWorkflow())
                            <input type="hidden" name="audience" value="{{ $template->audience }}">
                            <input type="text" readonly value="{{ str($template->audience)->title() }} (System Workflow)">
                        @else
                            <select id="audience" name="audience" required>
                                <option value="custom" @selected(old('audience', $template->audience) === 'custom')>Single / Custom Email (Manual Variable Values)</option>
                                <option value="operators" @selected(old('audience', $template->audience) === 'operators')>Bulk: All Helicopter Operators (operators table)</option>
                                <option value="customers" @selected(old('audience', $template->audience) === 'customers')>Bulk: All Customers (customers & customer users)</option>
                                <option value="users" @selected(old('audience', $template->audience) === 'users')>Bulk: Website Staff Users (admin / sales)</option>
                            </select>
                        @endif
                    </div>

                    <div class="full-width">
                        <label for="subject">Email Subject *</label>
                        <input id="subject" name="subject" required maxlength="255" value="{{ old('subject', $template->subject) }}" placeholder="e.g. Seasonal Charter Opportunity for @{{company_name}}">
                    </div>

                    <div class="full-width">
                        <label for="variables_text">Template Variables (comma-separated, auto-detected from <code>@{{variable}}</code> too)</label>
                        <input id="variables_text" name="variables_text" value="{{ old('variables_text', implode(', ', $template->variables ?? [])) }}" placeholder="e.g. company_name, contact_person, offer_deadline">
                    </div>

                    <div class="full-width">
                        <label for="body_html">HTML Email Body *</label>
                        @include('admin.communications.partials.html-editor', [
                            'id' => 'body_html',
                            'name' => 'body_html',
                            'value' => old('body_html', $template->body_html),
                            'required' => true,
                        ])
                    </div>

                    <div class="full-width">
                        <label style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer;">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $template->is_active ?? true)) style="width: auto;">
                            <span>Active template (available for sending)</span>
                        </label>
                    </div>
                </div>

                <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                    <a class="button button-secondary" href="{{ $template->isSystemWorkflow() ? route('admin.communications.workflows') : route('admin.communications.templates.index') }}">Cancel</a>
                    <button class="button" type="submit">{{ $template->exists ? 'Save HTML Template' : 'Create HTML Template' }}</button>
                </div>
            </form>
        </section>

        <aside class="card">
            <h2 style="font-size: 15px; margin-bottom: 6px;">Insert Dynamic Variables</h2>
            <p class="muted small" style="margin-top: 0;">Click any variable below to insert it into the HTML editor or copy it into the subject.</p>

            @if($template->isSystemWorkflow() && isset($systemEvent))
                <div style="margin-bottom: 14px;">
                    <div class="muted small" style="font-weight: 700; text-transform: uppercase; margin-bottom: 6px;">Booking Workflow Variables</div>
                    <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                        @foreach($systemEvent->variables() as $var)
                            <button type="button" class="button button-secondary button-sm" data-insert-var="&#123;&#123;{{ $var }}&#125;&#125;">&#123;&#123;{{ $var }}&#125;&#125;</button>
                        @endforeach
                    </div>
                </div>
            @endif

            @foreach($variableCatalog as $group => $fields)
                <div style="margin-top: 14px;" data-var-group="{{ $group }}">
                    <div class="muted small" style="font-weight: 700; text-transform: uppercase; margin-bottom: 6px;">{{ ucfirst($group) }} Fields</div>
                    <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                        @foreach($fields as $key => $desc)
                            <button type="button" class="button button-secondary button-sm" title="{{ $desc }}" data-insert-var="&#123;&#123;{{ $key }}&#125;&#125;">&#123;&#123;{{ $key }}&#125;&#125;</button>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </aside>
    </div>

    @push('scripts')
    <script>
        (() => {
            document.querySelectorAll('[data-insert-var]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const token = btn.getAttribute('data-insert-var');
                    const editor = window.JsrHtmlEditors?.get('body_html');
                    if (editor) {
                        editor.insertToken(token);
                    }
                    const varsInput = document.getElementById('variables_text');
                    if (varsInput) {
                        const clean = token.replace(/[{}]/g, '').trim();
                        const current = varsInput.value.split(',').map((s) => s.trim()).filter(Boolean);
                        if (!current.includes(clean)) {
                            current.push(clean);
                            varsInput.value = current.join(', ');
                        }
                    }
                });
            });
        })();
    </script>
    @endpush
</x-layouts.app>
