@extends('layouts.admin')

@section('title')
    Administration
@endsection

@section('content-header')
    <h1>Overview<small>A quick glance at your system.</small></h1>
@endsection

@section('content')
<div class="fl-stats">
    <a href="{{ route('admin.servers') }}">Servers<b>{{ \Pterodactyl\Models\Server::count() }}</b></a>
    <a href="{{ route('admin.users') }}">Users<b>{{ \Pterodactyl\Models\User::count() }}</b></a>
    <a href="{{ route('admin.nodes') }}">Nodes<b>{{ \Pterodactyl\Models\Node::count() }}</b></a>
    <a href="{{ route('admin.locations') }}">Locations<b>{{ \Pterodactyl\Models\Location::count() }}</b></a>
</div>
<div class="box">
    <div class="box-header with-border">
        <h3 class="box-title">System information</h3>
    </div>
    <div class="box-body">
        @if ($version->isLatestPanel())
            You are running panel version <code>{{ config('app.version') }}</code>. Your panel is up to date.
        @else
            <span class="label label-warning">Update available</span>
            Version <code>{{ $version->getPanel() }}</code> is out and you are running <code>{{ config('app.version') }}</code>.
            <a href="https://github.com/pterodactyl/panel/releases/v{{ $version->getPanel() }}" target="_blank" rel="noreferrer">Read the release notes</a>.
        @endif
    </div>
</div>
<div class="fl-links">
    <a class="btn" href="{{ $version->getDiscord() }}">Get help on Discord</a>
    <a class="btn" href="https://pterodactyl.io">Documentation</a>
    <a class="btn" href="https://github.com/pterodactyl/panel">GitHub</a>
    <a class="btn" href="{{ $version->getDonations() }}">Support the project</a>
</div>
@endsection
