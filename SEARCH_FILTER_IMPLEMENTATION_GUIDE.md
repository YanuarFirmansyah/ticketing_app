# 🔍 PANDUAN IMPLEMENTASI FITUR SEARCH & FILTER EVENTS

## 🎯 OVERVIEW
Fitur Search & Filter memungkinkan user untuk mencari dan menyaring event berdasarkan:
- **Kata kunci** (judul/deskripsi event)
- **Kategori** event
- **Range harga** tiket
- **Tanggal** event
- **Lokasi** event

---

## 📋 STEP-BY-STEP IMPLEMENTASI

### **STEP 1: Update Model - Event.php**

**File: `app/Models/Event.php`**

**Tambah scope methods untuk filtering:**
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'kategori_id',
        'judul',
        'deskripsi',
        'lokasi',
        'tanggal_waktu',
        'gambar',
    ];

    protected $casts = [
        'tanggal_waktu' => 'datetime',
    ];

    // Existing relationships...

    /**
     * Scope untuk search berdasarkan judul atau deskripsi
     */
    public function scopeSearch(Builder $query, string $keyword): Builder
    {
        return $query->where('judul', 'like', "%{$keyword}%")
                     ->orWhere('deskripsi', 'like', "%{$keyword}%")
                     ->orWhere('lokasi', 'like', "%{$keyword}%");
    }

    /**
     * Scope untuk filter berdasarkan kategori
     */
    public function scopeByCategory(Builder $query, int $categoryId): Builder
    {
        return $query->where('kategori_id', $categoryId);
    }

    /**
     * Scope untuk filter berdasarkan range harga
     */
    public function scopeByPriceRange(Builder $query, float $minPrice, float $maxPrice): Builder
    {
        return $query->whereHas('tikets', function ($q) use ($minPrice, $maxPrice) {
            $q->where('harga', '>=', $minPrice)
              ->where('harga', '<=', $maxPrice);
        });
    }

    /**
     * Scope untuk filter berdasarkan tanggal mulai
     */
    public function scopeUpcomingOnly(Builder $query): Builder
    {
        return $query->where('tanggal_waktu', '>=', now());
    }

    /**
     * Scope untuk filter berdasarkan range tanggal
     */
    public function scopeByDateRange(Builder $query, string $startDate, string $endDate): Builder
    {
        return $query->whereBetween('tanggal_waktu', [
            date('Y-m-d H:i:s', strtotime($startDate)),
            date('Y-m-d H:i:s', strtotime($endDate . ' 23:59:59'))
        ]);
    }

    /**
     * Scope untuk sort berdasarkan parameter
     */
    public function scopeSortBy(Builder $query, string $sortBy = 'latest'): Builder
    {
        switch ($sortBy) {
            case 'oldest':
                return $query->orderBy('tanggal_waktu', 'asc');
            case 'popular':
                return $query->withCount('orders')
                            ->orderBy('orders_count', 'desc');
            case 'price_asc':
                return $query->join('tikets', 'events.id', '=', 'tikets.event_id')
                            ->select('events.*')
                            ->orderBy('tikets.harga', 'asc');
            case 'price_desc':
                return $query->join('tikets', 'events.id', '=', 'tikets.event_id')
                            ->select('events.*')
                            ->orderBy('tikets.harga', 'desc');
            default: // latest
                return $query->orderBy('tanggal_waktu', 'desc');
        }
    }

    /**
     * Scope untuk apply multiple filters sekaligus
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        // Search
        if (!empty($filters['search'])) {
            $query->search($filters['search']);
        }

        // Category
        if (!empty($filters['category_id'])) {
            $query->byCategory($filters['category_id']);
        }

        // Price range
        if (!empty($filters['min_price']) && !empty($filters['max_price'])) {
            $query->byPriceRange(
                (float)$filters['min_price'],
                (float)$filters['max_price']
            );
        }

        // Date range
        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $query->byDateRange($filters['start_date'], $filters['end_date']);
        }

        // Upcoming events only
        if (!empty($filters['upcoming'])) {
            $query->upcomingOnly();
        }

        // Sort
        $sortBy = $filters['sort_by'] ?? 'latest';
        $query->sortBy($sortBy);

        return $query;
    }
}
```

---

### **STEP 2: Buat/Update Controller - EventController**

**File: `app/Http/Controllers/User/EventController.php`**

```php
<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Kategori;
use App\Models\Tiket;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * Tampil halaman listing events dengan search & filter
     */
    public function index(Request $request): View
    {
        // Prepare filter array
        $filters = [
            'search' => $request->input('search', ''),
            'category_id' => $request->input('category_id', ''),
            'min_price' => $request->input('min_price', ''),
            'max_price' => $request->input('max_price', ''),
            'start_date' => $request->input('start_date', ''),
            'end_date' => $request->input('end_date', ''),
            'upcoming' => $request->input('upcoming', 1),
            'sort_by' => $request->input('sort_by', 'latest'),
        ];

        // Query events dengan filter
        $events = Event::filter($filters)
                      ->paginate(12)
                      ->appends($request->query());

        // Get all categories untuk dropdown
        $categories = Kategori::all();

        // Get min & max price untuk range slider
        $priceRange = Tiket::selectRaw('MIN(harga) as min_price, MAX(harga) as max_price')
                           ->first();

        return view('events.index', compact(
            'events',
            'categories',
            'priceRange',
            'filters'
        ));
    }

    /**
     * Tampil detail event
     */
    public function show(Event $event): View
    {
        $event->load('tikets', 'kategori', 'user', 'favoritedBy');
        
        return view('events.show', compact('event'));
    }

    /**
     * AJAX endpoint untuk search live
     */
    public function search(Request $request)
    {
        $keyword = $request->input('q', '');

        if (strlen($keyword) < 2) {
            return response()->json([]);
        }

        $events = Event::search($keyword)
                      ->upcomingOnly()
                      ->limit(10)
                      ->get(['id', 'judul', 'lokasi', 'tanggal_waktu']);

        return response()->json($events);
    }

    /**
     * AJAX endpoint untuk get price range
     */
    public function getPriceRange()
    {
        $range = Tiket::selectRaw('MIN(harga) as min, MAX(harga) as max')
                     ->first();

        return response()->json([
            'min' => (int)$range->min,
            'max' => (int)$range->max,
        ]);
    }
}
```

---

### **STEP 3: Update Routes**

**File: `routes/web.php`**

**Update atau tambah routes untuk events:**
```php
// Events - Search & Filter
Route::get('/events', [UserEventController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [UserEventController::class, 'show'])->name('events.show');

// AJAX endpoints
Route::get('/api/events/search', [UserEventController::class, 'search'])->name('events.search');
Route::get('/api/events/price-range', [UserEventController::class, 'getPriceRange'])->name('events.price-range');
```

---

### **STEP 4: Buat View - Events Listing**

**File: `resources/views/events/index.blade.php`**

```blade
@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold">🎟️ Jelajahi Event</h1>
        <p class="text-gray-600 mt-2">Temukan event favorit Anda</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
        <!-- SIDEBAR FILTER -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow p-6 sticky top-4">
                <h3 class="text-lg font-bold mb-6">🔍 Filter</h3>

                <form id="filterForm" method="GET" action="{{ route('events.index') }}" class="space-y-6">
                    <!-- Search -->
                    <div>
                        <label class="block text-sm font-semibold mb-2">Cari Event</label>
                        <input 
                            type="text" 
                            name="search" 
                            value="{{ $filters['search'] }}"
                            placeholder="Nama, deskripsi, lokasi..."
                            class="input input-bordered w-full"
                            id="searchInput"
                        >
                    </div>

                    <!-- Category Filter -->
                    <div>
                        <label class="block text-sm font-semibold mb-2">📂 Kategori</label>
                        <select 
                            name="category_id" 
                            class="select select-bordered w-full"
                        >
                            <option value="">Semua Kategori</option>
                            @foreach($categories as $category)
                            <option 
                                value="{{ $category->id }}"
                                {{ $filters['category_id'] == $category->id ? 'selected' : '' }}
                            >
                                {{ $category->nama }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Price Range Filter -->
                    <div>
                        <label class="block text-sm font-semibold mb-2">💰 Harga Tiket</label>
                        <div class="space-y-3">
                            <div>
                                <label class="text-xs text-gray-600">Harga Minimum</label>
                                <input 
                                    type="number" 
                                    name="min_price" 
                                    value="{{ $filters['min_price'] }}"
                                    placeholder="0"
                                    class="input input-bordered w-full"
                                    min="0"
                                >
                            </div>
                            <div>
                                <label class="text-xs text-gray-600">Harga Maksimum</label>
                                <input 
                                    type="number" 
                                    name="max_price" 
                                    value="{{ $filters['max_price'] }}"
                                    placeholder="{{ $priceRange->max_price }}"
                                    class="input input-bordered w-full"
                                    max="{{ $priceRange->max_price }}"
                                >
                            </div>
                        </div>
                    </div>

                    <!-- Date Range Filter -->
                    <div>
                        <label class="block text-sm font-semibold mb-2">📅 Tanggal Event</label>
                        <div class="space-y-3">
                            <div>
                                <label class="text-xs text-gray-600">Dari Tanggal</label>
                                <input 
                                    type="date" 
                                    name="start_date" 
                                    value="{{ $filters['start_date'] }}"
                                    class="input input-bordered w-full"
                                >
                            </div>
                            <div>
                                <label class="text-xs text-gray-600">Sampai Tanggal</label>
                                <input 
                                    type="date" 
                                    name="end_date" 
                                    value="{{ $filters['end_date'] }}"
                                    class="input input-bordered w-full"
                                >
                            </div>
                        </div>
                    </div>

                    <!-- Sort By -->
                    <div>
                        <label class="block text-sm font-semibold mb-2">📊 Urutkan</label>
                        <select 
                            name="sort_by" 
                            class="select select-bordered w-full"
                        >
                            <option value="latest" {{ $filters['sort_by'] === 'latest' ? 'selected' : '' }}>
                                Terbaru
                            </option>
                            <option value="oldest" {{ $filters['sort_by'] === 'oldest' ? 'selected' : '' }}>
                                Tertua
                            </option>
                            <option value="popular" {{ $filters['sort_by'] === 'popular' ? 'selected' : '' }}>
                                Paling Populer
                            </option>
                            <option value="price_asc" {{ $filters['sort_by'] === 'price_asc' ? 'selected' : '' }}>
                                Harga Terendah
                            </option>
                            <option value="price_desc" {{ $filters['sort_by'] === 'price_desc' ? 'selected' : '' }}>
                                Harga Tertinggi
                            </option>
                        </select>
                    </div>

                    <!-- Buttons -->
                    <div class="flex gap-2">
                        <button type="submit" class="btn btn-primary flex-1">
                            🔍 Cari
                        </button>
                        <a href="{{ route('events.index') }}" class="btn btn-outline flex-1">
                            ↻ Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="lg:col-span-3">
            <!-- Results Info -->
            <div class="mb-6 p-4 bg-blue-50 rounded-lg">
                <p class="text-sm text-gray-700">
                    📍 Menampilkan <strong>{{ $events->count() }}</strong> dari 
                    <strong>{{ $events->total() }}</strong> event
                    @if($filters['search'])
                    dengan kata kunci "<strong>{{ $filters['search'] }}</strong>"
                    @endif
                </p>
            </div>

            @if($events->count() > 0)
                <!-- Events Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach($events as $event)
                    <div class="bg-white rounded-lg shadow hover:shadow-lg transition overflow-hidden">
                        @if($event->gambar)
                        <div class="relative h-48 overflow-hidden bg-gray-200">
                            <img 
                                src="{{ asset('storage/' . $event->gambar) }}" 
                                alt="{{ $event->judul }}" 
                                class="w-full h-full object-cover hover:scale-105 transition"
                            >
                        </div>
                        @endif
                        
                        <div class="p-4">
                            <!-- Category Badge -->
                            <span class="inline-block bg-blue-100 text-blue-800 text-xs font-semibold px-2 py-1 rounded">
                                {{ $event->kategori->nama }}
                            </span>
                            
                            <!-- Title -->
                            <h3 class="text-lg font-bold mt-2 line-clamp-2">{{ $event->judul }}</h3>
                            
                            <!-- Description -->
                            <p class="text-sm text-gray-600 mt-1 line-clamp-2">
                                {{ $event->deskripsi }}
                            </p>
                            
                            <!-- Location & Date -->
                            <div class="mt-3 space-y-1 text-sm text-gray-600">
                                <p>📍 {{ $event->lokasi }}</p>
                                <p>📅 {{ $event->tanggal_waktu->format('d M Y - H:i') }}</p>
                            </div>

                            <!-- Price Info -->
                            @php
                                $minPrice = $event->tikets->min('harga');
                                $maxPrice = $event->tikets->max('harga');
                            @endphp
                            <div class="mt-3 text-lg font-bold text-green-600">
                                💰 Mulai dari Rp {{ number_format($minPrice, 0, ',', '.') }}
                            </div>

                            <!-- Action Buttons -->
                            <div class="flex gap-2 mt-4">
                                <a 
                                    href="{{ route('events.show', $event) }}" 
                                    class="btn btn-sm btn-primary flex-1"
                                >
                                    Lihat Detail
                                </a>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                <!-- Pagination -->
                <div class="mt-8">
                    {{ $events->links() }}
                </div>
            @else
                <!-- Empty State -->
                <div class="text-center py-16 bg-gray-50 rounded-lg">
                    <div class="text-5xl mb-4">😞</div>
                    <h2 class="text-2xl font-bold mb-2">Event Tidak Ditemukan</h2>
                    <p class="text-gray-600 mb-6">
                        Coba ubah filter atau cari dengan kata kunci lain
                    </p>
                    <a href="{{ route('events.index') }}" class="btn btn-primary">
                        ↻ Reset Filter
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Live search dengan debounce
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        let debounceTimer;
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                // Bisa implementasikan live search AJAX di sini
                console.log('Search:', this.value);
            }, 500);
        });
    }

    // Auto-submit form saat ada perubahan
    document.querySelectorAll('#filterForm select, #filterForm input[type="date"], #filterForm input[type="number"]')
        .forEach(el => {
            el.addEventListener('change', function() {
                // Optional: auto submit
                // document.getElementById('filterForm').submit();
            });
        });
