<section class="an-card">
    <input type="hidden" name="items[{{ $i }}][id]" value="{{ $a['id'] ?? '' }}">
    <label>Title<input class="form-control" name="items[{{ $i }}][title]" value="{{ $a['title'] ?? '' }}" maxlength="80" required></label>
    <label>Message<textarea class="form-control" name="items[{{ $i }}][message]" maxlength="600" rows="3" required>{{ $a['message'] ?? '' }}</textarea></label>
    <div class="an-grid">
        <label>Style<select class="form-control" name="items[{{ $i }}][type]">
            @foreach (['info' => 'Information', 'success' => 'Good news', 'warning' => 'Warning', 'danger' => 'Urgent'] as $k => $v)
                <option value="{{ $k }}" {{ ($a['type'] ?? 'info') === $k ? 'selected' : '' }}>{{ $v }}</option>
            @endforeach
        </select></label>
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
        <label>Only users on these nodes<select class="form-control" name="items[{{ $i }}][nodes][]" multiple size="3">
            @foreach ($nodes as $node)
                <option value="{{ $node->id }}" {{ in_array($node->id, $a['nodes'] ?? []) ? 'selected' : '' }}>{{ $node->name }}</option>
            @endforeach
        </select></label>
    </div>
    <div class="an-foot">
        <label><input type="checkbox" name="items[{{ $i }}][enabled]" value="1" {{ ($a['enabled'] ?? true) ? 'checked' : '' }}> Published</label>
        @if (!empty($a['id']))
            <label><input type="checkbox" name="items[{{ $i }}][reshow]" value="1"> Show again to people who dismissed it</label>
        @endif
        <button type="button" class="btn btn-danger" data-delete>Delete</button>
    </div>
</section>
