@extends('layouts.admin') @section('title',($record?'Edit ':'Create ').'Inquiry') @section('content') @include('admin.module-form',['module'=>'inquiries']) @endsection
