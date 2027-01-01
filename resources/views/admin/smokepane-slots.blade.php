@php
    $slots = \Pterodactyl\Http\Middleware\SmokepaneSlots::values($server);
    $defaults = [
        'splits' => \Pterodactyl\Services\Smokepane\SplitService::settings()['default'],
        'proxies' => \Pterodactyl\Services\Smokepane\ReverseProxy::config()['limit'],
        'subdomains' => \Pterodactyl\Services\Smokepane\Subdomains::config()['limit'],
    ];
@endphp
@foreach (['splits' => 'Split Limit', 'subdomains' => 'Subdomain Limit', 'proxies' => 'Reverse Proxy Limit'] as $key => $label)
    <div class="form-group col-xs-6">
        <label for="smokepane_{{ $key }}" class="control-label">{{ $label }}</label>
        <input type="number" min="0" max="100" id="smokepane_{{ $key }}" name="smokepane_{{ $key }}" class="form-control" value="{{ old('smokepane_' . $key, $slots[$key]) }}" placeholder="Default ({{ $defaults[$key] }})">
        <p class="text-muted small">Empty uses the default.</p>
    </div>
@endforeach
