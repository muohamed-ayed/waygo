{{-- The legal pages. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . $doc['title'])
@section('content')
<div class="row justify-content-center"><div class="col-lg-9">
  <h1 class="wg-title h2">{{ $doc['title'] }}</h1>
  <p class="wg-muted mb-4">{{ $doc['intro'] }}</p>
  @foreach($doc['sections'] as $i => $s)
  <div class="wg-card p-4 mb-3"><h2 class="wg-title h5">{{ $i + 1 }}. {{ $s[0] }}</h2><p class="wg-muted mb-0">{{ $s[1] }}</p></div>
  @endforeach
</div></div>
@endsection
