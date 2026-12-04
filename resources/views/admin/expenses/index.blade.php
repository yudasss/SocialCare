@extends('layouts.app')

@php
    $pageTitle = 'Buku Kas & Pengeluaran Operasional';
    $pageSubtitle = 'Pencatatan pengeluaran yayasan, pos kategori beban operasional, bukti kwitansi nota fisik, dan persetujuan pengeluaran.';
    $breadcrumbs = [
        ['label' => 'Keuangan & Audit', 'url' => route('admin.finances.index')],
        ['label' => 'Pengeluaran Operasional', 'url' => '']
    ];
@endphp

@section('dashboard-content')
    <livewire:admin.finance.expense-table />
@endsection

