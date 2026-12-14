@extends('errors.layout')

@section('code', '403')
@section('title', 'Akses ditolak')
{{-- Pesan abort() di aplikasi sudah berbahasa Indonesia, mis. "Halaman ini khusus admin." --}}
@section('message', ($exception ?? null)?->getMessage() ?: 'Anda tidak memiliki izin untuk membuka halaman ini.')
@section('back', '1')
