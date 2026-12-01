@extends('frontoffice.layouts.app')

@section('title', 'Direct Checkout & Settlement - Hotel Sagar Sonnet PMS')

@section('content')
  @include('frontoffice.includes.direct-checkout-modal', ['isPage' => true])
@endsection