</script>
@endpush

@endsection
```

---

### **STEP 5: Update Home View - Add Quick Access Search**

**File: `resources/views/home.blade.php`** (atau index.blade.php)

**Tambah section untuk quick search:**
```blade
<!-- Hero Section dengan Search -->
<section class="bg-gradient-to-r from-blue-600 to-purple-600 text-white py-12">
    <div class="container mx-auto px-4 text-center">
        <h1 class="text-4xl font-bold mb-4">🎟️ Temukan Event Terbaik</h1>
        <p class="text-lg mb-8">Cari dan filter event sesuai preferensi Anda</p>
        
        <!-- Quick Search Form -->
        <form action="{{ route('events.index') }}" method="GET" class="max-w-2xl mx-auto">
            <div class="flex gap-2">
                <input 
                    type="text" 
                    name="search" 
                    placeholder="Cari event (judul, lokasi, deskripsi)..."
                    class="input input-bordered flex-1"
                    required
                >
                <button type="submit" class="btn btn-primary">
                    🔍 Cari
                </button>
            </div>
            <div class="mt-4">
                <a href="{{ route('events.index') }}" class="text-white hover:underline">
                    🔽 Lihat semua event atau gunakan filter advanced
                </a>
            </div>
        </form>
    </div>
</section>
```

---

### **STEP 6: Buat JavaScript untuk Live Search (Optional)**

**File: `resources/js/search.js`**

```javascript
/**
 * Live search AJAX
 */
