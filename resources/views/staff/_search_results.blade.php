@forelse($orders as $o)
  @include('staff._search_row')
@empty
  @if(mb_strlen($q) >= 2)
  <p class="text-sm text-gray-500 bg-white rounded-xl shadow p-3">Tidak ada pesanan belum bayar untuk “{{ $q }}”. Pesanan yang sudah lunas ada di antrean di bawah.</p>
  @endif
@endforelse
