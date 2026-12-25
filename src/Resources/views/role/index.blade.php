@extends('userauth::layouts.afterLogin')

@section('title', Lang::get('userauth::role.header_list'))

@section('content')
    <x-kit::card-main>
        <x-kit::card-main-header>
            <h1>@lang('userauth::role.header_list')</h1>
            @include('include.breadcrumb')
        </x-kit::card-main-header>
        <x-kit::card-body>
            @include('include.message')

            <table class="userauth-tabelle data-table">
                <thead>
                    <tr>
                        <th>@lang('userauth::role.id')</th>
                        <th>@lang('userauth::role.role_display')</th>
                        <th>@lang('userauth::role.role')</th>
                        <th class="userauth-aktionen">
                            @hasPermission('role_create')
                                <x-kit::button-create :route="route('role.create')">@lang('userauth::button.addRole')</x-kit::button-create>
                            @endhasPermission()
                        </th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </x-kit::card-body>
    </x-kit::card-main>

    @include('userauth::partials.loeschen', [
        'titel' => __('userauth::role.delete_titel'),
        'body' => __('userauth::role.delete_frage'),
        'route' => route('role.delete', 0),
    ])
@stop

@push('userauth-scripts')
<script>
(function () {
    @include('userauth::partials.datatable-layout')

    function start() {
        new DataTable('.data-table', {
            processing: true,
            serverSide: true,
            responsive: true,
            ...userauthDtLayout(),
            language: { url: "{{ asset("vendor/laravelkit/DataTable_DE.json") }}" },
            ajax: {
                url: "{{ route('role') }}",
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            },
            columns: [
                { data: 'id', name: 'id', className: 'userauth-zahl' },
                { data: 'role_display', name: 'role_display' },
                { data: 'role', name: 'role' },
                { data: 'action', name: 'action', orderable: false, searchable: false, className: 'userauth-aktionen' },
            ],
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
</script>
@endpush
