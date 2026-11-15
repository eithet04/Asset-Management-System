@extends('errors.layout')

@section('code', '403')
@section('title', 'You don’t have access to this page')
@section('message', $exception->getMessage() && $exception->getMessage() !== 'Forbidden' ? $exception->getMessage() : 'Your role doesn’t include this page or action. If you think you need it, ask an administrator.')
