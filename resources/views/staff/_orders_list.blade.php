<h1 class="text-xl font-bold mb-3">Pesanan Masuk ({{ $orders->count() }})</h1>
<div class="grid md:grid-cols-2 gap-3">
  @forelse($orders as $o) @include('staff._order') @empty <p class="text-gray-500 md:col-span-2 text-center py-10">Belum ada pesanan lunas. Pesanan muncul di sini setelah dibayar.</p> @endforelse
</div>
