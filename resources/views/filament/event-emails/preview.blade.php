<div style="display: flex; flex-direction: column; gap: 0.75rem;">
    <div style="font-size: 0.875rem; line-height: 1.4;">
        <p style="margin: 0; opacity: 0.6;">Subject</p>
        <p style="margin: 0; font-weight: 600;">{{ $subject }}</p>
        <p style="margin: 0.5rem 0 0; font-size: 0.75rem; opacity: 0.6;">Shown for a made-up ticket holder. Each person gets their own name and ticket codes.</p>
    </div>
    <iframe srcdoc="{{ $html }}" title="Email preview" style="display: block; width: 100%; height: 75vh; border: 0; border-radius: 0.75rem; background: #0B0A10;"></iframe>
</div>
