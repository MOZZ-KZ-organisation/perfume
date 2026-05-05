@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6">

    <h1 class="text-2xl font-semibold mb-6">
        {{ isset($user) ? 'Редактировать пользователя' : 'Создать пользователя' }}
    </h1>

    <form method="POST"
          action="{{ isset($user) ? route('users.update', $user->id) : route('users.store') }}"
          class="bg-white shadow-md rounded px-8 pt-6 pb-8 mb-4">

        @csrf
        @if(isset($user))
            @method('PUT')
        @endif

        {{-- NAME --}}
        <div class="mb-4">
            <label class="block text-gray-700 text-sm font-bold mb-2">
                Имя
            </label>
            <input type="text"
                   name="name"
                   value="{{ old('name', $user->name ?? '') }}"
                   class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                   readonly>
        </div>

        {{-- EMAIL --}}
        <div class="mb-4">
            <label class="block text-gray-700 text-sm font-bold mb-2">
                Email
            </label>
            <input type="email"
                   name="email"
                   value="{{ old('email', $user->email ?? '') }}"
                   class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                   readonly>
        </div>

        {{-- ROLE --}}
        <div class="mb-6">
            <label class="block text-gray-700 text-sm font-bold mb-2">
                Роль
            </label>
            <select name="role_id"
                    class="shadow border rounded w-full py-2 px-3 text-gray-700 focus:outline-none focus:shadow-outline">

                @foreach($roles as $role)
                    <option value="{{ $role->id }}"
                        {{ old('role_id', $user->role_id ?? '') == $role->id ? 'selected' : '' }}>
                        {{ $role->name }}
                    </option>
                @endforeach

            </select>
        </div>

        {{-- BUTTONS --}}
        <div class="flex items-center justify-between">
            <button type="submit"
                    class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                Сохранить
            </button>

            <a href="{{ route('users.index') }}"
               class="inline-block align-baseline font-bold text-sm text-gray-600 hover:text-gray-800">
                Назад
            </a>
        </div>

    </form>
</div>
@endsection
