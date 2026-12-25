@extends('userauth::layouts.afterLogin')

@section('title', Lang::get('userauth::permission.header_list'))

@section('content')
    <x-kit::card-main>
        <x-kit::card-main-header>
            <h1>@lang('userauth::permission.header_list')</h1>
            @include('include.breadcrumb')
        </x-kit::card-main-header>
        <x-kit::card-body>
            @include('include.message')

            <table class="userauth-tabelle data-table">
                <thead>
                <tr>
                    <th>@lang('userauth::permission.id')</th>
                    <th>@lang('userauth::permission.permission_display')</th>
                    <th>@lang('userauth::permission.permission')</th>
                    <th class="userauth-aktionen">
                        @hasPermission('permission_create')
                            <x-kit::button-create :route="route('permission.create')">@lang('userauth::button.addPermission')</x-kit::button-create>
                        @endhasPermission
                    </th>
                </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </x-kit::card-body>
    </x-kit::card-main>

    @include('userauth::partials.loeschen', [
        'titel' => __('userauth::permission.delete_titel'),
        'body' => __('userauth::permission.delete_frage'),
        'route' => route('permission.delete', 0),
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
                url: "{{ route('permission') }}",
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            },
            columns: [
                { data: 'id', name: 'id', className: 'userauth-zahl' },
                { data: 'group_display', name: 'group_display' },
                { data: 'group_name', name: 'group_name' },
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
