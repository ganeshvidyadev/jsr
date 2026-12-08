<x-layouts.app title="Email Templates | JSR Aviation">
    @include('admin.communications.partials.header', ['heading' => 'Email templates'])

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; gap: 12px; flex-wrap: wrap;">
        <p class="muted" style="margin: 0;">Create reusable HTML email templates with dynamic variables like <code>@{{company_name}}</code>, <code>@{{customer_name}}</code>, or custom placeholders.</p>
        <a class="button" href="{{ route('admin.communications.templates.create') }}">+ New HTML Template</a>
    </div>

    <section class="card card-flush">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Template Name</th>
                        <th>Audience</th>
                        <th>Subject</th>
                        <th>Variables</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($templates as $template)
                        <tr>
                            <td>
                                <a href="{{ route('admin.communications.templates.edit', $template) }}" style="font-weight: 700;">
                                    {{ $template->name }}
                                </a>
                            </td>
                            <td>
                                <span class="badge badge-info">{{ str($template->audience)->title() }}</span>
                            </td>
                            <td>{{ \Illuminate\Support\Str::limit($template->subject, 60) }}</td>
                            <td>
                                @if(!empty($template->variables))
                                    <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                                        @foreach($template->variables as $var)
                                            <code style="font-size: 11px; background: var(--bg-muted); padding: 2px 6px; border-radius: 4px;">&#123;&#123;{{ $var }}&#125;&#125;</code>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="muted">None</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $template->is_active ? 'badge-success' : 'badge-neutral' }}">
                                    {{ $template->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 8px; align-items: center;">
                                    <a class="button button-sm" href="{{ route('admin.communications.create', ['template_id' => $template->id]) }}">Use</a>
                                    <a class="button button-secondary button-sm" href="{{ route('admin.communications.templates.edit', $template) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.communications.templates.destroy', $template) }}" onsubmit="return confirm('Delete this template?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="button button-danger button-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <h3>No custom email templates yet</h3>
                                    <p>Create an HTML template with dynamic variables for operators, customers, or staff.</p>
                                    <a class="button" href="{{ route('admin.communications.templates.create') }}">+ Create HTML Template</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($templates->hasPages())
            <div class="card-footer">{{ $templates->links() }}</div>
        @endif
    </section>
</x-layouts.app>
