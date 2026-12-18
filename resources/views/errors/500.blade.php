{{-- 500: something failed on the server; nothing the visitor did. --}}
@extends('errors.layout')
@section('code', '500')
@section('title', __('حصلت مشكلة عندنا'))
@section('message', __('جرّب تاني بعد لحظات. لو المشكلة استمرت كلّم الدعم.'))
