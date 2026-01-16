@props(['title', 'date', 'location', 'price', 'image', 'ticketStock' => 0, 'href' => null])

@php
// Format Indonesian price
$formattedPrice = $price ? 'Rp ' . number_format($price, 0, ',', '.') : 'Harga tidak tersedia';

$formattedDate = $date
? \Carbon\Carbon::parse($date)->locale('id')->translatedFormat('d F Y, H:i')
: 'Tanggal tidak tersedia';

// Safe image URL: use external URL if provided, otherwise use asset (storage path)
$imageUrl = $image
? (filter_var($image, FILTER_VALIDATE_URL)
? $image
: asset('images/events/' . $image))
: asset('images/konser.jpeg');

// Calculate ticket availability percentage (assuming max 100 tickets for percentage)
$availabilityPercentage = $ticketStock > 0 ? min(($ticketStock / 100) * 100, 100) : 0;
$availabilityStatus = $ticketStock > 50 ? 'Tersedia' : ($ticketStock > 0 ? 'Terbatas' : 'Habis');
$barColor = $ticketStock > 50 ? 'bg-green-500' : ($ticketStock > 0 ? 'bg-yellow-500' : 'bg-red-500');
@endphp

<a href="{{ $href ?? '#' }}" class="block">
    <div class="card bg-base-100 shadow-sm hover:shadow-md transition-shadow duration-300">
        <div class="h-48 overflow-hidden bg-gray-100 rounded-t-lg flex items-center justify-center relative">
            <img 
                src="{{ $imageUrl }}" 
                alt="{{ $title }}" 
                class="max-w-full max-h-full object-contain"
            >
            @if($ticketStock == 0)
            <div class="absolute inset-0 bg-black bg-opacity-60 flex items-center justify-center">
                <span class="text-white font-bold text-xl">SOLD OUT</span>
            </div>
            @endif
        </div>

        <div class="card-body p-4">
            <h2 class="card-title text-base">
                {{ $title }}
            </h2>

            <div class="flex items-center gap-2 text-sm text-gray-600 mt-2">
                <i class="bi bi-calendar-event"></i>
                <span class="text-xs">{{ $formattedDate }}</span>
            </div>

            <div class="flex items-center gap-2 text-sm text-gray-600 mt-1">
                <i class="bi bi-geo-alt-fill"></i>
                <span class="text-xs">{{ $location }}</span>
            </div>

            <div class="mt-3">
                <div class="flex justify-between items-center mb-1">
                    <span class="text-xs font-medium text-gray-600">Ketersediaan:</span>
                    <span class="text-xs font-semibold {{ $ticketStock > 0 ? 'text-green-600' : 'text-red-600' }}">
                        {{ $availabilityStatus }}
                    </span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="{{ $barColor }} h-2 rounded-full transition-all duration-300" style="width: {{ $availabilityPercentage }}%"></div>
                </div>
            </div>

            <p class="font-bold text-lg text-blue-600 mt-3">
                {{ $formattedPrice }}
            </p>

        </div>
    </div>
</a>