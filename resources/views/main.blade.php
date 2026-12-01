@extends('layouts.mainapp')

@section('content')
    @if (session('password_reset_status'))
        <div class="alert alert-success text-center mb-0" role="status">{{ session('password_reset_status') }}</div>
    @endif
    <div id="usr-page-container"></div>
@endsection
