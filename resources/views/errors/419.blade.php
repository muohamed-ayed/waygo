{{-- 419: the form sat too long and the CSRF token expired. --}}
@extends('errors.layout')
@section('code', '419')
@section('title', __('الصفحة خلص وقتها'))
@section('message', __('سبت الصفحة مفتوحة مدة طويلة. افتحها تاني وجرب من جديد.'))
