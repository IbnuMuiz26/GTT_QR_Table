@extends('layouts.app')
@section('title', 'Pesanan Selesai')
@section('content')
<h1 class="text-xl font-bold mb-3">Pesanan Selesai</h1>
<div class="grid md:grid-cols-2 gap-3">@foreach($orders as $o) @include('staff._order') @endforeach</div>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection
