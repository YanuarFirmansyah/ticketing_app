<x-layouts.app>
    <section class="relative isolate overflow-hidden bg-blue-800 text-white">
        <div class="max-w-6xl mx-auto px-6 py-24 sm:py-28 relative z-10">
            <div class="max-w-4xl text-center mx-auto">
                <span class="inline-flex items-center px-3 py-1 text-xs font-semibold uppercase tracking-[0.08em] bg-white/10 rounded-full border border-white/20">Event live dan virtual</span>
                <h1 class="mt-6 text-4xl sm:text-5xl md:text-6xl font-black leading-tight">Dapatkan Tiket Event Favoritmu</h1>
                <p class="mt-4 text-base sm:text-lg text-white/85">Platform ticketing terpercaya untuk berbagai event menarik dengan proses cepat, aman, dan transparan.</p>
                <div class="mt-10 flex flex-wrap justify-center gap-6 text-left">
                    <div class="flex items-start gap-3 bg-white/10 border border-white/15 rounded-xl px-4 py-3 shadow-lg shadow-blue-900/30">
                        <span class="shrink-0 inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/15 text-2xl"><i class="bi bi-ticket-perforated"></i></span>
                        <div>
                            <p class="text-sm font-semibold">Pembelian Mudah</p>
                            <p class="text-xs text-white/80">Pilihan pembayaran lengkap dan instan</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3 bg-white/10 border border-white/15 rounded-xl px-4 py-3 shadow-lg shadow-blue-900/30">
                        <span class="shrink-0 inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/15 text-2xl"><i class="bi bi-shield-check"></i></span>
                        <div>
                            <p class="text-sm font-semibold">Aman & Terpercaya</p>
                            <p class="text-xs text-white/80">E-ticket valid dan terverifikasi</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3 bg-white/10 border border-white/15 rounded-xl px-4 py-3 shadow-lg shadow-blue-900/30">
                        <span class="shrink-0 inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/15 text-2xl"><i class="bi bi-clock-history"></i></span>
                        <div>
                            <p class="text-sm font-semibold">Proses Cepat</p>
                            <p class="text-xs text-white/80">Konfirmasi otomatis tanpa menunggu</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="max-w-7xl mx-auto py-16 px-6">
        <div class="mb-10">
            <h2 class="text-3xl font-bold text-gray-900">Jelajahi Event Kami</h2>
            <p class="text-sm text-gray-600 mt-2">Temukan event sesuai minatmu dengan filter kategori.</p>
            <div class="flex flex-wrap gap-3 mt-6">
                <a href="{{ route('home') }}">
                    <x-user.category-pill :label="'Semua'" :active="!request('kategori')" />
                </a>
                @foreach($categories as $kategori)
                <a href="{{ route('home', ['kategori' => $kategori->id]) }}">
                    <x-user.category-pill :label="$kategori->nama" :active="request('kategori') == $kategori->id" />
                </a>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-8">
            @foreach($events as $event)
                <x-user.event-card
                    :title="$event->judul"
                    :date="$event->tanggal_waktu"
                    :location="$event->lokasi"
                    :price="$event->tikets_min_harga"
                    :image="$event->gambar"
                    :ticketStock="$event->tikets_sum_stok ?? 0"
                    :href="route('events.show', $event)" />
            @endforeach
        </div>
    </section>

    <section class="bg-gray-50 py-14">
        <div class="max-w-7xl mx-auto px-6">
            <div class="text-center mb-12">
                <p class="text-sm font-semibold text-blue-700">Kenapa Memilih Kami?</p>
                <h2 class="mt-2 text-2xl sm:text-3xl font-bold text-gray-900">Keuntungan beli tiket di sini</h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="bg-white p-6 rounded-xl shadow-md border border-gray-100">
                    <i class="bi bi-lightning-charge text-3xl text-blue-700 mb-3"></i>
                    <h3 class="font-semibold text-lg text-gray-900 mb-2">Transaksi Instan</h3>
                    <p class="text-gray-600 text-sm">Tiket langsung masuk ke email dan dashboard setelah pembayaran berhasil.</p>
                </div>
                <div class="bg-white p-6 rounded-xl shadow-md border border-gray-100">
                    <i class="bi bi-headset text-3xl text-blue-700 mb-3"></i>
                    <h3 class="font-semibold text-lg text-gray-900 mb-2">Dukungan 24/7</h3>
                    <p class="text-gray-600 text-sm">Tim support siap membantu melalui chat, email, dan telepon setiap hari.</p>
                </div>
                <div class="bg-white p-6 rounded-xl shadow-md border border-gray-100">
                    <i class="bi bi-percent text-3xl text-blue-700 mb-3"></i>
                    <h3 class="font-semibold text-lg text-gray-900 mb-2">Harga Terbaik</h3>
                    <p class="text-gray-600 text-sm">Dapatkan harga bersaing dengan promo berkala untuk berbagai event.</p>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>