<x-layouts.app>
    <div class="hero bg-gradient-to-r from-blue-800 to-indigo-900 py-20">
        <div class="hero-content text-center text-white">
            <div class="max-w-5xl">
                <h1 class="text-6xl font-extrabold mb-4">Dapatkan Tiket Event Favoritmu</h1>
                <p class="py-6 text-lg">
                    Platform ticketing terpercaya untuk berbagai event menarik
                </p>
                <div class="flex justify-center gap-8 mt-8">
                    <div class="text-center">
                        <i class="bi bi-ticket-perforated text-4xl mb-2"></i>
                        <p class="text-sm">Pembelian Mudah</p>
                    </div>
                    <div class="text-center">
                        <i class="bi bi-shield-check text-4xl mb-2"></i>
                        <p class="text-sm">Aman & Terpercaya</p>
                    </div>
                    <div class="text-center">
                        <i class="bi bi-clock-history text-4xl mb-2"></i>
                        <p class="text-sm">Proses Cepat</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="max-w-7xl mx-auto py-16 px-6">
        <div class="mb-10">
            <h2 class="text-3xl font-bold mb-6">Jelajahi Event Kami</h2>
            <div class="flex flex-wrap gap-3">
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

    <section class="bg-gray-50 py-12 pb-16">
        <div class="max-w-7xl mx-auto px-6">
            <h2 class="text-2xl font-bold text-center mb-10 pb-4">Kenapa Memilih Kami?</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="bg-white p-6 rounded-lg shadow-sm">
                    <i class="bi bi-lightning-charge text-3xl text-blue-600 mb-3"></i>
                    <h3 class="font-semibold text-lg mb-2">Transaksi Instan</h3>
                    <p class="text-gray-600 text-sm">Tiket langsung masuk ke email Anda setelah pembayaran berhasil</p>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-sm">
                    <i class="bi bi-headset text-3xl text-blue-600 mb-3"></i>
                    <h3 class="font-semibold text-lg mb-2">Dukungan 24/7</h3>
                    <p class="text-gray-600 text-sm">Tim support siap membantu Anda kapan saja</p>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-sm">
                    <i class="bi bi-percent text-3xl text-blue-600 mb-3"></i>
                    <h3 class="font-semibold text-lg mb-2">Harga Terbaik</h3>
                    <p class="text-gray-600 text-sm">Dapatkan harga terbaik untuk event favorit Anda</p>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>