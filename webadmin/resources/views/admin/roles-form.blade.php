@extends('layouts.admin') @section('title',($record?'Edit ':'Create ').'Role') @section('content') @include('admin.module-form',['module'=>'roles']) @endsection
