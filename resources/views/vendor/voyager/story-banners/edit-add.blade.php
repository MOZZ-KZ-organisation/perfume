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

<div class="form-group">
<label>Баннер</label>
<input type="file" name="image">
</div>

<div class="form-group">
<label>Тип ссылки</label>
<select name="link_type" id="link_type" class="form-control">

<option value="product">Товар</option>
<option value="collection">Коллекция</option>
<option value="giveaway">Розыгрыш</option>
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

<div class="form-group link-field" id="collection_field">
<label>Коллекция</label>

<select name="collection_id" class="form-control">

@foreach(App\Models\Collection::all() as $collection)

<option value="{{$collection->id}}">
{{$collection->name}}
</option>

@endforeach

</select>

</div>

<div class="form-group link-field" id="giveaway_field">

<label>Розыгрыш</label>

<select name="giveaway_id" class="form-control">

@foreach(App\Models\Giveaway::all() as $giveaway)

<option value="{{$giveaway->id}}">
{{$giveaway->title}}
</option>

@endforeach

</select>

</div>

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
    $('.link-field').hide();

    let type = $('#link_type').val();

    $('#'+type+'_field').show();
}

$('#link_type').change(toggleFields);

toggleFields();

$('form').submit(function(e){
    let type = $('#link_type').val();
    let selectedId = $('#'+type+'_field select').val();
    let input = $('input[name="link_value"]');
    if(input.length){
        input.val(selectedId);
    } else {
        $('<input>').attr({
            type: 'hidden',
            name: 'link_value',
            value: selectedId
        }).appendTo('form');
    }
});
</script>

@endsection