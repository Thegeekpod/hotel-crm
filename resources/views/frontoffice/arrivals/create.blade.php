@extends('frontoffice.layouts.app')

@section('title', ($mode ?? 'arrival') === 'checkin' ? 'Guest Check-In - Hotel Sagar Sonnet' : 'Add New Arrival - Hotel Sagar Sonnet')

@section('content')
@php
  $isCheckinPage = ($mode ?? 'arrival') === 'checkin';
  $backUrl = $isCheckinPage ? route('frontoffice.reserve') : route('frontoffice.arrivals');
  $backLabel = $isCheckinPage ? 'Back to F.Desk' : 'Back to Arrivals';
@endphp

<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-5 d-flex flex-column gap-3 pms-main-viewport"
      id="reserve-page-container"
      data-mode="{{ $mode ?? 'arrival' }}"
      data-room="{{ $preselectRoom ?? '' }}"
      data-category-id="{{ $preselectCategoryId ?? '' }}"
      data-floor-id="{{ $preselectFloorId ?? '' }}">
  <div class="w-100 mx-auto d-flex flex-column gap-3 pms-page-container">

    <!-- Page Header -->
    <div class="pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white rounded-4 pms-px-5 py-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-3 shadow-sm">
      <div class="d-flex align-items-center pms-gap-3">
        <a href="{{ $backUrl }}" class="pms-w-9 pms-h-9 rounded-3 pms-bg-white-15 pms-hover-bg-white-25 text-white d-flex align-items-center justify-content-center pms-transition-colors flex-shrink-0 text-decoration-none" title="{{ $backLabel }}">
          <i class="fa-solid fa-arrow-left pms-text-xs"></i>
        </a>
        <div>
          <h1 id="reserve-modal-title" class="m-0 pms-text-base pms-sm-text-lg fw-bolder pms-tracking-wide text-white">
            {{ $isCheckinPage ? 'Guest Check-In' : 'Add New Arrival (Advance Booking)' }}
          </h1>
          <div id="reserve-modal-subtitle" class="pms-text-11px pms-text-indigo-100 fw-medium">
            @if($isCheckinPage)
              Hotel Sagar Sonnet &bull; Immediate Check-In (Status: <strong>Checked In</strong>)
            @else
              Hotel Sagar Sonnet &bull; Advance Arrival Registration (Status: <strong>Confirmed</strong>)
            @endif
          </div>
        </div>
      </div>

      <a href="{{ $backUrl }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3-5 py-2 rounded-3 pms-bg-white-15 pms-hover-bg-white-25 text-white pms-text-xs fw-bold pms-transition-colors text-decoration-none align-self-start align-self-sm-auto">
        <i class="fa-solid fa-arrow-left pms-text-10px"></i> {{ $backLabel }}
      </a>
    </div>

    <!-- Full-Page Form Container (uses #reserve-modal id so all shared reservation JS hooks work seamlessly) -->
    <div id="reserve-modal" class="bg-white border pms-border-slate-200 rounded-4 p-3 pms-sm-p-6 shadow-sm" style="display:block;">
      @include('frontoffice.includes.reservation-form-body')
    </div>

  </div>
</main>
@endsection
