@extends('voyager::master')

@section('content')
@php
    $roles = \TCG\Voyager\Models\Role::all();
@endphp

<div class="container mx-auto px-4 py-6">

    <h1 class="text-2xl font-semibold mb-6">
        Редактировать пользователя
    </h1>

    <form method="POST"
          action="{{ route('voyager.users.update', $dataTypeContent->id) }}"
          class="bg-white shadow-md rounded px-8 pt-6 pb-8 mb-4">

        @csrf
        @method('PUT')

        {{-- NAME --}}
        <div class="mb-4">
            <label class="block text-gray-700 text-sm font-bold mb-2">
                Имя
            </label>
            <input type="text"
                   value="{{ $dataTypeContent->name }}"
                   class="shadow border rounded w-full py-2 px-3 bg-gray-100"
                   readonly>
        </div>

        {{-- EMAIL --}}
        <div class="mb-4">
            <label class="block text-gray-700 text-sm font-bold mb-2">
                Email
            </label>
            <input type="email"
                   value="{{ $dataTypeContent->email }}"
                   class="shadow border rounded w-full py-2 px-3 bg-gray-100"
                   readonly>
        </div>

        {{-- ROLE --}}
        <div class="mb-6">
            <label class="block text-gray-700 text-sm font-bold mb-2">
                Роль
            </label>

            <select name="role_id"
                    class="shadow border rounded w-full py-2 px-3">

                @foreach($roles as $role)
                    <option value="{{ $role->id }}"
                        {{ $dataTypeContent->role_id == $role->id ? 'selected' : '' }}>
                        {{ $role->name }}
                    </option>
                @endforeach

            </select>
        </div>

        {{-- BUTTONS --}}
        <div class="flex justify-between">
            <button type="submit"
                    class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                Сохранить
            </button>

            <a href="{{ route('voyager.users.index') }}"
               class="text-gray-600">
                Назад
            </a>
        </div>

    </form>
</div>

@endsection