<section class="rl-role">
    <div class="rl-head">
        <input class="form-control" name="roles[{{ $id }}][name]" value="{{ $role['name'] ?? '' }}" placeholder="Role name, such as Support" aria-label="Role name" maxlength="40" required>
        <button type="button" class="btn btn-danger" data-delete>Delete role</button>
    </div>
    @foreach (\Pterodactyl\Services\Smokepane\Roles::PERMISSIONS as $group => [$title, , $description, $permissions])
        <fieldset class="rl-group">
            <div class="rl-group-head">
                <b>{{ $title }}</b>
                <label><input type="checkbox" data-all> Select all</label>
            </div>
            <p class="text-muted">{{ $description }}</p>
            @foreach ($permissions as $permission => $help)
                <label class="rl-perm">
                    <input type="checkbox" name="roles[{{ $id }}][perms][]" value="{{ $group }}.{{ $permission }}" {{ in_array("$group.$permission", $role['perms'] ?? [], true) ? 'checked' : '' }}>
                    <span><b>{{ $permission }}</b><small>{{ $help }}</small></span>
                </label>
            @endforeach
        </fieldset>
    @endforeach
</section>