function setupLiveSearch() {
    const searchInput = document.getElementById('searchInput');
    const resultsContainer = document.getElementById('liveSearchResults');

    if (!searchInput) return;

    searchInput.addEventListener('input', debounce(function(e) {
        const keyword = e.target.value.trim();

        if (keyword.length < 2) {
            if (resultsContainer) resultsContainer.innerHTML = '';
            return;
        }

        fetch(`{{ route('events.search') }}?q=${encodeURIComponent(keyword)}`)
            .then(response => response.json())
            .then(data => {
                if (!resultsContainer) return;

                if (data.length === 0) {
                    resultsContainer.innerHTML = `
                        <div class="p-4 text-center text-gray-500">
                            Tidak ada hasil
                        </div>
                    `;
                    return;
                }

                resultsContainer.innerHTML = data.map(event => `
                    <a href="/events/${event.id}" class="block p-3 hover:bg-gray-100 border-b">
                        <div class="font-semibold">${event.judul}</div>
                        <div class="text-sm text-gray-600">📍 ${event.lokasi}</div>
                        <div class="text-sm text-gray-600">📅 ${new Date(event.tanggal_waktu).toLocaleDateString('id-ID')}</div>
                    </a>
                `).join('');
            })
            .catch(error => console.error('Error:', error));
    }, 500));
}

