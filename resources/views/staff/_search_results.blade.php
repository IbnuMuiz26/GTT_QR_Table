@if($tab === 'paid')
<div class="grid md:grid-cols-2 gap-3">
  @forelse($orders as $o) @include('staff._order') @empty
  <p class="md:col-span-2 text-sm text-gray-500 bg-white rounded-xl shadow p-3">Tidak ada pesanan lunas untuk “{{ $q }}”.</p>
  @endforelse
</div>
@else
  @forelse($orders as $o) @include('staff._search_row') @empty
  <p class="text-sm text-gray-500 bg-white rounded-xl shadow p-3">{{ $q !== '' ? 'Tidak ada pesanan belum dibayar untuk “'.$q.'”.' : 'Tidak ada pesanan belum dibayar.' }}</p>
  @endforelse
@endif
