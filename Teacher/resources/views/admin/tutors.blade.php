@extends('admin.layout')

@section('title', __('app.ui.nav_tutors'))
@section('heading', __('app.ui.heading_tutors'))

@section('content')
  @include('admin._crud', [
    'addLabel' => __('app.ui.add_new_tutor'),
    'searchPlaceholder' => __('app.ui.search_tutor_ph'),
  ])
@endsection

@push('scripts')
  <script>Admin.init('tutors');</script>
@endpush
