@if(session('ok'))
    <div class="alerta alerta-ok">{{ session('ok') }}</div>
@endif
@if($errors->any())
    <div class="alerta alerta-error">
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
