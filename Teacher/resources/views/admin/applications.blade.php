@extends('admin.layout')

@section('title', __('app.ui.nav_applications'))
@section('heading', __('app.ui.heading_applications'))

@section('content')
  @include('admin._crud', [
    'addLabel' => __('app.ui.add_new_application'),
    'searchPlaceholder' => __('app.ui.search_application_ph'),
  ])
@endsection

@push('scripts')
  <script>Admin.init('applications');</script>
@endpush
