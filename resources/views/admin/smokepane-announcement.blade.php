<section class="an-card">
    <input type="hidden" name="items[{{ $i }}][id]" value="{{ $a['id'] ?? '' }}">
    <label>Title<input class="form-control" name="items[{{ $i }}][title]" value="{{ $a['title'] ?? '' }}" maxlength="80" required></label>
    <label>Message<textarea class="form-control" name="items[{{ $i }}][message]" maxlength="5000" rows="6" required>{{ $a['message'] ?? '' }}</textarea><small class="text-muted">Markdown works. Icons: <code>:rocket:</code>. Image or video: <code>![description](https://example.com/clip.mp4)</code></small></label>
    <div class="an-grid">
        <label>Style<select class="form-control" name="items[{{ $i }}][type]">
            @foreach (['info' => 'Information', 'success' => 'Good news', 'warning' => 'Warning', 'danger' => 'Urgent', 'custom' => 'Custom colour'] as $k => $v)
                <option value="{{ $k }}" {{ ($a['type'] ?? 'info') === $k ? 'selected' : '' }}>{{ $v }}</option>
            @endforeach
        </select></label>
        <label data-color>Colour<input class="form-control" type="color" name="items[{{ $i }}][color]" value="{{ $a['color'] ?? '#a78bfa' }}"></label>
        <label>Closing<select class="form-control" name="items[{{ $i }}][mode]" data-mode>
            @foreach (\Pterodactyl\Services\Smokepane\Announcements::MODES as $k => $v)
                <option value="{{ $k }}" {{ ($a['mode'] ?? 'forever') === $k ? 'selected' : '' }}>{{ $v }}</option>
            @endforeach
        </select></label>
        <label data-hours>Show again after (hours)<input class="form-control" type="number" min="1" max="720" name="items[{{ $i }}][hours]" value="{{ $a['hours'] ?? 24 }}"></label>
        <label>Audience<select class="form-control" name="items[{{ $i }}][audience]">
            <option value="everyone">Everyone</option>
            <option value="admins" {{ ($a['audience'] ?? '') === 'admins' ? 'selected' : '' }}>Administrators</option>
        </select></label>
        <label>Starts (optional)<input class="form-control" type="datetime-local" name="items[{{ $i }}][starts]" value="{{ $a['starts'] ?? '' }}"></label>
        <label>Ends (optional)<input class="form-control" type="datetime-local" name="items[{{ $i }}][ends]" value="{{ $a['ends'] ?? '' }}"></label>
        <label>Link (optional)<input class="form-control" type="url" name="items[{{ $i }}][link]" value="{{ $a['link'] ?? '' }}" placeholder="https://"></label>
        <label>Button text (optional)<input class="form-control" name="items[{{ $i }}][button]" value="{{ $a['button'] ?? '' }}" maxlength="30" placeholder="Read more"></label>
        <label>Where<select class="form-control" name="items[{{ $i }}][scope]">
            <option value="everywhere">Every page, for users with a server on the nodes</option>
            <option value="server" {{ ($a['scope'] ?? '') === 'server' ? 'selected' : '' }}>Only on the pages of servers on the nodes</option>
        </select></label>
    </div>
    <fieldset class="an-nodes">
        <legend>Nodes <small class="text-muted">None ticked means all nodes.</small></legend>
        @foreach ($nodes as $node)
            <label><input type="checkbox" name="items[{{ $i }}][nodes][]" value="{{ $node->id }}" {{ in_array($node->id, $a['nodes'] ?? []) ? 'checked' : '' }}> {{ $node->name }}</label>
        @endforeach
    </fieldset>
    <div class="an-foot">
        <label><input type="checkbox" name="items[{{ $i }}][enabled]" value="1" {{ ($a['enabled'] ?? true) ? 'checked' : '' }}> Published</label>
        @if (!empty($a['id']))
            <label><input type="checkbox" name="items[{{ $i }}][reshow]" value="1"> Show again to people who dismissed it</label>
        @endif
        <button type="button" class="btn btn-danger" data-delete>Delete</button>
    </div>
</section>
