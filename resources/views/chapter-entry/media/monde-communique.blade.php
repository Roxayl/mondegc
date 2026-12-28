@inject('helperService', 'Roxayl\MondeGC\Services\HelperService')

@if($communique === null)
    <div class="alert alert-info">
        Ce communiqué n'existe plus.
    </div>

@else
    <blockquote>
        {!! $helperService::purifyHtml($communique->ch_com_contenu) !!}
        <br>
        <small>
            {{ $communique->publisher()?->getName()  }} -
            <a href="{{ $helperService::safeUrl($entry->media_data['meta']['url']) }}">
                <img src="{{ url('assets/ico/favicon.ico') }}" style="width: 16px;" alt="Le Monde GC">
                Monde GC - Communiqué
            </a>
        </small>
    </blockquote>

@endif
