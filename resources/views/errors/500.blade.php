{{-- 500: something failed on the server; nothing the visitor did. --}}
@extends('errors.layout')
@section('code', '500')
@section('title', 'حصلت مشكلة عندنا')
@section('message', 'جرّب تاني بعد لحظات. لو المشكلة استمرت كلّم الدعم.')