/**
 * Debounce utility
 */
function debounce(func, delay) {
    let timeoutId;
    return function(...args) {
        clearTimeout(timeoutId);
        timeoutId = setTimeout(() => func.apply(this, args), delay);
    };
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', setupLiveSearch);
```

**Import di `resources/js/app.js`:**
```javascript
import './search.js';
```

---

### **STEP 7: Rebuild Assets**

**Command:**
```bash
npm run build
```

---

### **STEP 8: Test Database Queries**

**Terminal - Test Artisan Tinker:**
```bash
php artisan tinker
```

**Test query di Tinker:**
```php
// Test search scope
Event::search('konser')->get();

// Test category filter
Event::byCategory(1)->get();

// Test price range
Event::byPriceRange(50000, 500000)->get();

// Test multiple filters
Event::filter([
    'search' => 'konser',
    'category_id' => 1,
    'min_price' => 50000,
    'max_price' => 500000,
    'sort_by' => 'latest'
])->paginate(10);
```

---

## 🧪 TESTING CHECKLIST

- [ ] Model scopes berfungsi dengan baik
- [ ] Controller method index dapat diakses
- [ ] Filter form tampil di halaman events
- [ ] Search filter bekerja (LIKE query)
- [ ] Category filter bekerja
- [ ] Price range filter bekerja
- [ ] Date range filter bekerja
- [ ] Sort by bekerja (latest, oldest, popular, price)
- [ ] Multiple filters dapat dikombinasikan
- [ ] Pagination berfungsi dengan appends query string
- [ ] Empty state tampil saat tidak ada hasil
- [ ] Results counter menampilkan jumlah benar
- [ ] Live search AJAX bekerja (jika diimplementasikan)
- [ ] Reset filter button berfungsi
- [ ] Mobile responsive

---

## 📊 DATABASE OPTIMIZATION

### **Tambah Database Indexes** untuk performa lebih baik

**File migration baru:**
```bash
php artisan make:migration add_indexes_to_events_table
```

**Content:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            // Index untuk search query
            $table->fullText(['judul', 'deskripsi', 'lokasi'])->change();
            
            // Index untuk filter
            $table->index('kategori_id');
            $table->index('tanggal_waktu');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropFullText(['judul', 'deskripsi', 'lokasi']);
            $table->dropIndex(['kategori_id']);
            $table->dropIndex(['tanggal_waktu']);
            $table->dropIndex(['user_id']);
        });
    }
};
```

---

## 🔍 SQL QUERIES YANG DIHASILKAN

**Search query:**
```sql
SELECT * FROM events 
WHERE judul LIKE '%konser%' 
   OR deskripsi LIKE '%konser%'
   OR lokasi LIKE '%konser%'
ORDER BY tanggal_waktu DESC;
```

**Filter multiple:**
```sql
SELECT * FROM events 
WHERE kategori_id = 1
  AND tanggal_waktu BETWEEN '2026-02-01' AND '2026-02-28'
  AND id IN (
    SELECT event_id FROM tikets 
    WHERE harga BETWEEN 50000 AND 500000
  )
ORDER BY tanggal_waktu DESC
LIMIT 12 OFFSET 0;
```

---

## 🐛 TROUBLESHOOTING

### Error: "Argument count invalid in User defined function"
- Pastikan menggunakan `selectRaw()` dengan benar
- Cek syntax MySQL di query

### Filter tidak bekerja
- Pastikan filter array dibuat dengan key yang benar
- Debug dengan `dd($filters)` di controller
- Check apakah nilai filter ada di request

### Search tidak menemukan hasil
- Gunakan LIKE case-insensitive di database
- Test query langsung: `SELECT * FROM events WHERE judul LIKE '%keyword%'`
- Pastikan data ada di database

### Performance slow dengan data banyak
- Tambahkan indexes di migration
- Gunakan `limit()` untuk hasil maksimal
- Pertimbangkan elasticsearch untuk search lebih kompleks
- Cache hasil query

### Pagination tidak berfungsi
- Pastikan gunakan `->appends($request->query())`
- Check view pagination component
- Verify total items di database

---

## 🚀 ADVANCED FEATURES (OPTIONAL)

### **1. Full-Text Search (MySQL 5.7+)**
```php
public function scopeSearchFullText(Builder $query, string $keyword): Builder
{
    return $query->whereRaw(
        "MATCH(judul, deskripsi, lokasi) AGAINST(? IN BOOLEAN MODE)",
        [$keyword]
    );
}
```

### **2. Geolocation Filter (Jika ada latitude/longitude)**
```php
public function scopeNearby(Builder $query, float $lat, float $lng, float $radius = 10): Builder
{
    return $query->selectRaw(
        "*, (6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))) AS distance",
        [$lat, $lng, $lat]
    )
    ->having('distance', '<=', $radius)
    ->orderBy('distance');
}
```

### **3. Save Search History untuk User**
```php
public function saveSearchHistory(string $query)
{
    auth()->user()->searchHistories()->create(['query' => $query]);
}

// Di view: Tampilkan recent searches
```

### **4. Search Suggestions dengan Autocomplete**
```php
public function suggestions(Request $request)
{
    $keyword = $request->input('q', '');
    
    $suggestions = Event::search($keyword)
                        ->select('judul')
                        ->distinct()
                        ->limit(5)
                        ->get()
                        ->pluck('judul');
    
    return response()->json($suggestions);
}
```

---

## 📝 FILTER QUERY STRING EXAMPLES

**URL dengan multiple filters:**
```
/events?search=konser&category_id=1&min_price=50000&max_price=500000&sort_by=price_asc
```

**URL dengan date range:**
```
/events?start_date=2026-02-01&end_date=2026-02-28
```

**URL dengan kombinasi semua:**
```
/events?search=musik&category_id=1&min_price=100000&max_price=1000000&start_date=2026-02-01&end_date=2026-12-31&sort_by=popular
```

---

## 📚 REFERENCE DOCUMENTATION

- [Laravel Query Builder](https://laravel.com/docs/11.x/queries)
- [Eloquent Scopes](https://laravel.com/docs/11.x/eloquent#local-scopes)
- [MySQL LIKE Operator](https://www.w3schools.com/sql/sql_like.asp)
- [MySQL Full-Text Search](https://dev.mysql.com/doc/refman/8.0/en/fulltext-search.html)
- [Pagination in Laravel](https://laravel.com/docs/11.x/pagination)

---

## 📋 FILE SUMMARY

| File | Action | Purpose |
|------|--------|---------|
| Event.php | UPDATE | Tambah scopes untuk search & filter |
| EventController.php | CREATE/UPDATE | Handle search & filter logic |
| web.php | UPDATE | Tambah routes untuk events |
| events/index.blade.php | CREATE | Halaman listing dengan filter form |
| events/show.blade.php | EXISTING | Detail view event |
| home.blade.php | UPDATE | Tambah quick search section |
| search.js | CREATE | Live search AJAX (optional) |
| Migration | CREATE | Add database indexes (optional) |

---

## ✅ ESTIMASI WAKTU IMPLEMENTASI

| Task | Waktu |
|------|-------|
| Update Model (scopes) | 15 menit |
| Create/Update Controller | 10 menit |
| Update Routes | 5 menit |
| Create Events Index View | 20 menit |
| Create JavaScript | 10 menit |
| Testing | 15 menit |
| Optimization (indexes) | 10 menit |
| **TOTAL** | **~85 menit** |

---

## 🎯 FITUR YANG DIIMPLEMENTASIKAN

✅ **Search** - Cari berdasarkan judul, deskripsi, lokasi  
✅ **Category Filter** - Filter by kategori event  
✅ **Price Range Filter** - Filter by range harga tiket  
✅ **Date Range Filter** - Filter by tanggal event  
✅ **Sort By** - Urutkan: terbaru, tertua, populer, harga  
✅ **Multiple Filters** - Kombinasi multiple filters  
✅ **Pagination** - Hasil per halaman  
✅ **Results Counter** - Menampilkan jumlah hasil  
✅ **Empty State** - UI saat tidak ada hasil  
✅ **Responsive** - Mobile-friendly design  

---

## 💡 TIPS IMPLEMENTASI

1. **Mulai dengan filter sederhana** terlebih dahulu
2. **Test setiap scope** di Tinker sebelum integrate ke views
3. **Gunakan `dd()` untuk debug** filter array
4. **Optimize database queries** dengan indexes
5. **Cache hasil** untuk performance lebih baik
6. **Tambah live search** setelah basic features berfungsi
7. **Monitor slow queries** dengan Laravel Debugbar

---

**Catatan: Dokumen ini dapat dibawa sebagai referensi untuk presentasi/ujian LSP**
