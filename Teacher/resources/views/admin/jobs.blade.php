@extends('admin.layout')

@section('title', __('app.ui.nav_jobs'))
@section('heading', __('app.ui.heading_jobs'))

@section('content')
  @include('admin._crud', [
    'addLabel' => __('app.ui.add_new_job'),
    'searchPlaceholder' => __('app.ui.search_job_ph'),
  ])
@endsection

@push('scripts')
  <script>Admin.init('jobs');</script>
@endpush
