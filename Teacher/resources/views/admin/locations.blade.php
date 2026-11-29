@extends('admin.layout')

@section('title', __('app.ui.nav_locations'))
@section('heading', __('app.ui.heading_locations'))

@section('content')
  @include('admin._crud', [
    'addLabel' => __('app.ui.add_new_location'),
    'searchPlaceholder' => __('app.ui.search_location_ph'),
  ])
@endsection

@push('scripts')
  <script>Admin.init('locations');</script>
@endpush
