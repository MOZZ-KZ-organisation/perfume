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
                @if(isset($dataTypeContent->image))
                    <p>Текущее изображение: <img src="{{ Voyager::image($dataTypeContent->image) }}" width="150"></p>
                @endif
            </div>

            <div class="form-group">
                <label>Тип ссылки</label>
                <select name="link_type" id="link_type" class="form-control">
                    <option value="product" {{ isset($dataTypeContent) && $dataTypeContent->link_type == 'product' ? 'selected' : '' }}>Товар</option>
                    <option value="collection" {{ isset($dataTypeContent) && $dataTypeContent->link_type == 'collection' ? 'selected' : '' }}>Коллекция</option>
                    <option value="giveaway" {{ isset($dataTypeContent) && $dataTypeContent->link_type == 'giveaway' ? 'selected' : '' }}>Розыгрыш</option>
                    <option value="reward" {{ isset($dataTypeContent) && $dataTypeContent->link_type == 'reward' ? 'selected' : '' }}>Приз</option>
                </select>
            </div>

            <div class="form-group link-field" id="product_field">
                <label>Товар</label>
                <select class="form-control">
                    @foreach(App\Models\Product::all() as $product)
                        <option value="{{ $product->id }}"
                            {{ isset($dataTypeContent) && $dataTypeContent->link_type == 'product' && $dataTypeContent->link_value == $product->id ? 'selected' : '' }}>
                            {{ $product->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group link-field" id="collection_field">
                <label>Коллекция</label>
                <select class="form-control">
                    @foreach(App\Models\Collection::all() as $collection)
                        <option value="{{ $collection->id }}"
                            {{ isset($dataTypeContent) && $dataTypeContent->link_type == 'collection' && $dataTypeContent->link_value == $collection->id ? 'selected' : '' }}>
                            {{ $collection->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group link-field" id="giveaway_field">
                <label>Розыгрыш</label>
                <select class="form-control">
                    @foreach(App\Models\Giveaway::all() as $giveaway)
                        <option value="{{ $giveaway->id }}"
                            {{ isset($dataTypeContent) && $dataTypeContent->link_type == 'giveaway' && $dataTypeContent->link_value == $giveaway->id ? 'selected' : '' }}>
                            {{ $giveaway->title }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group link-field" id="reward_field">
                <label>Приз</label>
                <select class="form-control">
                    @foreach(App\Models\Reward::all() as $reward)
                        <option value="{{ $reward->id }}"
                            {{ isset($dataTypeContent) && $dataTypeContent->link_type == 'reward' && $dataTypeContent->link_value == $reward->id ? 'selected' : '' }}>
                            {{ $reward->title }}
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
toggleFields();

$('#link_type').change(toggleFields);
$('form').submit(function(){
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