<x-layouts.app title="Compose Email | JSR Aviation">
    @include('admin.communications.partials.header', ['heading' => $original ? 'Reply' : 'Compose email'])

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

    @php
        $recipientType = old('recipient_type', $prefill['recipient_type']);
        $selectedRoles = old('user_roles', ['super-admin', 'admin', 'sales']);
        $templatePayload = $templates->mapWithKeys(fn ($t) => [
            $t->id => [
                'id' => $t->id,
                'name' => $t->name,
                'audience' => $t->audience,
                'subject' => $t->subject,
                'body_html' => $t->body_html,
                'variables' => $t->variables ?? [],
            ],
        ]);
        $oldVars = old('variables', []);
    @endphp

    <section class="card">
        <form method="POST" action="{{ route('admin.communications.store') }}" id="compose-form">
            @csrf
            @if($original)
                <input type="hidden" name="reply_to_id" value="{{ $original->id }}">
            @endif

            <fieldset class="choice-group" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                <legend>Send to</legend>
                <label class="choice">
                    <input type="radio" name="recipient_type" value="custom" @checked($recipientType === 'custom')>
                    <span><strong>Single / Email addresses</strong><small>One or more addresses separated by commas or new lines.</small></span>
                </label>
                <label class="choice">
                    <input type="radio" name="recipient_type" value="operators" @checked($recipientType === 'operators') @disabled($operatorRecipientCount === 0)>
                    <span><strong>All helicopter operators</strong><small>{{ $operatorRecipientCount }} {{ \Illuminate\Support\Str::plural('operator', $operatorRecipientCount) }} with an email address · dynamic fields from <code>operators</code> table.</small></span>
                </label>
                <label class="choice">
                    <input type="radio" name="recipient_type" value="customers" @checked($recipientType === 'customers') @disabled($customerRecipientCount === 0)>
                    <span><strong>All customers</strong><small>{{ $customerRecipientCount }} {{ \Illuminate\Support\Str::plural('customer', $customerRecipientCount) }} · dynamic fields from <code>customers</code> / customer users.</small></span>
                </label>
                <label class="choice">
                    <input type="radio" name="recipient_type" value="users" @checked($recipientType === 'users') @disabled($staffRecipientCount === 0)>
                    <span><strong>Website users (Admin / Sales)</strong><small>{{ $staffRecipientCount }} staff {{ \Illuminate\Support\Str::plural('user', $staffRecipientCount) }} · dynamic fields from <code>users</code> table.</small></span>
                </label>
            </fieldset>

            <div class="form-grid" style="margin-top: 18px;">
                <div class="full-width" data-recipient-field>
                    <label for="recipients">To *</label>
                    <textarea id="recipients" name="recipients" rows="2" style="min-height: 64px;" placeholder="ops@operator.com, bookings@heli.in">{{ old('recipients', $prefill['recipients']) }}</textarea>
                </div>

                <div class="full-width" data-user-roles-field hidden style="background: var(--bg-subtle); border: 1px solid var(--border-light); border-radius: 10px; padding: 12px 14px;">
                    <div style="font-size: 13px; font-weight: 700; margin-bottom: 8px;">Website User Roles to Include</div>
                    <div style="display: flex; flex-wrap: wrap; gap: 14px;">
                        @foreach(['super-admin' => 'Super Admin', 'admin' => 'Admin', 'sales' => 'Sales Person', 'operations' => 'Operations', 'accounts' => 'Accounts'] as $roleKey => $roleLabel)
                            <label style="display: inline-flex; align-items: center; gap: 6px; margin: 0; font-weight: 500; cursor: pointer;">
                                <input type="checkbox" name="user_roles[]" value="{{ $roleKey }}" @checked(in_array($roleKey, $selectedRoles, true)) style="width: auto;">
                                <span>{{ $roleLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label for="template_id">Select HTML Template (Optional)</label>
                    <select id="template_id" name="template_id">
                        <option value="">— Write custom email without template —</option>
                        @foreach($templates as $tpl)
                            <option value="{{ $tpl->id }}" @selected((int) old('template_id', $selectedTemplate?->id) === $tpl->id)>
                                {{ $tpl->name }} ({{ str($tpl->audience)->title() }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="cc">Cc</label>
                    <input id="cc" name="cc" value="{{ old('cc') }}" placeholder="Optional">
                </div>

                <div class="full-width" id="template-variables-card" style="background: var(--bg-subtle); border: 1px solid var(--border-light); border-radius: 10px; padding: 14px 16px;" hidden>
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 10px;">
                        <div>
                            <strong style="font-size: 13.5px;">Template Variables</strong>
                            <div class="muted small" id="variables-hint">Enter values for the template variables below.</div>
                        </div>
                    </div>
                    <div id="template-variables-inputs" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px;"></div>
                </div>

                <div class="full-width">
                    <label for="subject">Subject *</label>
                    <input id="subject" name="subject" required maxlength="255" value="{{ old('subject', $prefill['subject']) }}">
                </div>

                <div class="full-width">
                    <label for="body_html">Message (HTML Editor) *</label>
                    @include('admin.communications.partials.html-editor', [
                        'id' => 'body_html',
                        'name' => 'body_html',
                        'value' => old('body_html', $prefill['body_html']),
                        'required' => true,
                    ])
                </div>
            </div>

            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 18px;">
                <a class="button button-secondary" href="{{ $original ? route('admin.communications.show', $original) : route('admin.communications.inbox') }}">Cancel</a>
                <button class="button" type="submit" id="send-button">Send email</button>
            </div>
        </form>
    </section>

    @push('scripts')
    <script>
        (() => {
            const form = document.getElementById('compose-form');
            const field = form.querySelector('[data-recipient-field]');
            const userRolesField = form.querySelector('[data-user-roles-field]');
            const recipients = document.getElementById('recipients');
            const button = document.getElementById('send-button');
            const templateSelect = document.getElementById('template_id');
            const subjectInput = document.getElementById('subject');
            const varsCard = document.getElementById('template-variables-card');
            const varsContainer = document.getElementById('template-variables-inputs');
            const varsHint = document.getElementById('variables-hint');

            const templates = @json($templatePayload);
            const audienceCatalog = @json($audienceCatalog);
            const initialVarValues = @json($oldVars);
            const counts = {
                operators: {{ (int) $operatorRecipientCount }},
                customers: {{ (int) $customerRecipientCount }},
                users: {{ (int) $staffRecipientCount }},
            };

            const extractPlaceholders = (text) => {
                const found = new Set();
                const regex = /\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/g;
                let match;
                while ((match = regex.exec(text || '')) !== null) {
                    found.add(match[1]);
                }
                return Array.from(found);
            };

            const currentAudience = () => form.querySelector('input[name="recipient_type"]:checked')?.value || 'custom';

            const renderVariables = () => {
                const audience = currentAudience();
                const selectedId = templateSelect.value;
                const tpl = selectedId ? templates[selectedId] : null;
                const editorVal = window.JsrHtmlEditors?.get('body_html')?.getValue() ?? document.getElementById('body_html').value;

                const varSet = new Set([
                    ...(tpl?.variables || []),
                    ...extractPlaceholders(subjectInput.value),
                    ...extractPlaceholders(editorVal),
                ]);

                const dynamicFields = audience !== 'custom' ? (audienceCatalog[audience] || {}) : {};
                const allVars = Array.from(varSet);

                if (allVars.length === 0) {
                    varsCard.hidden = true;
                    varsContainer.innerHTML = '';
                    return;
                }

                varsCard.hidden = false;
                if (audience === 'custom') {
                    varsHint.textContent = 'Single / custom send: fill in values for each variable below.';
                } else {
                    varsHint.textContent = `Bulk send (${audience}): highlighted fields are fetched automatically per recipient from the database. Provide fallback values for any custom variables.`;
                }

                const currentValues = { ...initialVarValues };
                varsContainer.querySelectorAll('input[data-var-name]').forEach((input) => {
                    currentValues[input.dataset.varName] = input.value;
                });

                varsContainer.innerHTML = '';
                allVars.forEach((varName) => {
                    const isDynamic = Object.prototype.hasOwnProperty.call(dynamicFields, varName);
                    const wrapper = document.createElement('div');

                    const label = document.createElement('label');
                    label.style.fontSize = '12.5px';
                    label.textContent = isDynamic ? `${varName} (auto from ${audience})` : `${varName}`;
                    wrapper.appendChild(label);

                    const input = document.createElement('input');
                    input.type = 'text';
                    input.name = `variables[${varName}]`;
                    input.dataset.varName = varName;
                    input.value = currentValues[varName] ?? '';
                    input.placeholder = isDynamic ? `Auto-filled (${dynamicFields[varName]})` : `Value for {` + `{${varName}}` + `}`;
                    if (isDynamic) {
                        input.style.background = '#f0fdf4';
                        input.style.borderColor = '#86efac';
                    }
                    wrapper.appendChild(input);

                    varsContainer.appendChild(wrapper);
                });
            };

            const syncAudience = () => {
                const audience = currentAudience();
                const isCustom = audience === 'custom';
                field.hidden = !isCustom;
                recipients.required = isCustom;
                userRolesField.hidden = audience !== 'users';

                if (audience === 'operators') {
                    button.textContent = `Send to ${counts.operators} operators`;
                } else if (audience === 'customers') {
                    button.textContent = `Send to ${counts.customers} customers`;
                } else if (audience === 'users') {
                    button.textContent = `Send to website users`;
                } else {
                    button.textContent = 'Send email';
                }

                renderVariables();
            };

            templateSelect.addEventListener('change', () => {
                const tpl = templateSelect.value ? templates[templateSelect.value] : null;
                if (!tpl) {
                    renderVariables();
                    return;
                }
                subjectInput.value = tpl.subject || '';
                window.JsrHtmlEditors?.get('body_html')?.setValue(tpl.body_html || '');

                if (tpl.audience && ['custom', 'operators', 'customers', 'users'].includes(tpl.audience)) {
                    const targetRadio = form.querySelector(`input[name="recipient_type"][value="${tpl.audience}"]`);
                    if (targetRadio && !targetRadio.disabled) {
                        targetRadio.checked = true;
                    }
                }
                syncAudience();
            });

            subjectInput.addEventListener('input', renderVariables);
            form.querySelectorAll('input[name="recipient_type"]').forEach((radio) => radio.addEventListener('change', syncAudience));
            form.addEventListener('submit', () => {
                button.disabled = true;
                button.textContent = 'Sending…';
            });

            syncAudience();
        })();
    </script>
    @endpush
</x-layouts.app>
