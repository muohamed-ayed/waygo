{{-- 404: the link is wrong or the page was removed. --}}
@extends('errors.layout')
@section('code', '404')
@section('title', __('مش لاقيين الصفحة'))
@section('message', __('الرابط غلط أو الصفحة اتشالت. ارجع للرئيسية وجرب تاني.'))
