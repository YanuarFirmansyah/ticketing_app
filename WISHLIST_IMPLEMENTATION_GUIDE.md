# 📌 PANDUAN IMPLEMENTASI FITUR WISHLIST

## 🎯 OVERVIEW
Fitur Wishlist memungkinkan user untuk menyimpan event favorit mereka. Ini adalah fitur many-to-many relationship antara User dan Event.

---

## 📋 STEP-BY-STEP IMPLEMENTASI

### **STEP 1: Buat Migration untuk Tabel Favorites**

**Command:**
```bash
php artisan make:migration create_favorites_table
```

**File: `database/migrations/XXXX_create_favorites_table.php`**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('event_id')->constrained()->onDelete('cascade');
            $table->timestamps();
            
            // Unique constraint agar user tidak bisa save event yang sama 2x
            $table->unique(['user_id', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
```

**Run Migration:**
```bash
php artisan migrate
```

---

### **STEP 2: Update Model - User.php**

**File: `app/Models/User.php`**

**Tambah method di dalam class User:**
```php
/**
 * Relationship: User punya banyak favorite Events
 */
public function favorites()
{
    return $this->belongsToMany(Event::class, 'favorites');
}

/**
 * Helper method untuk check apakah user udah favorite event ini
 */
public function hasFavorited(Event $event): bool
{
    return $this->favorites()->where('event_id', $event->id)->exists();
}
```

---

### **STEP 3: Update Model - Event.php**

**File: `app/Models/Event.php`**

**Tambah method di dalam class Event:**
```php
/**
 * Relationship: Event bisa difavorite oleh banyak Users
 */
public function favoritedBy()
{
    return $this->belongsToMany(User::class, 'favorites');
}

/**
 * Helper method untuk count berapa user yang favorite event ini
 */
public function getFavoritesCount(): int
{
    return $this->favoritedBy()->count();
}
```

---

### **STEP 4: Buat WishlistController**

**Command:**
```bash
php artisan make:controller User/WishlistController
```

**File: `app/Http/Controllers/User/WishlistController.php`**
```php
<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    /**
     * Tampil halaman wishlist user
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $favorites = $user->favorites()->paginate(12);
        
        return view('wishlist.index', compact('favorites'));
    }

    /**
     * Toggle add/remove event dari wishlist (AJAX)
     */
    public function toggle(Request $request, Event $event): JsonResponse
    {
        $user = $request->user();
        
        // Check apakah user udah favorite event ini
        if ($user->hasFavorited($event)) {
            // Kalau udah, hapus dari favorites
            $user->favorites()->detach($event->id);
            $saved = false;
            $message = 'Event dihapus dari wishlist';
        } else {
            // Kalau belum, tambah ke favorites
            $user->favorites()->attach($event->id);
            $saved = true;
            $message = 'Event ditambahkan ke wishlist';
        }

        return response()->json([
            'success' => true,
            'saved' => $saved,
            'message' => $message,
        ]);
    }

    /**
     * Check apakah event sudah di-favorite
     */
    public function checkStatus(Event $event): JsonResponse
    {
        $user = auth()->user();
        
        if (!$user) {
            return response()->json([
                'saved' => false,
                'message' => 'Please login first',
            ]);
        }

        return response()->json([
            'saved' => $user->hasFavorited($event),
        ]);
    }
}
```

---

### **STEP 5: Tambah Routes**

**File: `routes/web.php`**

**Tambah di bagian middleware('auth'):**
```php
Route::middleware('auth')->group(function () {
    // Existing routes...
    
    // Wishlist Routes
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{event}/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::get('/wishlist/{event}/check', [WishlistController::class, 'checkStatus'])->name('wishlist.check');
});
```

---

### **STEP 6: Update View - Event Detail (events.show)**

**File: `resources/views/events/show.blade.php`**

**Tambah button di section untuk menampilkan event:**
```blade
<div class="flex gap-4 mt-6">
    <a href="{{ route('orders.store') }}" class="btn btn-primary flex-1">
        🎫 Beli Tiket
    </a>
    
    @auth
    <button 
        type="button" 
        class="btn btn-outline wishlist-btn" 
        id="wishlist-btn"
        data-event-id="{{ $event->id }}"
        onclick="toggleWishlist({{ $event->id }})"
    >
        <span id="wishlist-icon">❤️</span>
        <span id="wishlist-text">Simpan</span>
    </button>
    @else
    <a href="{{ route('login') }}" class="btn btn-outline flex-1">
        ❤️ Login untuk Simpan
    </a>
    @endauth
</div>

@push('scripts')
<script>
    // Initialize wishlist button status saat page load
    document.addEventListener('DOMContentLoaded', function() {
        checkWishlistStatus({{ $event->id }});
    });
</script>
@endpush
```

---

### **STEP 7: Buat View Wishlist Index**

**File: `resources/views/wishlist/index.blade.php`**
```blade
@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold">💖 Wishlist Saya</h1>
        <p class="text-gray-600 mt-2">Event favorit yang ingin Anda datangi</p>
    </div>

    @if($favorites->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($favorites as $event)
            <div class="bg-white rounded-lg shadow hover:shadow-lg transition overflow-hidden">
                @if($event->gambar)
                <img src="{{ asset('storage/' . $event->gambar) }}" alt="{{ $event->judul }}" class="w-full h-48 object-cover">
                @endif
                
                <div class="p-4">
                    <span class="inline-block bg-blue-100 text-blue-800 text-xs font-semibold px-2 py-1 rounded">
                        {{ $event->kategori->nama }}
                    </span>
                    
                    <h3 class="text-lg font-bold mt-2">{{ $event->judul }}</h3>
                    
                    <p class="text-sm text-gray-600 mt-1">
                        📍 {{ $event->lokasi }}
                    </p>
                    
                    <p class="text-sm text-gray-600">
                        📅 {{ $event->tanggal_waktu->format('d M Y - H:i') }}
                    </p>
                    
                    <div class="flex gap-2 mt-4">
                        <a href="{{ route('events.show', $event) }}" class="btn btn-sm btn-primary flex-1">
                            Lihat Detail
                        </a>
                        <button 
                            type="button" 
                            class="btn btn-sm btn-error"
                            onclick="removeFromWishlist({{ $event->id }})"
                        >
                            ❌ Hapus
                        </button>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="mt-8">
            {{ $favorites->links() }}
        </div>
    @else
        <div class="text-center py-16 bg-gray-50 rounded-lg">
            <div class="text-5xl mb-4">📭</div>
            <h2 class="text-2xl font-bold mb-2">Wishlist Anda Kosong</h2>
            <p class="text-gray-600 mb-6">Mulai simpan event favorit Anda sekarang!</p>
            <a href="{{ route('home') }}" class="btn btn-primary">
                Jelajahi Event
            </a>
        </div>
    @endif
</div>

@push('scripts')
<script>
    function removeFromWishlist(eventId) {
        if (confirm('Hapus dari wishlist?')) {
            toggleWishlist(eventId);
            setTimeout(() => {
                location.reload();
            }, 500);
        }
    }
</script>
@endpush

@endsection
```

---

### **STEP 8: Buat JavaScript untuk AJAX**

**File: `resources/js/wishlist.js`**
```javascript
/**
 * Toggle wishlist status - add/remove event
 */
function toggleWishlist(eventId) {
    fetch(`/wishlist/${eventId}/toggle`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateWishlistButton(eventId, data.saved);
            showNotification(data.message, data.saved ? 'success' : 'info');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Terjadi kesalahan', 'error');
    });
}

/**
 * Check status wishlist saat page load
 */
function checkWishlistStatus(eventId) {
    fetch(`/wishlist/${eventId}/check`, {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        updateWishlistButton(eventId, data.saved);
    })
    .catch(error => console.error('Error:', error));
}

/**
 * Update tampilan button berdasarkan status wishlist
 */
function updateWishlistButton(eventId, isSaved) {
    const btn = document.getElementById('wishlist-btn');
    const icon = document.getElementById('wishlist-icon');
    const text = document.getElementById('wishlist-text');
    
    if (isSaved) {
        btn.classList.add('btn-primary');
        btn.classList.remove('btn-outline');
        icon.textContent = '❤️';
        text.textContent = 'Tersimpan';
    } else {
        btn.classList.remove('btn-primary');
        btn.classList.add('btn-outline');
        icon.textContent = '🤍';
        text.textContent = 'Simpan';
    }
}

/**
 * Show notification
 */
function showNotification(message, type = 'info') {
    // Menggunakan toast/alert - sesuaikan dengan UI framework Anda
    alert(message);
    // Atau bisa menggunakan Toastr, Sweet Alert, dll
}
```

**Import di `resources/js/app.js`:**
```javascript
import './wishlist.js';
```

---

### **STEP 9: Tambah CSRF Token di Layout**

**File: `resources/views/layouts/app.blade.php`**

**Pastikan di dalam `<head>`:**
```blade
<meta name="csrf-token" content="{{ csrf_token() }}">
```

---

### **STEP 10: Rebuild Assets**

**Command:**
```bash
npm run build
```

---

## 🧪 TESTING CHECKLIST

- [ ] Migration berhasil dijalankan
- [ ] Tabel `favorites` terbuat dengan benar
- [ ] Relationships di Model User & Event berfungsi
- [ ] WishlistController bisa diakses
- [ ] Button "Simpan" tampil di halaman event detail
- [ ] Klik button berhasil toggle wishlist (AJAX)
- [ ] Halaman `/wishlist` menampilkan daftar favorites
- [ ] Button berubah warna saat diklik
- [ ] Notifikasi tampil dengan benar
- [ ] Pagination berfungsi di halaman wishlist
- [ ] User tidak bisa save event yang sama 2x

---

## 📊 DATABASE SCHEMA

**Tabel: favorites**
```
id (PK)              - Auto increment
user_id (FK)         - Reference ke users table
event_id (FK)        - Reference ke events table
created_at           - Timestamp
updated_at           - Timestamp
unique(user_id, event_id) - Constraint untuk mencegah duplikat
```

---

## 🔗 RELATIONSHIP DIAGRAM

```
User (1) ←→ (Many) Favorites ←→ (1) Event
    ↓
    └─→ favorites() [Relationship ke Events]

Event (1) ←→ (Many) Favorites ←→ (1) User
    ↓
    └─→ favoritedBy() [Relationship ke Users]
```

---

## 📝 TESTING SQL QUERIES

**Cek favorites user tertentu:**
```sql
SELECT e.* FROM events e
JOIN favorites f ON e.id = f.event_id
WHERE f.user_id = 1;
```

**Cek berapa user favorite event tertentu:**
```sql
SELECT COUNT(*) as total_favorites FROM favorites
WHERE event_id = 1;
```

---

## 🐛 TROUBLESHOOTING

### Error: "SQLSTATE[HY000]: General error: 1030"
- Pastikan foreign key constraint benar di migration

### Button toggle tidak bekerja
- Cek apakah JavaScript sudah ter-load
- Cek CSRF token di meta tag
- Buka Developer Tools → Console untuk melihat error

### Wishlist tidak menyimpan data
- Pastikan user sudah login
- Cek di database apakah data tersimpan di tabel favorites
- Pastikan event_id dan user_id valid

### Pagination tidak berfungsi
- Pastikan menggunakan `paginate()` di controller
- Cek apakah views/pagination tampil dengan benar

---

## 🚀 TIPS TAMBAHAN

1. **Tambah Index di Database** untuk query yang lebih cepat:
   ```php
   $table->index(['user_id', 'event_id']);
   ```

2. **Tambah Cache** untuk mengurangi query:
   ```php
   public function getFavoritesCount(): int
   {
       return cache()->remember(
           "event_{$this->id}_favorites_count",
           3600,
           fn() => $this->favoritedBy()->count()
       );
   }
   ```

3. **Tambah Event Listener** untuk log aktivitas:
   - Buat event saat user add/remove wishlist
   - Log ke audit trail

4. **API Endpoint** untuk mobile app:
   - Return JSON response dari controller

---

## 📚 REFERENCE DOCUMENTATION

- [Laravel Eloquent Relationships](https://laravel.com/docs/11.x/eloquent-relationships)
- [Many to Many Relationships](https://laravel.com/docs/11.x/eloquent-relationships#many-to-many)
- [Blade Templates](https://laravel.com/docs/11.x/blade)
- [AJAX & Fetch API](https://developer.mozilla.org/en-US/docs/Web/API/Fetch_API)

---

## 📋 FILE SUMMARY

| File | Action | Purpose |
|------|--------|---------|
| Migration | CREATE | Buat tabel favorites |
| User.php | UPDATE | Tambah relationships & helper methods |
| Event.php | UPDATE | Tambah relationships & helper methods |
| WishlistController.php | CREATE | Handle logic wishlist |
| web.php | UPDATE | Tambah routes |
| events/show.blade.php | UPDATE | Tambah button wishlist |
| wishlist/index.blade.php | CREATE | Halaman daftar wishlist |
| wishlist.js | CREATE | AJAX functionality |
| app.js | UPDATE | Import wishlist.js |

---

## ✅ ESTIMASI WAKTU IMPLEMENTASI

| Task | Waktu |
|------|-------|
| Migration & Database | 5 menit |
| Models & Relationships | 10 menit |
| Controller | 10 menit |
| Routes | 5 menit |
| Views (2 file) | 15 menit |
| JavaScript | 10 menit |
| Testing | 10 menit |
| **TOTAL** | **~65 menit** |

---

**Catatan: Dokumen ini dapat dibawa sebagai referensi untuk presentasi/ujian LSP**
