@extends('frontoffice.layouts.app')

@section('title', ($mode ?? 'arrival') === 'checkin' ? 'Guest Check-In - Hotel Sagar Sonnet' : 'Add New Arrival - Hotel Sagar Sonnet')

@section('content')
@php
  $isCheckinPage = ($mode ?? 'arrival') === 'checkin';
  $backUrl = $isCheckinPage ? route('frontoffice.reserve') : route('frontoffice.arrivals');
  $backLabel = $isCheckinPage ? 'Back to F.Desk' : 'Back to Arrivals';
@endphp

<main class="flex-1 w-full p-3 sm:p-5 flex flex-col gap-4 pms-main-viewport"
      id="reserve-page-container"
      data-mode="{{ $mode ?? 'arrival' }}"
      data-room="{{ $preselectRoom ?? '' }}"
      data-category-id="{{ $preselectCategoryId ?? '' }}"
      data-floor-id="{{ $preselectFloorId ?? '' }}">
  <div class="w-full mx-auto flex flex-col gap-4 pms-page-container">

    <!-- Page Header -->
    <div class="bg-linear-to-r from-indigo-600 to-indigo-700 text-white rounded-2xl px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
      <div class="flex items-center gap-3">
        <a href="{{ $backUrl }}" class="w-9 h-9 rounded-xl bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition-colors shrink-0 no-underline" title="{{ $backLabel }}">
          <i class="fa-solid fa-arrow-left text-xs"></i>
        </a>
        <div>
          <h1 id="reserve-modal-title" class="m-0 text-base sm:text-lg font-black tracking-wide text-white">
            {{ $isCheckinPage ? 'Guest Check-In' : 'Add New Arrival (Advance Booking)' }}
          </h1>
          <div id="reserve-modal-subtitle" class="text-[11px] text-indigo-100 font-medium">
            @if($isCheckinPage)
              Hotel Sagar Sonnet &bull; Immediate Check-In (Status: <strong>Checked In</strong>)
            @else
              Hotel Sagar Sonnet &bull; Advance Arrival Registration (Status: <strong>Confirmed</strong>)
            @endif
          </div>
        </div>
      </div>

      <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold transition-colors no-underline self-start sm:self-auto">
        <i class="fa-solid fa-arrow-left text-[10px]"></i> {{ $backLabel }}
      </a>
    </div>

    <!-- Full-Page Form Container (uses #reserve-modal id so all shared reservation JS hooks work seamlessly) -->
    <div id="reserve-modal" class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6 shadow-xs" style="display:block;">
      @include('frontoffice.includes.reservation-form-body')
    </div>

  </div>
</main>
@endsection
