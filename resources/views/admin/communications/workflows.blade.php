<x-layouts.app title="Booking Mail Workflows | JSR Aviation">
    @include('admin.communications.partials.header', ['heading' => 'Booking mail workflows & reminders'])

    <div class="card" style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
        <div>
            <h2 style="margin: 0 0 4px;">Automated Booking &amp; Reminder Emails</h2>
            <p class="muted" style="margin: 0;">Manage HTML templates for every booking stage and automated cron departure reminders (24 hours &amp; 2 hours before flight).</p>
        </div>
        <form method="POST" action="{{ route('admin.communications.run-reminders') }}">
            @csrf
            <button type="submit" class="button button-secondary">⏱ Run 24h / 2h Reminder Cron Now</button>
        </form>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 18px;">
        @foreach($events as $event)
            @php $tpl = $workflowTemplates->get($event->value); @endphp
            <section class="card" style="display: flex; flex-direction: column; justify-content: space-between; gap: 14px;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: start; gap: 10px;">
                        <div>
                            <span class="badge badge-info" style="font-size: 11px;">{{ ucfirst($event->audience()) }}</span>
                            <h3 style="margin: 8px 0 4px; font-size: 16px;">{{ $event->label() }}</h3>
                        </div>
                        <span class="badge {{ ($tpl?->is_active ?? true) ? 'badge-success' : 'badge-neutral' }}">
                            {{ ($tpl?->is_active ?? true) ? 'Active' : 'Disabled' }}
                        </span>
                    </div>
                    <p class="muted" style="font-size: 13px; margin: 6px 0 12px;">{{ $event->description() }}</p>

                    <div style="background: var(--bg-subtle); border: 1px solid var(--border-light); border-radius: 8px; padding: 10px 12px; font-size: 12.5px;">
                        <div class="muted" style="font-size: 11px; text-transform: uppercase; font-weight: 700;">Subject Template</div>
                        <div style="font-weight: 600; margin-top: 2px;">{{ $tpl?->subject ?? $event->defaultSubject() }}</div>
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; border-top: 1px solid var(--border-light); padding-top: 12px;">
                    <code style="font-size: 11px; color: var(--text-muted);">{{ $event->value }}</code>
                    @if($tpl)
                        <a class="button button-sm" href="{{ route('admin.communications.templates.edit', $tpl) }}">Edit HTML Template</a>
                    @endif
                </div>
            </section>
        @endforeach
    </div>
</x-layouts.app>
