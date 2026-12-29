@extends('layouts.admin')

@section('title')
    Server Splitter
@endsection

@section('content-header')
    <h1>Server Splitter<small>Let owners divide one server into several.</small></h1>
@endsection

@section('content')
<form action="{{ route('admin.smokepane.splitter') }}" method="POST">
    @csrf
    <div class="box">
        <div class="box-header with-border"><h3 class="box-title">Settings</h3></div>
        <div class="box-body">
            <label class="checkbox-inline"><input type="checkbox" name="enabled" value="1" {{ $settings['enabled'] ? 'checked' : '' }}> Enable Server Splitter</label>
            <div class="row" style="margin-top:16px">
                @foreach (['default' => 'Default splits per server', 'memory' => 'Minimum memory (MiB)', 'cpu' => 'Minimum CPU (%)', 'disk' => 'Minimum disk (MiB)', 'databases' => 'Minimum databases', 'allocations' => 'Minimum extra ports', 'backups' => 'Minimum backups'] as $key => $label)
                    <div class="col-sm-6 col-md-3 form-group">
                        <label for="sp-{{ $key }}">{{ $label }}</label>
                        <input class="form-control" type="number" min="0" id="sp-{{ $key }}" name="{{ $key }}" value="{{ old($key, $settings[$key]) }}" required>
                    </div>
                @endforeach
            </div>
            <p class="help-block">Minimums apply to every split and to what the main server keeps. Servers with unlimited (0) memory, CPU or disk cannot be split.</p>
            <label for="sp-eggs">Extra server types a split may use</label>
            <select class="form-control" id="sp-eggs" name="eggs[]" multiple size="8">
                @foreach ($eggs as $egg)
                    <option value="{{ $egg->id }}" {{ in_array($egg->id, $settings['eggs']) ? 'selected' : '' }}>{{ $egg->nest->name }} / {{ $egg->name }}</option>
                @endforeach
            </select>
            <p class="help-block">The main server’s own type is always allowed.</p>
        </div>
        <div class="box-footer"><button type="submit" class="btn btn-primary pull-right">Save settings</button></div>
    </div>
</form>

<div class="box">
    <div class="box-header with-border">
        <h3 class="box-title">Assign splits</h3>
        <form method="GET" action="{{ route('admin.smokepane.splitter') }}" style="margin-top:10px">
            <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Search by name or short ID, then press Enter" aria-label="Search servers">
        </form>
    </div>
    <form action="{{ route('admin.smokepane.splitter.assign') }}" method="POST">
        @csrf
        <div class="box-body table-responsive no-padding">
            <table class="table">
                <thead><tr><th>Server</th><th>Owner</th><th>Limits</th><th>Used</th><th>Splits allowed</th></tr></thead>
                <tbody>
                    @forelse ($servers as $server)
                        <tr>
                            <td><a href="{{ route('admin.servers.view', $server->id) }}">{{ $server->name }}</a></td>
                            <td>{{ $server->user->username }}</td>
                            <td>{{ $server->memory }} MiB · {{ $server->cpu }}% · {{ $server->disk }} MiB</td>
                            <td>{{ $used[$server->id] ?? 0 }}</td>
                            <td><input class="form-control" type="number" min="0" max="100" name="splits[{{ $server->id }}]" value="{{ $limits[$server->id] ?? '' }}" placeholder="Default ({{ $settings['default'] }})" aria-label="Splits for {{ $server->name }}"></td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No servers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="box-footer">
            {{ $servers->links() }}
            <button type="submit" class="btn btn-primary pull-right">Assign splits</button>
        </div>
    </form>
</div>
@endsection
