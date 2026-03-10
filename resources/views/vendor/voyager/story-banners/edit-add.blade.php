@extends('voyager::master')

@section('content')

<div class="page-content container-fluid">

<form method="POST"
      action="{{ isset($dataTypeContent->id) 
          ? route('voyager.story-banners.update',$dataTypeContent->id)
          : route('voyager.story-banners.store') }}"
      enctype="multipart/form-data">

@csrf
@if(isset($dataTypeContent->id))
@method("PUT")
@endif

<div class="panel panel-bordered">

<div class="panel-body">

{{-- IMAGE --}}
<div class="form-group">
<label>Баннер</label>
<input type="file" name="image" class="form-control">
</div>

{{-- LINK TYPE --}}
<div class="form-group">
<label>Тип ссылки</label>
<select name="link_type" id="link_type" class="form-control">

<option value="product">Товар</option>
<option value="collection">Коллекция</option>
<option value="raffle">Розыгрыш</option>
<option value="reward">Приз</option>

</select>
</div>

{{-- PRODUCT --}}
<div class="form-group link-field" id="product_field">
<label>Товар</label>
<select name="product_id" class="form-control">

@foreach(App\Models\Product::all() as $product)

<option value="{{$product->id}}">
{{$product->name}}
</option>

@endforeach

</select>
</div>

{{-- COLLECTION --}}
<div class="form-group link-field" id="collection_field">
<label>Коллекция</label>

<select name="collection_id" class="form-control">

@foreach(App\Models\Collection::all() as $collection)

<option value="{{$collection->id}}">
{{$collection->title}}
</option>

@endforeach

</select>

</div>

{{-- RAFFLE --}}
<div class="form-group link-field" id="raffle_field">

<label>Розыгрыш</label>

<select name="raffle_id" class="form-control">

@foreach(App\Models\Raffle::all() as $raffle)

<option value="{{$raffle->id}}">
{{$raffle->title}}
</option>

@endforeach

</select>

</div>

{{-- REWARD --}}
<div class="form-group link-field" id="reward_field">

<label>Приз</label>

<select name="reward_id" class="form-control">

@foreach(App\Models\Reward::all() as $reward)

<option value="{{$reward->id}}">
{{$reward->title}}
</option>

@endforeach

</select>

</div>

</div>

<div class="panel-footer">
<button type="submit" class="btn btn-primary">
Сохранить
</button>
</div>

</div>

</form>

</div>

@endsection
@section('javascript')

<script>

function toggleFields(){

$('.link-field').hide()

let type = $('#link_type').val()

$('#'+type+'_field').show()

}

$('#link_type').change(toggleFields)

toggleFields()

</script>

@endsection