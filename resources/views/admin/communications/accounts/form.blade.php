<x-layouts.app title="{{ $account->exists ? 'Edit Email Account' : 'Add Email Account' }} | JSR Aviation">
    @include('admin.communications.partials.header', ['heading' => $account->exists ? 'Edit email account' : 'Add email account'])

    @if($errors->any())
        <div class="alert alert-danger">
            <div>
                <strong>Please fix the following:</strong>
                <ul style="margin:6px 0 0;padding-left:18px;">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        </div>
    @endif

    <section class="card">
        <form method="POST" action="{{ $account->exists ? route('admin.communications.accounts.update', $account) : route('admin.communications.accounts.store') }}">
            @csrf
            @if($account->exists)
                @method('PUT')
            @endif

            <div class="form-grid">
                <div>
                    <label for="label">Account Label *</label>
                    <input id="label" name="label" required maxlength="100" value="{{ old('label', $account->label) }}" placeholder="Bookings Desk">
                </div>
                <div>
                    <label for="email">Email Address *</label>
                    <input id="email" name="email" type="email" required maxlength="255" value="{{ old('email', $account->email) }}" placeholder="bookings@jsraviation.co.in">
                </div>
                <div>
                    <label for="from_name">Display Sender Name</label>
                    <input id="from_name" name="from_name" maxlength="150" value="{{ old('from_name', $account->from_name) }}" placeholder="JSR Aviation Bookings">
                </div>
                <div style="display:flex;align-items:flex-end;gap:18px;padding-bottom:8px;">
                    <label style="display:inline-flex;align-items:center;gap:6px;margin:0;cursor:pointer;">
                        <input type="checkbox" name="is_default" value="1" @checked(old('is_default', $account->is_default)) style="width:auto;">
                        <span>Set as default sending email</span>
                    </label>
                    <label style="display:inline-flex;align-items:center;gap:6px;margin:0;cursor:pointer;">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $account->exists ? $account->is_active : true)) style="width:auto;">
                        <span>Active</span>
                    </label>
                </div>
            </div>

            <hr style="border:0;border-top:1px solid var(--border-light);margin:24px 0;">

            <h3 style="margin:0 0 6px;">Outbound SMTP (Optional)</h3>
            <p class="muted small" style="margin:0 0 14px;">Leave blank to send through your server's default <code>.env</code> SMTP settings using the email address above.</p>
            <div class="form-grid">
                <div>
                    <label for="smtp_host">SMTP Host</label>
                    <input id="smtp_host" name="smtp_host" value="{{ old('smtp_host', $account->smtp_host) }}" placeholder="jsraviation.co.in">
                </div>
                <div>
                    <label for="smtp_port">SMTP Port</label>
                    <input id="smtp_port" name="smtp_port" type="number" value="{{ old('smtp_port', $account->smtp_port) }}" placeholder="465">
                </div>
                <div>
                    <label for="smtp_encryption">Encryption</label>
                    <select id="smtp_encryption" name="smtp_encryption">
                        <option value="">Default</option>
                        <option value="ssl" @selected(old('smtp_encryption', $account->smtp_encryption) === 'ssl')>SSL / SMTPS</option>
                        <option value="tls" @selected(old('smtp_encryption', $account->smtp_encryption) === 'tls')>TLS / STARTTLS</option>
                    </select>
                </div>
                <div>
                    <label for="smtp_username">SMTP Username</label>
                    <input id="smtp_username" name="smtp_username" value="{{ old('smtp_username', $account->smtp_username) }}" placeholder="bookings@jsraviation.co.in">
                </div>
                <div class="full-width">
                    <label for="smtp_password">SMTP Password {{ $account->smtp_password ? '(leave blank to keep existing)' : '' }}</label>
                    <input id="smtp_password" name="smtp_password" type="password" autocomplete="new-password" placeholder="{{ $account->smtp_password ? '••••••••' : 'Enter SMTP password' }}">
                </div>
            </div>

            <hr style="border:0;border-top:1px solid var(--border-light);margin:24px 0;">

            <h3 style="margin:0 0 6px;">Inbound IMAP (Optional)</h3>
            <p class="muted small" style="margin:0 0 14px;">Configure IMAP credentials to sync this mailbox's own inbox into the admin panel every 5 minutes.</p>
            <div class="form-grid">
                <div>
                    <label for="imap_host">IMAP Host</label>
                    <input id="imap_host" name="imap_host" value="{{ old('imap_host', $account->imap_host) }}" placeholder="jsraviation.co.in">
                </div>
                <div>
                    <label for="imap_port">IMAP Port</label>
                    <input id="imap_port" name="imap_port" type="number" value="{{ old('imap_port', $account->imap_port) }}" placeholder="993">
                </div>
                <div>
                    <label for="imap_encryption">Encryption</label>
                    <select id="imap_encryption" name="imap_encryption">
                        <option value="">Default</option>
                        <option value="ssl" @selected(old('imap_encryption', $account->imap_encryption) === 'ssl')>SSL</option>
                        <option value="tls" @selected(old('imap_encryption', $account->imap_encryption) === 'tls')>TLS</option>
                    </select>
                </div>
                <div>
                    <label for="imap_username">IMAP Username</label>
                    <input id="imap_username" name="imap_username" value="{{ old('imap_username', $account->imap_username) }}" placeholder="bookings@jsraviation.co.in">
                </div>
                <div>
                    <label for="imap_password">IMAP Password {{ $account->imap_password ? '(leave blank to keep existing)' : '' }}</label>
                    <input id="imap_password" name="imap_password" type="password" autocomplete="new-password" placeholder="{{ $account->imap_password ? '••••••••' : 'Enter IMAP password' }}">
                </div>
                <div style="display:flex;align-items:flex-end;padding-bottom:8px;">
                    <label style="display:inline-flex;align-items:center;gap:6px;margin:0;cursor:pointer;">
                        <input type="checkbox" name="imap_validate_cert" value="1" @checked(old('imap_validate_cert', $account->exists ? $account->imap_validate_cert : true)) style="width:auto;">
                        <span>Validate TLS certificate</span>
                    </label>
                </div>
            </div>

            <hr style="border:0;border-top:1px solid var(--border-light);margin:24px 0;">

            <h3 style="margin:0 0 6px;">Custom Email Signature (Optional)</h3>
            <p class="muted small" style="margin:0 0 10px;">Overrides the default "Thanks &amp; Regards, JSR AVIATION Team" greeting when sending from this email address.</p>
            @include('admin.communications.partials.html-editor', [
                'id' => 'signature_html',
                'name' => 'signature_html',
                'value' => old('signature_html', $account->signature_html ?? ''),
                'required' => false,
                'minHeight' => '120px',
            ])

            <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:20px;">
                <a class="button button-secondary" href="{{ route('admin.communications.accounts.index') }}">Cancel</a>
                <button class="button" type="submit">{{ $account->exists ? 'Save account' : 'Add email account' }}</button>
            </div>
        </form>
    </section>
</x-layouts.app>
