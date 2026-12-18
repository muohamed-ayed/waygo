{{-- 429: the rate limiter stopped a burst of requests. --}}
@extends('errors.layout')
@section('code', '429')
@section('title', __('هدّي شوية'))
@section('message', __('في محاولات كتير في وقت قصير. استنى دقيقة وجرب تاني.'))
