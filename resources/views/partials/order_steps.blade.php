<div class="o-steps" aria-label="Langkah pemesanan">
  @foreach(['Menu', 'Detail', 'Bayar', 'Selesai'] as $i => $label)
    <span @class(['on' => $i < $step])>{{ $label }}</span>
  @endforeach
</div>
