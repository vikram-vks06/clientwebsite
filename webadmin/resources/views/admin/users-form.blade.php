@extends('layouts.admin') @section('title',($record?'Edit ':'Create ').'User') @section('content') @include('admin.module-form',['module'=>'users']) @endsection
