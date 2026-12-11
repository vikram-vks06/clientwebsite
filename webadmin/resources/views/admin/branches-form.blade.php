@extends('layouts.admin') @section('title',($record?'Edit ':'Create ').'Branch') @section('content') @include('admin.module-form',['module'=>'branches']) @endsection
