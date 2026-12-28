@inject('helperService', 'Roxayl\MondeGC\Services\HelperService')

<blockquote>
    {!! $helperService::purifyHtml($entry->media_data['media']['text']) !!}
    <br>
    <small>
        {{ $entry->media_data['media']['author'] }} -
        <a href="{{ $helperService::safeUrl($entry->media_data['meta']['url']) }}">
            <img src="https://squirrel.roxayl.fr/media/icons/favicon-alt.ico" style="width: 16px;" alt="Squirrel">
            Squirrel
        </a>
    </small>
</blockquote>
