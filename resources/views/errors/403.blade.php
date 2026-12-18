{{-- 403: signed in, but this page belongs to another role. --}}
@extends('errors.layout')
@section('code', '403')
@section('title', __('مالكش صلاحية هنا'))
@section('message', __('الصفحة دي لحساب تاني. سجّل دخول بالحساب الصح أو ارجع للرئيسية.'))
