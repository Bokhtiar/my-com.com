<!DOCTYPE html>
<html lang="en">
<body style="margin:0;background:#f8f7f4;font-family:Arial,Helvetica,sans-serif;color:#1f2a2e">
    <div style="max-width:480px;margin:0 auto;padding:32px 20px">
        <div style="background:#ffffff;border-radius:16px;padding:32px">
            <p style="margin:0 0 4px;font-size:20px;font-weight:bold">{{ $store->name }}</p>
            <p style="margin:0 0 24px;color:#6b7478;font-size:14px">on {{ config('lavirax.name') }}</p>

            <p style="font-size:15px;line-height:1.6">
                {{ $invitation->inviter?->name ?? 'The store owner' }} invited you to join <strong>{{ $store->name }}</strong>
                as <strong>{{ $invitation->role->label() }}</strong> ({{ $invitation->role->description() }}).
            </p>

            <p style="margin:28px 0">
                <a href="{{ $link }}" style="display:inline-block;background:#31655b;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 22px;border-radius:12px">Accept invitation</a>
            </p>

            <p style="font-size:13px;color:#6b7478;line-height:1.6">
                This link works until {{ $invitation->expires_at->format('d M Y') }}.
                If you were not expecting this, you can ignore this email.
            </p>
        </div>
    </div>
</body>
</html>
