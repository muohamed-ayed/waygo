{{-- 429: the rate limiter stopped a burst of requests. --}}
@extends('errors.layout')
@section('code', '429')
@section('title', 'هدّي شوية')
@section('message', 'في محاولات كتير في وقت قصير. استنى دقيقة وجرب تاني.')
